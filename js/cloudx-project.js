(() => {
  const buttons = document.querySelectorAll('.cloudx-switch button');
  const map = document.getElementById('cloudx-map');
  const demo = document.getElementById('cloudx-demo');
  const dialog = document.getElementById('cloudx-focus');
  const zoom = dialog.querySelector('button[type="button"]');

  for (const button of buttons) {
    button.addEventListener('click', () => {
      const showDemo = button.getAttribute('aria-controls') === demo.id;
      if (!showDemo) demo.pause();
      map.hidden = showDemo;
      demo.hidden = !showDemo;
      for (const option of buttons) {
        option.setAttribute('aria-pressed', String(option === button));
      }
    });
  }

  function setZoom(enabled) {
    dialog.classList.toggle('zoomed', enabled);
    zoom.textContent = enabled ? 'Fit to screen' : 'Zoom in';
    zoom.setAttribute('aria-pressed', String(enabled));
  }

  map.addEventListener('click', event => {
    if (!dialog.showModal || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    setZoom(false);
    dialog.showModal();
  });
  zoom.addEventListener('click', () => setZoom(!dialog.classList.contains('zoomed')));
  dialog.querySelector('img').addEventListener('click', () => zoom.click());
})();
