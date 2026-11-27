document.querySelectorAll('[data-gallery]').forEach(gallery => {
  const links = [...gallery.querySelectorAll('[data-photo]')];
  if (!links.length) return;
  const main = gallery.querySelector('.gallery-main');
  const dialog = gallery.querySelector('dialog');
  let current = 0;
  const select = index => {
    current = (index + links.length) % links.length;
    const source = links[current].href;
    const thumbnail = links[current].dataset.thumb || source;
    const label = `Foto ${current + 1} de ${links.length}`;
    main.href = source;
    main.querySelector('img').src = thumbnail;
    main.querySelector('img').alt = label;
    dialog.querySelector('img').src = source;
    dialog.querySelector('img').alt = label;
    gallery.querySelector('.gallery-counter').textContent = label;
    dialog.querySelector('[data-count]').textContent = label;
    links.forEach((link, i) => link.setAttribute('aria-current', String(i === current)));
  };
  links.forEach((link, i) => link.addEventListener('click', event => { event.preventDefault(); select(i); }));
  main.addEventListener('click', event => {
    if (typeof dialog.showModal !== 'function') return;
    event.preventDefault(); select(current); dialog.showModal();
  });
  dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
  dialog.querySelector('[data-prev]').addEventListener('click', () => select(current - 1));
  dialog.querySelector('[data-next]').addEventListener('click', () => select(current + 1));
  dialog.addEventListener('keydown', event => {
    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
      event.preventDefault(); select(current + (event.key === 'ArrowLeft' ? -1 : 1));
    }
  });
  if (links.length === 1) dialog.querySelectorAll('[data-prev], [data-next]').forEach(button => button.disabled = true);
  select(0);
});
