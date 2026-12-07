/* Source-based OCA assistant: no external API or document uploads. */
(function () {
  'use strict';
  var script = document.currentScript;
  var base = script ? script.src.replace(/\/assets\/js\/ask-spartan\.js.*$/, '') : location.origin;
  function escapeHtml(value) { return String(value).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
  function format(text) { return escapeHtml(text).replace(/\*\*(.*?)\*\*/g,'<strong>$1</strong>').replace(/\n/g,'<br>'); }
  function init(root) {
    if (root.dataset.spartanReady) return;
    root.dataset.spartanReady = 'true';
    var panel=root.querySelector('.spartan-panel'), list=root.querySelector('.spartan-messages');
    var end=root.querySelector('.spartan-end'), input=root.querySelector('.spartan-input'), send=root.querySelector('.spartan-send');
    var typing=root.querySelector('.spartan-typing'), composer=root.querySelector('.spartan-composer');
    var fab=root.querySelector('.spartan-fab'), backdrop=root.querySelector('.spartan-backdrop');
    var busy=false, resetNext=true;
    function icons() { if(window.lucide) window.lucide.createIcons(); }
    function scroll() {
      var messages=list.querySelectorAll('.spartan-message');var last=messages[messages.length-1];
      // Start long answers at their heading instead of jumping past it.
      if(last&&last.offsetHeight>list.clientHeight-30)list.scrollTop+=last.getBoundingClientRect().top-list.getBoundingClientRect().top-12;
      else list.scrollTop=list.scrollHeight;
    }
    function update() {
      send.disabled=busy||!input.value.trim();
      root.querySelectorAll('.spartan-suggestion').forEach(function(button){button.disabled=busy;});
      root.querySelector('.spartan-reset').disabled=busy;
      typing.classList.toggle('hidden',!busy);
      list.setAttribute('aria-busy',String(busy));
    }
    function render(role,text,data) {
      var wrap=document.createElement('div'); wrap.className='spartan-message'+(role==='user'?' spartan-message-user':'');
      var bubble=document.createElement('div'); bubble.className='spartan-bubble'; bubble.innerHTML=format(text); wrap.appendChild(bubble);
      if(data&&Array.isArray(data.actions)) {
        var links=document.createElement('div'); links.className='spartan-message-links';
        data.actions.slice(0,3).forEach(function(action){
          if(typeof action.path!=='string'||!action.path.startsWith('/')||action.path.startsWith('//'))return;
          var destination=new URL(base+action.path);
          if(destination.origin!==new URL(base).origin)return;
          var link=document.createElement('a'); link.href=destination.href; link.textContent=String(action.label||'Open service'); links.appendChild(link);
        });
        if(links.childElementCount)wrap.appendChild(links);
      }
      if(data&&Array.isArray(data.sources)&&data.sources.length) {
        var details=document.createElement('details'); details.className='spartan-source';
        var summary=document.createElement('summary'); summary.textContent='View guidance source'; details.appendChild(summary);
        data.sources.forEach(function(source){var p=document.createElement('p');p.textContent=source;details.appendChild(p);});wrap.appendChild(details);
      }
      var time=document.createElement('time'); time.dateTime=new Date().toISOString();time.textContent=new Date().toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'});wrap.appendChild(time);
      list.insertBefore(wrap,typing);scroll();return wrap;
    }
    function greeting() { render('bot',"Hi, I'm **Spartan**, your OCA student guide.\n\nAsk about auditions, stipend, PATHFit, BANTOG, or your application. You can ask in English or Filipino."); }
    async function ask(raw, retryWrap) {
      var text=String(raw||'').trim(); if(!text||busy)return;
      if(text.length>2000){render('bot','Please keep your question within 2,000 characters.');return;}
      if(retryWrap)retryWrap.remove(); else render('user',text);
      input.value=''; busy=true;update();scroll();
      var controller=new AbortController();
      var timeout=setTimeout(function(){controller.abort();},15000);
      try {
        var response=await fetch(base+'/chat',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':root.dataset.csrf||''},body:JSON.stringify({message:text,reset_context:resetNext}),signal:controller.signal});
        var data=await response.json();
        if(!response.ok||typeof data.reply!=='string')throw new Error(data.error||'Unable to load a reply.');
        resetNext=false;render('bot',data.reply,data);
      }catch(error){
        var message=error.name==='AbortError'?'The reply took too long. Please try again.':'I could not reach the OCA guide. Please retry or contact OCA at oca.arasof@g.batstate-u.edu.ph.';
        var wrap=render('bot',message);var retry=document.createElement('button');retry.type='button';retry.className='spartan-retry';retry.textContent='Try again';retry.addEventListener('click',function(){ask(text,wrap);});wrap.appendChild(retry);
      }finally{clearTimeout(timeout);busy=false;update();scroll();}
    }
    composer.addEventListener('submit',function(event){event.preventDefault();ask(input.value);});
    input.addEventListener('input',update);
    input.addEventListener('keydown',function(event){if(event.key==='Enter'&&event.isComposing)event.preventDefault();});
    root.querySelectorAll('.spartan-suggestion').forEach(function(button){button.addEventListener('click',function(){ask(button.textContent);});});
    root.querySelector('.spartan-reset').addEventListener('click',function(){if(busy)return;list.querySelectorAll('.spartan-message').forEach(function(node){node.remove();});resetNext=true;greeting();input.focus({preventScroll:true});});
    if(fab) {
      function open() { fab.classList.add('hidden');fab.setAttribute('aria-expanded','true');panel.classList.remove('hidden');backdrop.classList.remove('hidden');panel.setAttribute('aria-modal',String(matchMedia('(max-width:767px)').matches));input.focus({preventScroll:true});scroll(); }
      function close() { panel.classList.add('hidden');backdrop.classList.add('hidden');fab.classList.remove('hidden');fab.setAttribute('aria-expanded','false');fab.focus({preventScroll:true}); }
      fab.addEventListener('click',open); root.querySelector('.spartan-close').addEventListener('click',close);backdrop.addEventListener('click',close);
      document.addEventListener('keydown',function(event){
        if(panel.classList.contains('hidden'))return;
        if(event.key==='Escape'){event.preventDefault();close();return;}
        if(event.key!=='Tab'||!matchMedia('(max-width:767px)').matches)return;
        var nodes=Array.from(panel.querySelectorAll('button:not(:disabled),a,input,summary,[tabindex="0"]')).filter(function(node){return node.getClientRects().length;});
        var first=nodes[0],last=nodes[nodes.length-1];
        if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}
      });
    }
    greeting();update();icons();
  }
  function start(){document.querySelectorAll('.ask-spartan-root').forEach(init);}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
