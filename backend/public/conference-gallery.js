const galleryDialog = document.querySelector('#conference-photo');

if (galleryDialog?.showModal) {
  const image = galleryDialog.querySelector('img');
  const caption = galleryDialog.querySelector('figcaption');

  document.querySelectorAll('[data-gallery-photo]').forEach((link) => {
    link.addEventListener('click', (event) => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

      event.preventDefault();
      image.src = link.href;
      caption.textContent = link.dataset.caption;
      galleryDialog.showModal();
    });
  });
}
