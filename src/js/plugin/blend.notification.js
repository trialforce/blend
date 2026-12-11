/* global blend, Notification */

/**
 * Simple blend js plugin
 * 
 */

blend.notification = {};
blend.plugins.push(blend.notification);
blend.notification.defaultIcon = '';

blend.notification.register = function ()
{
    blend.notification.requestPermission();
};
 
blend.notification.requestPermission = async function()
{
    if (!("Notification" in window)) 
    {
        console.error('Esse browser não suporta notificações desktop');
        return false;
    } 
    else 
    {
        if (Notification.permission !== 'denied') 
        {
            return await Notification.requestPermission();
        }
    }
}

blend.notification.fallback = function (titulo, conteudo, link, icon, linkExibida)
{
    let holder = document.createElement('span');

    if (icon)
    {
        let imagem = document.createElement('img');
        imagem.src = icon;
        imagem.className = 'toast-icon';
        imagem.alt = 'Ícone da notificação';
        imagem.loading = 'lazy';
        imagem.width = 24;
        imagem.height = 24;
        imagem.style.marginRight = '8px';
        imagem.style.verticalAlign = 'middle';
        holder.appendChild(imagem);
    }

    let texto = document.createElement('span');
    texto.textContent = titulo + ': ' + conteudo + ' ';
    holder.appendChild(texto);

    if (link)
    {
        try
        {
            let url = new URL(link, document.baseURI);

            if (url.protocol === 'http:' || url.protocol === 'https:')
            {
                let ancora = document.createElement('a');
                ancora.href = url.href;
                ancora.className = 'toast-link';
                ancora.target = '_blank';
                ancora.rel = 'noopener noreferrer';
                ancora.textContent = 'Abrir';
                holder.appendChild(ancora);
            }
        }
        catch (error)
        {
            console.error('Link de notificação inválido.', error);
        }
    }

    if (typeof toast === 'function')
    {
        toast(holder.innerHTML, 'info', 10000);
    }

    if (linkExibida && typeof p === 'function')
    {
        p(linkExibida);
    }
};

blend.notification.new = async function (titulo, conteudo, link, icon, linkExibida)
{
    if (typeof stripTags== 'function')
    {
        conteudo = stripTags(conteudo);
    }
    
    if ( typeof icon == 'undefined' || !icon || icon == '')
    {
        icon = blend.notification.defaultIcon;
    }

    if (!("Notification" in window) || Notification.permission !== 'granted')
    {
        blend.notification.fallback(titulo, conteudo, link, icon, linkExibida);
        return false;
    }
    
    let notification = new Notification(titulo,
    {
      body: conteudo,
      icon: icon
    });

    if (typeof linkExibida != 'undefined' && linkExibida && typeof p == 'function')
    {
        notification.onshow = function ()
        {
            p(linkExibida);
        };
    }
    
    if ( typeof link == 'undefined' || !link || link == '')
    {
        link = document.querySelector('base').getAttribute('href');
    }
    
    notification.onclick = function (event)
    {
        event.preventDefault();
        window.open(link);
        notification.close();
    };

    return true;
};
