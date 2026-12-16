  const cfg = window.optimalConfig || {};
  let cookieChoice = cfg.choice || '';
  const choiceButtons = [...document.querySelectorAll('[data-cookie]')];
  const accept = banner.querySelector('[data-cookie="analytics"]');
  const decline = banner.querySelector('[data-cookie="essential"]');
  const lead = byId('lead-form');
  if (lead && cfg.ref) {
    lead.classList.add('ym-hide-content');
    document.addEventListener('bricks/form/submit', ({detail}) => {
      if (detail?.elementId!==lead.dataset.elementId || !detail.formData) return;
      const formData=detail.formData;
      formData.set('referrer',location.origin+'/');
      formData.set('urlParams','{}');
      formData.set('op_version',cfg.version);
      formData.set('op_ref',cfg.ref);
      formData.set('op_proof',cfg.nonce);
      formData.set('referrer_url',location.origin+'/');
    });
  }
  const stopKey = 'optimaleng-stop';
  try {
    localStorage.removeItem('optimaleng-cookie-v2');
    if (localStorage.getItem(stopKey)) cookieChoice='essential';
  } catch {}
  const stopTracking = () => {
    if (started && window.ym && cfg.counter) window.ym(cfg.counter,'destruct');
    for (const name of document.cookie.split(';').map(pair=>pair.split('=')[0].trim())) {
      if (!/^_ym_[a-z0-9_]+$/i.test(name)) continue;
      for (const suffix of ['', '; Domain='+location.hostname]) {
        document.cookie = name+'=; Path=/; Max-Age=0; Secure'+suffix;
      }
    }
  };
  let started=false;
  const track = () => {
    if (!cfg.counter || cookieChoice!=='analytics' || started || window.ym ||
        document.querySelector('script[src*="mc.yandex."]')) return;
    started=true;
    const ym=window.ym=function(){(ym.a=ym.a||[]).push(arguments);};
    ym.l=Date.now();
    const tag=document.createElement('script');
    tag.src='https://mc.yandex.ru/metrika/tag.js';
    tag.referrerPolicy='no-referrer';
    tag.async=true;
    document.head.append(tag);
    ym(cfg.counter,'init',{defer:true,webvisor:false,clickmap:false,trackLinks:false,trackHash:false,accurateTrackBounce:false,sendTitle:false});
    ym(cfg.counter,'hit',location.origin+'/',{referer:''});
  };
  document.addEventListener('bricks/form/success',event=>{
    if (started && cookieChoice==='analytics' && event.detail?.elementId==='opaaio')
      window.ym?.(cfg.counter,'reachGoal','lead_sent');
  });
  window.addEventListener('storage',event=>{
    if (event.key===stopKey && event.newValue && cookieChoice==='analytics') {
      cookieChoice='essential';
      stopTracking();
      location.reload();
    }
  });
  if (!cfg.counter) {
    accept.hidden=true;
    decline.textContent='Понятно';
    cookieExtra.disabled=true;
    byId('analytics-note').textContent='Счётчик не подключён. Данные в Яндекс.Метрику не передаются.';
  }
  track();
  async function rememberChoice(value) {
    const previous=cookieChoice;
    if (value==='essential') {
      cookieChoice=value;
      try {localStorage.setItem(stopKey,'1');} catch {}
      if (previous==='analytics' && started) stopTracking();
    }
    choiceButtons.forEach(el=>el.disabled=true);
    const controller=new AbortController();
    const timer=setTimeout(()=>controller.abort(),8000);
    try {
      const response=await fetch(cfg.url,{method:'POST',credentials:'same-origin',signal:controller.signal,
        body:new URLSearchParams({action:'optimal_choice',choice:value,ref:cfg.ref,nonce:cfg.nonce})});
      if (!response.ok || !(await response.json()).success) throw Error('save');
      cookieChoice=value;
      try {localStorage.removeItem(stopKey);} catch {}
      if (previous==='analytics' && value!=='analytics') location.reload();
      else track();
      return true;
    } catch {
      const parent=dialog.open?cookieOptions:banner.querySelector('.cookie-explainer');
      if (!parent.querySelector('[role="alert"]')) {
        const note=document.createElement('span');
        note.role='alert';
        note.textContent='Не удалось сохранить выбор. Обновите страницу и повторите.';
        parent.append(note);
      }
      return false;
    } finally {
      clearTimeout(timer);
      choiceButtons.forEach(el=>el.disabled=false);
    }
  }

  // Chrome hit-tests the root snapshot as <html> until the page turn finishes.
  // Interrupt on movement into the revealed desktop navigation. A stationary
  // pointer may already be there. Only replay its same-position anchor click.
  const returningLink = event => {
    if (document.documentElement.dataset.turn !== 'back' || event.target !== document.documentElement ||
        event.pointerType !== 'mouse' || event.ctrlKey || event.altKey || event.metaKey || event.shiftKey) return;
    return [...document.querySelectorAll('#main-nav a[href^="#"]')].find(link => {
      const rect=link.getBoundingClientRect();
      return rect.width && rect.height && event.clientX >= rect.left && event.clientX < rect.right &&
        event.clientY >= rect.top && event.clientY < rect.bottom;
    });
  };
  window.addEventListener('pointermove', event => {
    if (event.buttons===0 && returningLink(event)) pageTurn?.skipTransition();
  }, {capture:true,passive:true});
  let pendingAnchor;
  window.addEventListener('pointerdown',event=>{
    const link=event.button===0 && returningLink(event);
    pendingAnchor=link && {link,x:event.clientX,y:event.clientY,time:event.timeStamp};
  },true);
  window.addEventListener('click',event=>{
    const pending=pendingAnchor;
    pendingAnchor=null;
    if (!pending || event.target!==document.documentElement || event.button!==0 ||
        event.timeStamp-pending.time>600 || Math.hypot(event.clientX-pending.x,event.clientY-pending.y)>5) return;
    requestAnimationFrame(()=>{
      const hit=document.elementFromPoint(event.clientX,event.clientY);
      if (pending.link.contains(hit)) pending.link.click();
    });
  },true);
