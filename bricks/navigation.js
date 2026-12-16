(() => {
  if (!document.querySelector('.site-view')) return;
  document.documentElement.dataset.concept = 'architecture';

  // Preserve the approved logo colors using the native Image element as the source.
  for (const image of document.querySelectorAll('.site-view .brand > img.brand-logo')) {
    if (!/\/(?:optimaleng-)?optimal-logo(?:-\d+)?\.png$/.test(new URL(image.src).pathname)) continue;
    const link = image.parentElement;
    link.style.setProperty('--opt-logo-image', `url(${JSON.stringify(image.src)})`);
    link.setAttribute('data-opt-logo', '');
  }

  // Bricks keeps these editable containers in the tree. Upgrade only their semantic shell on the frontend.
  for (const placeholder of document.querySelectorAll('[data-op-tag]')) {
    const replacement = document.createElement(placeholder.dataset.opTag);
    for (const {name, value} of [...placeholder.attributes]) {
      if (name !== 'data-op-tag') replacement.setAttribute(name, value);
    }
    (replacement.content || replacement).append(...placeholder.childNodes);
    placeholder.replaceWith(replacement);
  }

  const form = document.getElementById('lead-form');
  if (!form) return;
  const fields = {
    goal: form.querySelector('select[name="form-field-optgol"]'),
    object: form.querySelector('select[name="form-field-optobj"]'),
    phone: form.querySelector('[name="form-field-opttel"]'),
  };
  for (const [key, field] of Object.entries(fields)) {
    if (field) field.dataset.optField = key;
  }
  for (const [id, type] of [['optcns','consent'],['optprv','privacy']]) {
    const checkbox = form.querySelector('input[name^="form-field-'+id+'"]');
    const label = checkbox?.nextElementSibling || checkbox?.labels?.[0];
    if (!label) continue;
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'agreement-link';
    button.dataset.doc = type;
    button.setAttribute('aria-haspopup','dialog');
    button.textContent = label.textContent.trim();
    label.after(button);
    label.classList.add('op-screen-reader-text');
    checkbox.closest('.form-group')?.classList.add('op-agreement');
  }
  fields.phone?.setAttribute('autocomplete','tel');
  fields.phone?.setAttribute('inputmode','tel');
})();
(() => {
  if (!document.querySelector('.site-view')) return;
  const root = document.documentElement;
  const byId = (id) => document.getElementById(id);
  const goal = document.querySelector('[data-opt-field="goal"]');
  const object = document.querySelector('[data-opt-field="object"]');
  if (!goal || !object) return;
  const banner = byId('cookie-banner');
  const dialog = byId('docs');
  const backTop = byId('back-top');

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
    if (!cfg.url || !cfg.ref || !cfg.nonce) return Promise.reject(new Error('Missing site configuration'));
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
  const titles = {"privacy": "Политика конфиденциальности", "consent": "Согласие на обработку персональных данных", "cookies": byId("doc-title").textContent.trim() || "Настройки cookie"};

  const context = byId('goal-context');
  const initialContext = context.textContent;
  function showContext() {
    document.querySelectorAll('[data-goal]').forEach((card) => {
      card.dataset.selected = String(card.dataset.goal === goal.value);
    });
    document.querySelectorAll('[data-object]').forEach((card) => {
      card.dataset.selected = String(card.dataset.object === object.value);
    });
    context.textContent = goal.value
      ? 'Цель выбрана: ' + goal.selectedOptions[0].textContent + '. Теперь выберите объект.'
      : initialContext;
  }

  function onEdit() { showContext(); }
  goal.addEventListener('change', showContext);
  object.addEventListener('change', showContext);

  // Link navigation and wheel motion are mutually exclusive.
  let jumpFrame = 0;
  let pageTurn = null;
  const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
  const compactContact = matchMedia('(max-width:800px), (orientation:landscape) and (max-height:540px)');
  const faq = byId('faq');
  const contactSide = faq.parentElement;
  function positionFaq() {
    const parent = compactContact.matches ? contactSide.parentElement : contactSide;
    parent.prepend(faq);
  }
  positionFaq();
  compactContact.addEventListener('change', positionFaq);
  function layoutTop(node) {
    let top = 0;
    for (; node; node = node.offsetParent) top += node.offsetTop;
    return top;
  }
  function cancelJump() {
    pageTurn?.skipTransition();
    cancelAnimationFrame(jumpFrame);
    jumpFrame = 0;
  }
  // Filter wheel steps only. Keep the native document, scrollbar and touch scrolling.
  let wheelFrame = 0;
  // One response for small trackpad deltas and large wheel notches alike.
  const wheelResponse = 21;
  let wheelTarget, wheelPosition, wheelTime, wheelLimit;
  let wheelVelocity = 0;
  function stopWheel() {
    cancelAnimationFrame(wheelFrame);
    wheelFrame = 0;
    wheelVelocity = 0;
  }
  function advanceWheel(now) {
    if (Math.abs(scrollY - wheelPosition) > 2 || reducedMotion.matches) {
      stopWheel();
      return;
    }
    // Exact critically damped response in seconds, independent of refresh rate.
    const dt = Math.min(.05, Math.max(0, (now - wheelTime) / 1000));
    wheelTime = now;
    const offset = wheelPosition - wheelTarget;
    const slope = wheelVelocity + wheelResponse * offset;
    const decay = Math.exp(-wheelResponse * dt);
    wheelVelocity = (wheelVelocity - wheelResponse * slope * dt) * decay;
    wheelPosition = wheelTarget + (offset + slope * dt) * decay;
    // Momentum can briefly carry a reversal past a document edge.
    if (wheelPosition < 0 || wheelPosition > wheelLimit) {
      wheelPosition = Math.max(0, Math.min(wheelLimit, wheelPosition));
      wheelVelocity = 0;
    }
    const done = Math.abs(wheelTarget - wheelPosition) < .35 && Math.abs(wheelVelocity) < 8;
    window.scrollTo({top:done ? wheelTarget : wheelPosition, behavior:'instant'});
    if (done) stopWheel();
    else wheelFrame = requestAnimationFrame(advanceWheel);
  }
  window.addEventListener('wheel', event => {
    cancelJump();
    if (!event.cancelable || event.defaultPrevented || reducedMotion.matches ||
        event.ctrlKey || event.metaKey || event.shiftKey || !event.deltaY ||
        Math.abs(event.deltaX) > Math.abs(event.deltaY) ||
        event.target.closest?.('dialog, textarea, [contenteditable], #main-nav.brx-open')) {
      stopWheel();
      return;
    }
    const unit = event.deltaMode === 1 ? 16 : event.deltaMode === 2 ? innerHeight : 1;
    const delta = event.deltaY * unit;
    wheelLimit = Math.max(0, root.scrollHeight - innerHeight);
    const y = scrollY;
    if (!wheelFrame || Math.abs(y - wheelPosition) > 2) {
      stopWheel();
      wheelTarget = wheelPosition = y;
      wheelTime = performance.now();
    } else if ((wheelTarget - wheelPosition) * delta < 0) {
      // Drop queued distance, but keep velocity so the spring brakes through zero.
      wheelTarget = wheelPosition;
    }
    wheelTarget = Math.max(0, Math.min(wheelLimit, wheelTarget + delta));
    if (wheelTarget === y && !wheelFrame) return;
    event.preventDefault();
    if (!wheelFrame) wheelFrame = requestAnimationFrame(advanceWheel);
  }, {passive:false});
  ['touchstart', 'pointerdown', 'keydown', 'resize', 'blur', 'popstate'].forEach(type =>
    window.addEventListener(type, () => { stopWheel(); cancelJump(); }, {passive:true}));
  function goToPosition(top) {
    stopWheel();
    cancelJump();
    const start = scrollY;
    const end = Math.max(0, Math.min(top, root.scrollHeight - innerHeight));
    const travel = end - start;
    if (reducedMotion.matches || Math.abs(travel) < 2) {
      window.scrollTo({ top: end, behavior: 'instant' });
      return;
    }
    const screens = Math.abs(travel) / innerHeight;
    // Long links move a single sheet instead of racing through intermediate sections.
    if (screens > 1.55 && document.startViewTransition) {
      root.dataset.turn = travel > 0 ? 'forward' : 'back';
      const turn = document.startViewTransition(() => {
        closeNavigation();
        window.scrollTo({top:end, behavior:'instant'});
        header.toggleAttribute('data-withdrawn', travel > 0);
        lastScroll = scrollY;
        distance = 0;
      });
      pageTurn = turn;
      turn.ready.catch(() => {});
      turn.finished.finally(() => {
        if (pageTurn === turn) {
          delete root.dataset.turn;
          pageTurn = null;
        }
      });
      return;
    }
    const duration = Math.min(3600, 610 + 560 * screens);
    const begin = performance.now();
    function advance(now) {
      const t = Math.max(0, Math.min(1, (now - begin) / duration));
      window.scrollTo({top: start + travel * (.5 - .5 * Math.cos(Math.PI * t)), behavior:'instant'});
      jumpFrame = t < 1 ? requestAnimationFrame(advance) : 0;
    }
    jumpFrame = requestAnimationFrame(advance);
  }

  document.querySelectorAll('a[href^="#"]').forEach((link) => {
    link.addEventListener('click', (event) => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      if (link.dataset.goal) {
        goal.value = link.dataset.goal;
        onEdit(goal);
      }
      if (link.dataset.object) {
        object.value = link.dataset.object;
        onEdit(object);
      }
      // Native fragment scrolling uses the transformed box of a covered section.
      const section = byId(link.hash.slice(1));
      if (section?.matches('.edition > section, #stoimost, #documents, #zayavka, #office-map, #top')) {
        event.preventDefault();
        const sheet = section.closest('.edition > section, #stoimost');
        const top = layoutTop(section);
        if (location.hash !== link.hash) history.pushState(null, '', link.hash);
        const adminOffset = parseFloat(getComputedStyle(header).top) || 0;
        const inset = adminOffset + (top < scrollY ? header.offsetHeight : 0);
        goToPosition(section.id === 'top' ? 0 : top - inset - (section === sheet ? 0 : 16));
        if (section.id === 'documents') section.focus({preventScroll:true});
      }
      const heads = {
        '#obekty': 'objects-title',
        '#zayavka': 'lead-title',
        '#celi': 'goals-title',
        '#top': 'top'
      };
      const target = byId(heads[link.getAttribute('href')]) || section?.querySelector('h2');
      if (target?.matches('h2')) target.tabIndex = -1;
      if (target) requestAnimationFrame(() => target.focus({ preventScroll: true }));
    });
  });

  const docText = byId('doc-text');
  const cookieOptions = byId('cookie-options');
  let docTrigger = null;
  document.querySelectorAll('[data-doc]').forEach(button => {
    button.addEventListener('click', () => {
      const key = button.dataset.doc;
      const isCookies = key === 'cookies';
      dialog.dataset.document = key;
      byId('doc-title').textContent = titles[key];
      docText.replaceChildren();
      if (!isCookies) docText.append(byId('document-' + key).content.cloneNode(true));
      cookieOptions.hidden = !isCookies;
      if (isCookies) {
        extra.checked=cookieChoice==='analytics';
        sendEvent('settings').catch(()=>{});
      }
      if (!dialog.open) {
        docTrigger = button;
        dialog.showModal();
      }
      dialog.querySelector('.docs-scroll').scrollTop = 0;
      const docFocus = button.matches(':focus-visible') ? byId('close-doc') : byId('doc-title');
      if (docFocus.id === 'doc-title') {
        docFocus.tabIndex = -1;
        docFocus.dataset.optFocus = '';
      }
      docFocus.focus({preventScroll:true});
    });
  });
  byId('close-doc').addEventListener('click', () => dialog.close());
  dialog.addEventListener('close', () => {
    if (docTrigger?.closest('[hidden]')) header.focus({preventScroll:true});
    else docTrigger?.focus({preventScroll:true});
    docTrigger = null;
  });

  const header = byId('top');
  function updateBannerSpace() {
    root.style.setProperty('--nav-height', header.offsetHeight + 'px');
    root.style.setProperty('--page-top', header.offsetHeight + 'px');
    root.style.setProperty('--notice', banner.hidden ? '0px' : banner.offsetHeight + 'px');
  }

  choiceButtons.forEach(button => {
    button.addEventListener('click', async () => {
      const action=button.dataset.cookie;
      if (!await rememberChoice(action==='save' ? (extra.checked?'save_on':'save_off') : action)) return;
      const focusWasInBanner = banner.contains(document.activeElement);
      banner.hidden = true;
      if (dialog.open) dialog.close();
      if (focusWasInBanner) header.focus({preventScroll:true});
      updateBannerSpace();
    });
  });

  if ('ResizeObserver' in window) {
    const headerObserver = new ResizeObserver(updateBannerSpace);
    [banner, header].forEach(item => headerObserver.observe(item));
  }
  window.addEventListener('resize', updateBannerSpace);
  banner.hidden = ['essential','analytics'].includes(cookieChoice);
  updateBannerSpace();

  const mapPreview = byId('map-preview');
  const officeMapFrame = byId('office-map-frame');
  const mapLoadButton = byId('load-office-map');
  const officeLink = document.querySelector('.map-actions a');
  const mapSource = 'https://yandex.ru/map-widget/v1/' + new URL(officeLink.href).search;
  const expandedMap = byId('expanded-office-map');
  const expandedMapFrame = byId('expanded-map-frame');
  let mapTrigger = null;
  function openExpandedMap(trigger) {
    mapTrigger = trigger;
    expandedMapFrame.src = mapSource;
    expandedMap.showModal();
  }
  byId('expand-office-map').addEventListener('click', event => openExpandedMap(event.currentTarget));
  byId('close-office-map').addEventListener('click', () => expandedMap.close());
  expandedMap.addEventListener('close', () => {
    expandedMapFrame.removeAttribute('src');
    mapTrigger?.focus({preventScroll:true});
    mapTrigger = null;
  });
  mapLoadButton.addEventListener('click', () => {
    if (mapPreview.clientHeight < 185) {
      openExpandedMap(mapLoadButton);
      return;
    }
    if (officeMapFrame.hasAttribute('src')) return;
    mapLoadButton.textContent = 'Открываем карту…';
    officeMapFrame.addEventListener('load', () => {
      officeMapFrame.hidden = false;
      mapPreview.hidden = true;
      officeMapFrame.focus({preventScroll:true});
    }, {once:true});
    officeMapFrame.src = mapSource;
  });

  const menu = byId('main-nav');
  function closeNavigation() {
    if (menu.classList.contains('brx-open')) menu.querySelector('.op-close')?.click();
  }
  menu.addEventListener('click', event => {
    if (event.target.closest('a[href^="#"]')) requestAnimationFrame(closeNavigation);
  });




  // Older mobile browsers lack view timelines. Measure the sheets in normal flow
  // on resize, then use the same deceleration without trapping scroll events.
  if (!CSS.supports('animation-timeline: view()') || !CSS.supports('animation-range: exit 0% exit 100%')) {
    const sheets = [...document.querySelectorAll('.edition > section, #stoimost, #faq')];
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    let bounds = [];
    let scheduled = false;
    function paintSheets() {
      scheduled = false;
      if (reduced.matches) return;
      const y = scrollY;
      for (const {sheet, start, span} of bounds) {
        const t = Math.min(1, Math.max(0, (y - start) / span));
        const shift = span * (t < .32 ? t * t / .64 : t - .16);
        const value = shift ? 'translate3d(0,' + shift.toFixed(2) + 'px,0)' : '';
        if (sheet.style.transform !== value) sheet.style.transform = value;
      }
    }
    function measureSheets() {
      const available = innerHeight - banner.offsetHeight;
      bounds = sheets.map(sheet => {
        const span = Math.max(1, Math.min(available, sheet.offsetHeight));
        const top = layoutTop(sheet);
        return {sheet, start:sheet === faq && !compactContact.matches ? Infinity : top + sheet.offsetHeight - span, span};
      });
      if (reduced.matches) sheets.forEach(sheet => sheet.style.removeProperty('transform'));
      paintSheets();
    }
    const observer = new ResizeObserver(measureSheets);
    [...sheets, header, banner].forEach(node => observer.observe(node));
    reduced.addEventListener('change', measureSheets);
    window.addEventListener('resize', measureSheets);
    window.addEventListener('scroll', () => {
      if (scheduled || reduced.matches) return;
      scheduled = true;
      requestAnimationFrame(paintSheets);
    }, {passive:true});
    measureSheets();
  }

  // Respond immediately to a deliberate wheel or touch reversal.
  let lastScroll = Math.max(0, scrollY);
  let direction = 0;
  let distance = 0;
  window.addEventListener('scroll', () => {
    const y = Math.max(0, scrollY);
    const delta = y - lastScroll;
    lastScroll = y;
    if (y < header.offsetHeight || menu.classList.contains('brx-open')) {
      header.removeAttribute('data-withdrawn');
      distance = 0;
      return;
    }
    const nextDirection = Math.sign(delta);
    if (!nextDirection) return;
    if (nextDirection !== direction) {
      direction = nextDirection;
      distance = 0;
    }
    distance += Math.abs(delta);
    if (distance >= (direction > 0 ? 12 : 4)) header.toggleAttribute('data-withdrawn', direction > 0);
  }, { passive: true });


  const cases = byId('case-list');
  const slides = Array.from(cases.querySelectorAll('.case'));
  const controls = document.querySelector('.case-controls');
  const counter = controls.querySelector('.case-position');
  // Keep the Bricks caption, including any owner-supplied prefix, punctuation or suffix.
  const positionText = counter.textContent.trim();
  const positionParts = /^(.*?)([0-9]+)([^0-9]+)([0-9]+)(.*)$/s.exec(positionText);
  const caseButtons = controls.querySelectorAll('[data-step]');
  let active = 0;
  const casePhotos = document.querySelectorAll('.case-illustration img');

  function selectCase(index) {
    active = (index + slides.length) % slides.length;
    casePhotos.forEach((photo, i) => photo.toggleAttribute('data-current', i === active));
    slides.forEach((slide, position) => {
      const current = position === active;
      slide.toggleAttribute('data-onstage', current);
      slide.toggleAttribute('data-caption', current);
      slide.inert = !current;
      slide.setAttribute('aria-hidden', String(!current));
    });
    counter.textContent = positionParts
      ? positionParts[1] + (active + 1) + positionParts[3] + slides.length + positionParts[5]
      : (positionText + ' ' + (active + 1) + ' / ' + slides.length).trim();
    controls.style.setProperty('--progress', (active + 1) / slides.length);

  }

  cases.classList.add('interactive');
  controls.hidden = false;
  selectCase(0);
  function attachSlider() {
    const slider = Object.values(window.bricksData?.splideInstances || {})
      .find(instance => instance.root === cases || instance.root?.id === cases.id);
    if (!slider) return false;
    slider.on('move', selectCase);
    caseButtons.forEach(button => button.addEventListener('click',
      () => slider.go(Number(button.dataset.step) > 0 ? '+1' : '-1')));
    return true;
  }
  if (!attachSlider()) {
    let attempts = 0;
    const wait = setInterval(() => {
      if (attachSlider() || ++attempts >= 50) clearInterval(wait);
    }, 100);
  }

  const cover = byId('offer');
  const backTopObserver = new IntersectionObserver(([entry]) => {
    if (document.activeElement !== backTop) backTop.toggleAttribute('data-visible', entry.boundingClientRect.bottom <= 0);
  });
  backTopObserver.observe(cover);
  backTop.addEventListener('blur', () => {
    backTop.toggleAttribute('data-visible', cover.getBoundingClientRect().bottom <= 0);
  });

  const reading = byId('case-reading');
  const readingBody = byId('case-reading-body');
  const readingContent = reading.querySelector('.case-modal-content');
  const caseHeading = byId('case-reading-title');
  const headingPattern = caseHeading.textContent.trim();
  let caseTrigger = null;
  byId('case-list').addEventListener('click', event => {
    const trigger = event.target.closest('[data-case-open]');
    if (!trigger) return;

    const card = trigger.closest('.case');
    const caseTitle = card.querySelector('h3').textContent;
    caseHeading.textContent = headingPattern && headingPattern !== 'Подробности оценки'
      ? (headingPattern.includes('%title%') ? headingPattern.replace('%title%', () => caseTitle) : headingPattern + ' — ' + caseTitle)
      : caseTitle;
    const outline = card.querySelector('template').content.cloneNode(true);
    const result = document.createElement('div');
    const term = document.createElement('dt');
    term.textContent = 'Результат';
    const description = document.createElement('dd');
    description.textContent = card.querySelector('.case-lead').textContent;
    result.append(term, description);
    outline.querySelector('dl').append(result);
    readingBody.replaceChildren(outline);

    caseTrigger = trigger;
    reading.showModal();
    readingContent.scrollTop = 0;
  });
  reading.querySelector('button').addEventListener('click', () => reading.close());
  reading.addEventListener('click', event => {
    if (event.target !== reading) return;
    const {left, right, top, bottom} = reading.getBoundingClientRect();
    if (event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom) reading.close();
  });
  reading.addEventListener('close', () => {
    caseTrigger?.focus({preventScroll:true});
    caseTrigger = null;
  });
  showContext();
})();

(() => {
  const openDocument = () => {
    const key = location.hash.slice(1);
    if (['privacy','consent','cookies'].includes(key)) {
      document.querySelector('[data-doc="' + key + '"]')?.click();
    }
  };
  addEventListener('hashchange', openDocument);
  openDocument();
  document.querySelector('#docs')?.addEventListener('close', () => {
    if (['#privacy', '#consent', '#cookies'].includes(location.hash)) {
      history.replaceState(null, '', location.pathname + location.search);
    }
  });
})();
