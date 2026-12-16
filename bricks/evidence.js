  const cfg = window.optimalConfig || {};
  let cookieChoice = cfg.choice || '';
  const choiceButtons = [...document.querySelectorAll('[data-cookie]')];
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
  const extra = byId('cookie-extra');
  function sendEvent(choice, signal) {
    return fetch(cfg.url, {method:'POST', credentials:'same-origin', keepalive:true, signal,
      body:new URLSearchParams({action:'optimal_choice',choice,ref:cfg.ref,nonce:cfg.nonce})});
  }
  function logClick(key) {
    if (cookieChoice === 'analytics') sendEvent(key).catch(()=>{});
  }
  const actions = [
    ['[data-goal]', 'goal'], ['[data-object]', 'object'], ['[data-case-open]', 'case'],
    ['a[href^="tel:"]','call'], ['a[href^="mailto:"]','email'],
    ['[data-doc="privacy"]','privacy'], ['[data-doc="consent"]','consent'],
    ['#load-office-map,#expand-office-map,.map-actions a','map'],
    ['#lead-form [type="submit"]','submit'], ['a[href="#zayavka"]','cta'],
    ['#main-nav a','nav'], ['#faq .accordion-title-wrapper','faq']
  ];
  document.addEventListener('click',event=>{
    if (!event.isTrusted || cookieChoice !== 'analytics') return;
    const action=actions.find(([selector])=>event.target.closest?.(selector));
    if(action) logClick(action[1]);
  },true);
  lead?.addEventListener('change',({target})=>{
    const id=target.name?.replace('[]','');
    const field={'form-field-optprv':'priv','form-field-optcns':'cns'}[id];
    if(field) logClick((target.checked?'check_':'uncheck_')+field);
  });
  async function rememberChoice(action) {
    choiceButtons.forEach(el=>el.disabled=true);
    const controller=new AbortController();
    const timer=setTimeout(()=>controller.abort(),8000);
    try {
      const response=await sendEvent(action,controller.signal);
      if (!response.ok || !(await response.json()).success) throw Error('save');
      cookieChoice=['analytics','save_on'].includes(action)?'analytics':'essential';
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
