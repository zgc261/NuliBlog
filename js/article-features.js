(function(){
    'use strict';
    function init(){
        document.querySelectorAll('[data-showcase="reading"],[data-showcase="resources"],[data-showcase="projects"],[data-showcase="products"]').forEach(function(root){
            var kind=root.dataset.showcase,buttons=Array.from(root.querySelectorAll('[data-view-mode]'));
            var allowed=buttons.map(function(b){return b.dataset.viewMode;}),key='NuliBlog-view-'+kind;
            function apply(value,save){if(kind==='reading'&&value==='compact')value='cover-large';if(allowed.indexOf(value)<0)value=kind==='reading'?'detail':'2';root.dataset.viewMode=value;buttons.forEach(function(button){button.setAttribute('aria-pressed',String(button.dataset.viewMode===value));});if(save){try{localStorage.setItem(key,value);}catch(ignore){}}}
            var saved='';try{saved=localStorage.getItem(key)||'';}catch(ignore){}apply(saved,false);
            buttons.forEach(function(button){button.addEventListener('click',function(){apply(button.dataset.viewMode,true);});});
        });
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
