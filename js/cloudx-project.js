(() => {
  const map = document.getElementById('cloudx-map');
  const dialog = document.getElementById('cloudx-focus');
  const zoom = dialog.querySelector('button[type="button"]');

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
