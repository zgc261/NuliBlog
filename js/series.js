(function(){
    'use strict';
    function init(){
        document.querySelectorAll('.series-book-cover img').forEach(function(img){function fail(){img.hidden=true;}img.addEventListener('error',fail);if(img.complete&&!img.naturalWidth)fail();});
        var catalogue=document.querySelector('.series-catalogue');if(!catalogue)return;
        function setBranch(button,open){var branch=document.getElementById(button.getAttribute('aria-controls'));if(!branch)return;branch.hidden=!open;button.setAttribute('aria-expanded',String(open));button.setAttribute('aria-label',open?'折叠子目录':'展开子目录');}
        catalogue.addEventListener('click',function(event){var branch=event.target.closest('[data-series-toggle]');if(branch){setBranch(branch,branch.getAttribute('aria-expanded')!=='true');return;}
            if(event.target.closest('[data-series-expand-all],[data-series-collapse-all]')){var open=!!event.target.closest('[data-series-expand-all]');catalogue.querySelectorAll('[data-series-toggle]').forEach(function(button){setBranch(button,open);});return;}
            var button=event.target.closest('[data-series-excerpt]');if(button){var panel=document.getElementById(button.getAttribute('aria-controls'));if(!panel)return;var open=button.getAttribute('aria-expanded')!=='true';panel.hidden=!open;button.setAttribute('aria-expanded',String(open));button.textContent=open?'收起摘要':'摘要';}
        });
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
