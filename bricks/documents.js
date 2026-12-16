(() => {
  const openDocument = () => {
    const key = location.hash.slice(1);
    if (key === 'privacy' || key === 'consent') {
      document.querySelector('[data-doc="' + key + '"]')?.click();
    }
  };
  addEventListener('hashchange', openDocument);
  openDocument();
  document.querySelector('#docs')?.addEventListener('close', () => {
    if (['#privacy', '#consent'].includes(location.hash)) {
      history.replaceState(null, '', location.pathname + location.search);
    }
  });
})();
