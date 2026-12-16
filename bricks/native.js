  const menu = byId('main-nav');
  function closeNavigation() {
    if (menu.classList.contains('brx-open')) menu.querySelector('.op-close')?.click();
  }
  menu.addEventListener('click', event => {
    if (event.target.closest('a[href^="#"]')) requestAnimationFrame(closeNavigation);
  });
