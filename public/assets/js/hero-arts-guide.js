/* Keyboard-accessible, local tab guide. No effect on the hero slideshow. */
(function(){
  var guide=document.querySelector('.hero-arts-guide');
  if(!guide)return;
  var tabs=Array.from(guide.querySelectorAll('[role="tab"]'));
  function select(tab,focus){
    tabs.forEach(function(item){
      var active=item===tab;
      item.setAttribute('aria-selected',String(active));
      item.tabIndex=active?0:-1;
      document.getElementById(item.getAttribute('aria-controls')).hidden=!active;
    });
    if(focus)tab.focus();
  }
  tabs.forEach(function(tab,index){
    tab.addEventListener('click',function(){select(tab,false);});
    tab.addEventListener('keydown',function(event){
      var next;
      if(event.key==='ArrowRight')next=(index+1)%tabs.length;
      else if(event.key==='ArrowLeft')next=(index+tabs.length-1)%tabs.length;
      else if(event.key==='Home')next=0;
      else if(event.key==='End')next=tabs.length-1;
      else return;
      event.preventDefault();select(tabs[next],true);
    });
  });
})();
