(() => {
  const counter = Number(window.optimalConfig?.counter);
  if (!Number.isSafeInteger(counter) || counter < 1 || window['disableYaCounter'+counter] === true) return;
  if (window.ym || document.querySelector('script[src*="mc.yandex."]')) return;
  const ym = window.ym = function () { (ym.a = ym.a || []).push(arguments); };
  ym.l = Date.now();
  const tag = document.createElement('script');
  tag.src = 'https://mc.yandex.ru/metrika/tag.js';
  tag.referrerPolicy = 'no-referrer';
  tag.async = true;
  document.head.append(tag);
  ym(counter,'init',{defer:true,webvisor:false,clickmap:false,trackLinks:false,trackHash:false,accurateTrackBounce:false,sendTitle:false});
  ym(counter,'hit',location.origin+location.pathname,{referer:''});
  document.addEventListener('bricks/form/success',({detail}) => {
    if (detail?.elementId === 'opaaio') ym(counter,'reachGoal','lead_sent');
  });
})();
