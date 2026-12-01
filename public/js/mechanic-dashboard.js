(function () {
  'use strict';

  // Cegah kirim ganda pada formulir aksi
  document.querySelectorAll('form.js-once').forEach((f) => {
        f.addEventListener('submit', (e) => {
      if (e.defaultPrevented) return; // pengguna membatalkan dialog konfirmasi
      f.querySelectorAll('button[type="submit"]').forEach((b) => { b.disabled = true; });
    });
  });

  // Pantau perubahan jumlah order masuk
  const el = document.getElementById('pool-watch');
  if (!el) return;

  const url = el.dataset.url;
  const initial = parseInt(el.dataset.count, 10);
  const banner = document.getElementById('pool-banner');

  async function check() {
    try {
      const r = await fetch(url, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
      });
      if (r.ok) {
        const d = await r.json();
        if (d.count !== initial) { banner.classList.remove('d-none'); return; }
      }
    } catch (e) { /* coba lagi */ }
    setTimeout(check, 15000);
  }

  setTimeout(check, 15000);
})();