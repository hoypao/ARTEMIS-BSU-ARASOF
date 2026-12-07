/* Presentation and keyboard behavior only. Existing review handlers own all mutations. */
(function(){
  var modal=document.getElementById('viewAppModal');
  var video=document.getElementById('viewAppVideo');
  var media=window.matchMedia('(max-width:1023px)');
  var selected='evidence',returnFocus=null;
  function syncPane(){
    if(!modal)return;
    modal.dataset.reviewPane=selected;
    var evidence=document.getElementById('applicationReviewEvidence');
    var decision=document.getElementById('applicationReviewDecision');
    evidence.setAttribute('aria-hidden',String(media.matches&&selected!=='evidence'));
    decision.setAttribute('aria-hidden',String(media.matches&&selected!=='decision'));
    if(media.matches&&selected!=='evidence')video.pause();
    modal.querySelectorAll('[data-review-pane]').forEach(function(tab){var active=tab.dataset.reviewPane===selected;tab.setAttribute('aria-selected',String(active));tab.tabIndex=active?0:-1;});
  }
  document.querySelectorAll('[data-review-pane]').forEach(function(tab){
    tab.addEventListener('click',function(){selected=tab.dataset.reviewPane;syncPane();});
    tab.addEventListener('keydown',function(event){if(!['ArrowLeft','ArrowRight','Home','End'].includes(event.key))return;event.preventDefault();selected=event.key==='Home'?'evidence':event.key==='End'?'decision':selected==='evidence'?'decision':'evidence';syncPane();modal.querySelector('[data-review-pane="'+selected+'"]').focus();});
  });
  if(modal){
    video.addEventListener('error',function(){
      if(!video.hasAttribute('src'))return;
      video.hidden=true;
      document.getElementById('viewAppVideoError').hidden=false;
    });
    var wasHidden=modal.classList.contains('hidden');
    new MutationObserver(function(){
      var hidden=modal.classList.contains('hidden');
      if(hidden===wasHidden)return;
      wasHidden=hidden;
      if(hidden){video.pause();if(returnFocus&&returnFocus.isConnected)returnFocus.focus({preventScroll:true});}
      else{
        selected='evidence';syncPane();returnFocus=document.activeElement;
        modal.querySelectorAll('.review-dialog-scroll').forEach(function(pane){pane.scrollTop=0;});
        modal.querySelector('.view-app-close').focus({preventScroll:true});
      }
    }).observe(modal,{attributes:true,attributeFilter:['class']});
    document.addEventListener('keydown',function(event){
      if(modal.classList.contains('hidden'))return;
      if(Array.from(document.querySelectorAll('[id$="Modal"]:not(.hidden)')).some(function(other){return other!==modal&&other.getClientRects().length;}))return;
      if(event.key==='Escape'){event.preventDefault();modal.querySelector('.view-app-close').click();return;}
      if(event.key!=='Tab')return;
      var items=Array.from(modal.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),summary,video[controls],[tabindex="0"]')).filter(function(el){return el.getAttribute('tabindex')!=='-1'&&el.getClientRects().length&&!el.closest('[aria-hidden="true"]');});
      if(!items.length)return;
      if(event.shiftKey&&(document.activeElement===items[0]||!modal.contains(document.activeElement))){event.preventDefault();items[items.length-1].focus();}
      else if(!event.shiftKey&&(document.activeElement===items[items.length-1]||!modal.contains(document.activeElement))){event.preventDefault();items[0].focus();}
    });
    media.addEventListener('change',syncPane);syncPane();
  }
  document.querySelectorAll('[data-open-bantog-panel]').forEach(function(button){button.addEventListener('click',function(){setSection('applications');var panel=document.querySelector('.admin-bantog-setup');panel.open=true;panel.scrollIntoView({block:'start',behavior:window.matchMedia('(prefers-reduced-motion:reduce)').matches?'instant':'smooth'});panel.querySelector('summary').focus({preventScroll:true});});});
})();
