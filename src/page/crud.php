<?php

namespace Page;

use DataHandle\Request;

/**
 * Automated CRUD page
 *
 * @template T
 */
class Crud extends \Page\Page
{

    const EVENT_SEARCH = 'listar';
    const EVENT_INSERT = 'adicionar';
    const EVENT_UPDATE = 'editar';
    const EVENT_VIEW = 'ver';
    const EVENT_REMOVE = 'remover';
    const EVENT_SAVE = 'salvar';

    /**
     * Floating menu
     *
     * @var \View\Blend\FloatingMenu
     */
    protected $floatingMenu;

    /**
     * Modelo
     * @var T
     */
    protected $model;

    /**
     * DataSource
     *
     * @var \DataSource\DataSource
     */
    protected $dataSource;

    /**
     * @param T $model
     */
    public function __construct($model = NULL)
    {
        if (is_null($model))
        {
            $class = str_replace('Page\\', '\Model\\', get_class($this));

            if (class_exists($class))
            {
                $model = new $class();
            }
        }

        $this->setModel($model);
        parent::__construct();
    }

    public function adjustFields()
    {

    }

    /**
     * Return the form title element
     *
     * @return \View\Span
     * @throws \Exception
     */
    public function getFormTitle()
    {
        $searchTitle = Request::get('search-title') ? ' - ' . Request::get('search-title') : '';

        return new \View\Span('extraTitle', array($this->getIcon(), $this->getTitle() . $searchTitle));
    }

    /**
     * Get the model
     * //TODO this function has to be renamed, because it's not a get
     * model, it mount the model based on url
     *
     * @return T
     */
    public function getModel($request = NULL, $model = NULL)
    {
        //default case
        if (is_null($model))
        {
            $model = $this->model;
        }

        if ($request)
        {
            $model->setData($request);
        }

        $this->model = $model;

        return $this->model;
    }

    /**
     * Retorna o nome/classe do modelo
     *
     * @return string
     */
    public function getModelName():string
    {
        return '\\' . get_class($this->model);
    }

    /**
     * Retorna a label do model
     *
     * @return string
     */
    public function getModelLabel() : string
    {
        return $this->model->getLabel();
    }

    /**
     * Retorna a label do model em plural
     *
     * @return string
     */
    public function getModelLabelPlural(): string
    {
        return $this->model->getLabelPlural();
    }

    /**
     * Define o modelo
     *
     * @param \Db\Model|null $model
     * @return \Page\Crud
     */
    public function setModel(\Db\Model|null $model)
    {
        $this->model = $model;
        return $this;
    }

    /**
     * Get pk value from request
     *
     * @return int
     */
    public function getPkValue()
    {
        $v = Request::get('v');
        $pkValue = '';
        
        if (!is_null($v))
        {
            $pkValue = str_replace('/', '', $v);
        }

        //if not catch in 'v', try get from posted pk
        if (!($pkValue || $pkValue === 0 || $pkValue === '0'))
        {
            $model = $this->model;
            $pkName = $model->getPrimaryKey() . '';
            $pkValue = $this->getFormValue($pkName);
        }

        return $pkValue;
    }

    /**
     * Define the model based id from url or posted
     * @return T Description
     * @throws \UserException
     */
    public function setModelFromIdUrl($throw = TRUE)
    {
        //cache to avoid multiple databse calls
        if ($this->model instanceof \Db\Model && $this->model->getValue('id'))
        {
            return $this->model;
        }

        $pkValue = $this->getPkValue();

        $this->model = $this->model->findOneByPk($pkValue);

        if (!$this->model && $throw)
        {
            throw new \UserException(_('Impossível encontrar registro!'));
        }

        return $this->model;
    }

    /**
     * Retorna o evento atual. Garante a busca caso o evento não exista
     */
    public function getEvent()
    {
        $event = Request::get('e');

        if (!$event)
        {
            $event = self::EVENT_SEARCH;
        }

        return $event;
    }

    /**
     * Retorn the datasource
     *
     * @return \DataSource\Model
     */
    public function getDataSource()
    {
        //avoid new data source
        if (!$this->dataSource)
        {
            $this->dataSource = $this->createNewDataSource();
        }

        return $this->dataSource;
    }

    public function createNewDataSource()
    {
        $dataSource = new \DataSource\Model($this->getModel());
        return $dataSource;
    }

    /**
     * Mount one or more FieldLayout
     *
     * @return array de campos
     */
    protected function mountFieldLayout()
    {
        $fielLayouts = $this->getFieldLayout();

        if (!is_array($fielLayouts))
        {
            $fielLayouts = array($fielLayouts);
        }

        $fields = [];

        foreach ($fielLayouts as $layout)
        {
            $fields[] = $layout->onCreate();
        }

        return $fields;
    }

    /**
     * Montagem da tela de adicionar
     */
    public function adicionar()
    {
        \App::dontChangeUrl();
        $this->setFocusOnFirstField(false);

        $this->append($this->getHead());
        $this->append($this->getBodyDiv($this->mountFieldLayout()));

        $this->adjustFields();
    }

    public function editar()
    {
        $this->setFocusOnFirstField(false);
        $this->setModelFromIdUrl();

        $this->append($this->getHead());
        $this->append($this->getBodyDiv($this->mountFieldLayout()));
        $this->createFloatingMenu();

        $this->adjustFields();
    }

    public function ver()
    {
        $this->editar();
        \App::addJs("preparaVer();");
        return $this;
    }

    public function createFloatingMenu()
    {
        $this->floatingMenu = new \View\Blend\FloatingMenu($this->getFloatingMenuId());
        $this->floatingMenu->addActions($this->getEditActions(), $this->getModel()->getId());
        $this->floatingMenu->addClass('action-list');
    }

    public function getFloatingMenuId()
    {
        return 'fm-action-' . str_replace('/', '-', $this->getPageUrl());
    }

    public function setDefaultActions()
    {
        $actions = array();

        if (!$this->getModel())
        {
            return $actions;
        }

        if ($this->verifyPermission('editar'))
        {
            $editar = new \Component\Action\Page($this->getPageUrl(), $this->getMethodUpdate(), $this->getModel()->getId(), 'edit', 'Editar');
            $editar->setRenderInEdit(FALSE)->setRenderInGrid(TRUE)->setRenderInGridDetail(TRUE);
        }
        else
        {
            $editar = new \Component\Action\Page($this->getPageUrl(), 'ver', $this->getModel()->getId(), 'edit', 'Ver');
            $editar->setRenderInEdit(FALSE)->setRenderInGrid(TRUE)->setRenderInGridDetail(TRUE);
        }

        $actions[] = $editar;

        $js = "return grid.openTrDetail($(this).parents('tr'))";
        $openTrDetail = new \Component\Action\Action('openTrDetail', 'eye', 'Ver detalhes', $js, '');
        $openTrDetail->setRenderInEdit(FALSE)->setRenderInGrid(TRUE);

        $actions[] = $openTrDetail;

        if ($this->verifyPermission('remover'))
        {
            $actions[] = $remover = new \Component\Action\Remove($this->getModel()->getName(), $this->getModel()->getId());
            $remover->setRenderInGridDetail(TRUE);
        }

        return $actions;
    }

    public function getEditActions()
    {
        $actions = $this->setDefaultActions();
        $result = array();

        foreach ($actions as $action)
        {
            if ($action->getRenderInEdit())
            {
                $result[] = $action;
            }
        }

        return $result;
    }

    /**
     * Retorna o FieldLayout utilizado para montagem dos campos
     *
     * @return \FieldLayout\Vector
     */
    public function getFieldLayout()
    {
        return new \FieldLayout\Vector(null, $this->model);
    }

    /**
     * Return page title
     *
     * @return string
     */
    public function getTitle()
    {
        $extraLabel = '';

        if ($this->isUpdate())
        {
            $extraLabel = $this->model->getTitleLabel();
            $extraLabel = $extraLabel ? ' - ' . $extraLabel : '';
        }

        return ucfirst($this->getEvent()) . ' ' . $this->getLcModelLabel() . $extraLabel;
    }

    /**
     * Verifica se está em modo de inserção
     *
     * @return boolean
     */
    public function isInsert()
    {
        return $this->getEvent() == self::EVENT_INSERT;
    }

    /**
     * Verificar se está em modo de edição
     *
     * @return boolean
     */
    public function isUpdate()
    {
        return $this->getEvent() == self::EVENT_UPDATE || $this->getEvent() == self::EVENT_VIEW;
    }

    /**
     * Verifica se está em modo de busca
     *
     * @return boolean
     */
    public function isSearch()
    {
        return !($this->isInsert() || $this->isUpdate());
    }

    /**
     * Verifica se é update or insert
     *
     * @return boolean
     */
    public function isUpdateOrInsert()
    {
        return !$this->isSearch();
    }

    /**
     * Return top buttons
     *
     * @return array
     * @throws \Exception
     */
    public function getTopButtons()
    {
        $buttons = NULL;

        if (!$this->isSearch())
        {
            if ($this->isUpdate())
            {
                $idFMenu = str_replace('/', '-', $this->getPageUrl());

                $btnAction = new \View\Button('floating-menu-' . $idFMenu, array(new \View\Ext\Icon('wrench'), new \View\Span(null, 'Ações', 'btn-label'), $this->floatingMenu), 'return actionList.toggle();', 'btn clean blend-floating-menu-holder action-list-toogle');
                $buttons[] = $btnAction;
            }

            $buttons[] = $btnSalvar = new \View\Ext\Button('btnSalvar', 'save', 'Gravar ' . $this->getLcModelLabel(), 'salvar', 'save btninserir primary');
            $btnSalvar->setTitle('Salva o registro atual no banco de dados!');
        }
        else
        {
            $buttons = $this->getTopButtonsSearch();
        }

        return $buttons;
    }

    /**
     * Return the model label lower case first
     *
     * @return string
     */
    public function getLcModelLabel()
    {
        if ($this->model)
        {
            if ($this->isSearch())
            {
                return lcfirst($this->getModelLabelPlural());
            }
            else
            {
                return lcfirst($this->getModelLabel());
            }
        }

        return '';
    }

    public function getMethodInsert()
    {
        return self::EVENT_INSERT;
    }

    public function getMethodUpdate()
    {
        return self::EVENT_UPDATE;
    }

    public function getTopButtonsSearch()
    {
        if (!$this->model)
        {
            return [];
        }

        $adicionar = 'Adicionar ' . lcfirst($this->getModelLabel());
        $buttons[] = $btnInsert = new \View\Ext\LinkButton('btnInsert', 'plus', $adicionar, $this->getPageUrl() . '/' . $this->getMethodInsert(), 'btn btninserir success');
        $btnInsert->setTitle('Abre a tela para digitação de um novo cadastro!');

        if (!$this->verifyPermission('adicionar'))
        {
            $btnInsert->disable();
        }

        return $buttons;
    }

    /**
     * Retorna somente os itens selecionados da listagem
     *
     * @param array $checks
     */
    public function onlySelecteds($checks)
    {
        $ids = array();

        if (is_array($checks))
        {
            foreach ($checks as $id)
            {
                if ($id)
                {
                    $ids[] = $id;
                }
            }
        }

        return $ids;
    }

    /**
     * @deprecated since version 201-10-2
     */
    public function remover()
    {
        \App::dontChangeUrl();

        $footer[1] = new \View\Button('cancelar', array(new \View\Ext\Icon('arrow-left'), 'Não'), \View\Blend\Popup::getJs('destroy'), 'btn');

        $footer[0] = new \View\Button('confirmaRemocao', array(new \View\Ext\Icon('trash'), 'Sim'), 'confirmaExclusao', 'btn danger');
        $footer[0]->setAutoFocus();
        $footer[0]->focus();

        $body[] = 'Confirma remoção do registro?';

        $popup = new \View\Blend\Popup('remocao', 'Confirmar remoção...', $body, $footer);
        $popup->show();
    }

    /**
     * @deprecated since version 201-10-2
     */
    public function confirmaExclusao()
    {
        \App::dontChangeUrl();
        \View\Blend\Popup::delete();

        $model = $this->getModel();
        $pk = $model->getPrimaryKey();

        if (!$pk)
        {
            throw new \UserException('Impossível encontrar chave primária do modelo!');
        }

        $pkValue = $this->getFormValue($pk);

        $model->setValue($pk, $pkValue);

        try
        {
            $ok = $model->delete();

            if ($ok)
            {
                toast('Registro removido com sucesso!!', 'success');
                \App::addjs('history.back(1);');
            }
            else
            {
                toast('Problemas ao remover o registro!', 'danger');
            }

            return $ok;
        }
        catch (\UserException $exc)
        {
            toast($exc->getMessage(), 'danger');
            return false;
        }
        catch (\PDOException $exc)
        {
            toast('Problemas ao remover o registro! <br>Verifique se não existe algum registro que depende deste cadastro!', 'danger');
        }
        catch (\Exception $exc)
        {
            throw $exc;
        }

        return true;
    }

    /**
     * Faz o salvamento do registro
     *
     * @param \Db\Model $model
     * @param boolean $defaultRedirect
     * @return int
     */
    public function salvar($model = NULL, $defaultRedirect = TRUE)
    {
        if (is_null($model))
        {
            $model = $this->getModel(Request::getInstance());
        }

        return parent::salvar($model, $defaultRedirect);
    }

    public function defaultRedirect($mensagem = 'OK! Gravado!', $type = 'success')
    {
        \App::dontChangeUrl();
        toast($mensagem, $type);
        \App::redirect($this->getPageUrl(), TRUE);
    }

    /**
     * Duplicate the currente mdoel, ask confirmation
     */
    public function duplicar()
    {
        \App::dontChangeUrl();

        $pkValue = $this->getPkValue();
        $view[] = new \View\Label('label', null, 'Tem certeza que deseja duplicar o registro?');

        \View\Blend\Popup::prompt('Duplicação', $view, "p('{$this->getPageUrl()}/duplicarConfirmado/$pkValue')", null, 'small')->show();
    }

    /**
     * Really duplicate current model
     */
    public function duplicarConfirmado()
    {
        \App::dontChangeUrl();
        $model = $this->setModelFromIdUrl();
        $model->duplicate();

        \App::redirect($this->getPageUrl() . '/editar/' . $model->getValue('id'), true);

        toast('Registro duplicado com sucesso !');
    }

    public function parseEvent($event)
    {
        //caso o evento seja salvar
        if ($event == 'salvar')
        {
            $pkName = $this->model->getPrimaryKey()->getName();

            if ($this->getFormValue($pkName))
            {
                $event = self::EVENT_UPDATE;
            }
            else
            {
                $event = self::EVENT_INSERT;
            }
        }

        return parent::parseEvent($event);
    }

    /**
     * Add a button in btnGroup
     *
     * @param \View\View $button
     */
    public function addButton($button, $prepend = false)
    {
        if ($prepend)
        {
            $this->byId('btnGroup')->prepend($button);
        }
        else
        {
            $this->byId('btnGroup')->append($button);
        }

        return $this;
    }

    /**
     * Edit a value of a model from a Grid
     * //TODO this method must be passed to \Component\Grid\Grid
     */
    public function gridEdit()
    {
        \App::dontChangeUrl();
        $columnName = Request::get('columnName');
        $pkValue = str_replace('/', '', Request::get('v'));
        $this->setModelFromIdUrl();
        $model = $this->getModel();
        $column = $model->getColumn($columnName);
        $fieldLayout = $this->getFieldLayout();

        if (is_array($fieldLayout))
        {
            $fieldLayout = $fieldLayout[0];
        }

        $input = $fieldLayout->getInputField($column);
        $input->setId($columnName . '_' . $pkValue);
        $input->setName($columnName . '_' . $pkValue);
        $input->setValue($model->getValue($columnName));
        $pageUrl = $this->getPageUrl();

        if ($input instanceof \View\View)
        {
            $input->blur("p('{$pageUrl}/saveGridEdit/$pkValue/?columnName={$columnName}');");
        }
        else if ($input instanceof \Component\Combo)
        {
            $input->onCreate();
            $inner = $input->getInputValue();
            $inner->change("p('{$pageUrl}/saveGridEdit/$pkValue/?columnName={$columnName}');");
        }
        else
        {
            throw new \UserException('Impossível tornar campo editável!');
        }

        $elementId = 'gridColumn-' . $columnName . '-' . trim($pkValue);
        $this->byId($elementId)->html($input);
        $this->byId($elementId)->attr('onclick', '');
    }

    /**
     * Save the edited value from Grid
     * //TODO this method must be passed to \Component\Grid\Grid
     */
    public function saveGridEdit()
    {
        \App::dontChangeUrl();
        //get column name from request
        $columnName = Request::get('columnName');
        //set model to page from url
        $this->setModelFromIdUrl();
        //store model variable to use later
        $model = $this->getModel();
        //get column from model
        $column = $model->getColumn($columnName);
        //get the column property (alias for column name)
        $columnProperty = $column->getProperty();
        //get the posted edited value
        $value = Request::get($columnProperty . '_' . $model->getId());
        //define the modified value in current model
        $model->setValue($columnName, $value);

        //get pk column to force only update what is neeed
        $pkColumn = $model->getPrimaryKey();
        //lista only columns needed in update
        $columns[$pkColumn . ""] = $pkColumn;
        $columns[$columnName] = $column;
        //update the model in database
        $model->update($columns);
        //refresh the page
        \App::refresh(TRUE);
    }

    /**
     * Return true if the search is filtred
     *
     * @return boolean
     */
    public function isFiltred()
    {
        $q = Request::get('q');
        $isFiltred = strlen($q) > 0;
        $request = Request::getInstance();

        foreach ($request as $var => $value)
        {
            if (stripos($var, 'value') > 0)
            {
                if (is_array($value))
                {
                    foreach ($value as $valuex)
                    {
                        if (strlen($valuex) > 0)
                        {
                            $isFiltred = true;
                        }
                    }
                }
                else
                {
                    if (strlen($value) > 0)
                    {
                        $isFiltred = true;
                    }
                }
            }
        }

        return $isFiltred;
    }

    /**
     * List all acl events
     *
     * @return array
     */
    public static function listAclEvents()
    {
        $events['listar'] = 'Listar';
        $events['adicionar'] = 'Adicionar';
        $events['editar'] = 'Editar';
        $events['remover'] = 'Remover';

        return $events;
    }

    /**
     * Return a "name" for html input considering the form name
     *
     * @param string $id
     * @return string
     */
    public function getInputName($id)
    {
        return $id;
    }

    /**
     * Get form value
     *
     * @param string $var
     * @return string
     */
    public function getFormValue($var)
    {
        return Request::get($var);
    }

    /**
     * Return main div "#divLegal"
     *
     * @return \View\View
     */
    public function getMainDiv()
    {
        return $this->byId('divLegal');
    }

    public function openTrDetail()
    {
        return $this->getGrid()?->openTrDetail();
    }

    /**
     * Return the html from the js call printScreen();
     *
     * @return string
     */
    protected function getPrintScreenHtml()
    {
        $cssPath = BLEND_PATH . '/pdfprintscreen.css';
        $cssFile = new \Disk\File($cssPath, true);
        $css = $cssFile->getContent();

        $html = '<html>';
        $html .= '<style>' . $css . '</style>';
        $html .= '<body>';
        $html .= '<h1>' . Request::get('title') . '</h1>';
        $html .= Request::get('content');
        $html .= '</body>';
        $html .= '</html>';

        return $html;
    }

    /**
     * Called from js printScreen()
     */
    public function printScreen()
    {
        \App::dontChangeUrl();
        $type = Request::get('type') ? Request::get('type') : 'pdf';

        $filePath = str_replace('-', '_' . $this->getPageUrl()) . '_';
        $filePath .= \Type\DateTime::now()->format(\Type\DateTime::MASK_TIMESTAMP_FILE);
        $filePath .= '.' . $type;

        $file = \Disk\File::getFromStorage($filePath);
        $file->createStorageFolderIfNeeded();

        $html = $this->getPrintScreenHtml();

        if ($type == 'pdf')
        {
            $pdf = new \ReportTool\WkPdf('utf-8', 'A4', '', '', 5, 5, 5, 5);
            $pdf->WriteHTML($html);
            $pdf->Output($file->getPath());

            $file->outputToBrowser(TRUE);
        }
        else
        {
            $file->save($html);
            $file->outputToBrowser(TRUE);
        }
    }

    public function columnQuestion()
    {
        \App::dontChangeUrl();
        $columnName = $this->getPkValue();
        $model = $this->getModel();
        $column = $model->getColumn($columnName);

        \View\Blend\Popup::alert($column->getLabel(), $column->getDescription())->show();
    }

    /**
     * Is multiple update allowed
     *
     * @return boolean
     */
    public function isMultipleUpdateAllowed()
    {
        return false;
    }

    public function listar()
    {
        $fields = parent::listar();

        if ($this->isMultipleUpdateAllowed())
        {
            $button = new \View\Ext\Button('multipleEdit', 'edit', 'Edição multipla', 'multipleEdit', 'clean', 'Edição múltipla');
            $this->addButton($button, true);
        }

        return $fields;
    }

    public function multipleEdit()
    {
        \App::dontChangeUrl();

        $model = $this->getModel();
        $columns = $model->getColumns();
        $options = [];

        foreach ($columns as $column)
        {
            if ($column instanceof \Db\Column\Search)
            {
                continue;
            }

            $options[$column->getName()] = $column->getLabel();
        }

        $content = [];
        $content[] = new \View\P(null, 'Selecione os campos a atualizar');

        $select = new \View\Select('seletedColumn', $options, null, '');
        $content[] = $this->getContainer('Adicionar campo', $select, 'col-12');
        $content[] = new \View\Div('', new \View\Button('addColumn', 'Adicionar', 'multipleEditAddField', 'success'), 'col-12');
        $content[] = new \View\Div('result');

        \View\Blend\Popup::confirm('Atualização em massa', $content, 'multipleEditConfirm', null, 'small')->show();
    }

    public function multipleEditAddField()
    {
        \App::dontChangeUrl();

        //toast('multipleEditAddField=' . $seletedColumn);
        $selectedColumn = \DataHandle\Request::get('seletedColumn');
        $selectedValue = \DataHandle\Request::exists($selectedColumn);

        if ($selectedValue)
        {
            throw new \UserException('Campo já adicionado!');
        }

        $model = $this->getModel();
        $column = $model->getColumn($selectedColumn);

        $fieldLayout = $this->getFieldLayout();

        //add support for multiple fieldlayout
        if (is_array($fieldLayout))
        {
            $fieldLayout = $fieldLayout[0];
        }

        $label = $fieldLayout->getLabel($column);
        $input = $fieldLayout->getInputField($column, 'col-12');
        $div = $fieldLayout->getContain($input, $label, 'notnull');
        $div->addClass('col-12');

        $removeCode = '$(this).parent(\'.field-contain\').remove();';
        $remove = new \View\Ext\Icon('trash', null, $removeCode, 'multiple-edit-remove');

        $div->append($remove);
        $this->byId('seletedColumn')->val('');
        $this->byId('result')->append($div);
    }

    public function multipleEditConfirm()
    {
        \App::dontChangeUrl();
        $dataSource = $this->getDataSource();
        $this->addFiltersToDataSource($dataSource);
        $count = $dataSource->getCount();

        $content[] = 'Essa ação é irreversível. Execute com atenção!';

        \View\Blend\Popup::prompt('Confirma atualização em massa de ' . $count . ' registros', $content, 'multipleEditExecute')->show();
    }

    public function multipleEditExecute()
    {
        \App::dontChangeUrl();
        $dataSource = $this->getDataSource();
        $this->addFiltersToDataSource($dataSource);
        $dataSource->setPaginationLimit(null);
        $dataSource->setPage(0);
        $data = $dataSource->getData();

        $model = $this->getModel();
        $columns = $model->getColumns();

        $posted = [];

        foreach ($columns as $column)
        {
            if ($column instanceof \Db\Column\Search)
            {
                continue;
            }

            if (\DataHandle\Request::exists($column->getName()))
            {
                $posted[$column->getName()] = \DataHandle\Request::get($column->getName());
            }
        }

        $executed = 0;

        foreach ($data as $model)
        {
            foreach ($posted as $property => $value)
            {
                $model->setValue($property, $value);
            }

            $errors = $model->validate();

            if (is_array($errors) && count($errors) > 0)
            {
                continue;
            }

            try
            {
                $model->save();
            }
            catch (\Exception $exception)
            {
                continue;
            }

            $executed++;
        }

        \View\Blend\Popup::delete();
        toast('Atualização em massa executada com sucesso! Executados: ' . $executed . '/' . count($data));
        \App::refresh(true);
    }

}
