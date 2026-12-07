/* File: public/assets/js/shell.js
   Hanya tampilan: garis progres saat pindah halaman. Tidak memanggil API apa pun. */
(() => {
  const bar = document.querySelector('[data-nav-progress]');
  if (!bar) return;

  document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('a[href]');
    if (!link || link.target === '_blank' || link.hasAttribute('download')) return;

    const url = new URL(link.href, window.location.href);
    if (url.origin !== window.location.origin) return;
    if (url.pathname === window.location.pathname && url.search === window.location.search) return;

    bar.classList.add('is-running');
  });

  // Tombol Back/Forward (bfcache) tidak boleh menyisakan garis di layar
  window.addEventListener('pageshow', () => bar.classList.remove('is-running'));
})();
