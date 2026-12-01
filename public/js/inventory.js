(function () {
  'use strict';

  // Cegah kirim ganda (tidak mengunci tombol jika pengiriman dibatalkan)
  document.querySelectorAll('form.js-once').forEach((f) => {
    f.addEventListener('submit', (e) => {
      if (e.defaultPrevented) return;
      f.querySelectorAll('button[type="submit"]').forEach((b) => { b.disabled = true; });
    });
  });

  const type = document.getElementById('adj-type');
  const qtyLabel = document.getElementById('adj-qty-label');
  const noteLabel = document.getElementById('adj-note-label');
  if (!type || !qtyLabel || !noteLabel) return;

  function apply() {
    qtyLabel.textContent = type.value === 'koreksi' ? 'Stok baru (hasil hitung fisik)' : 'Jumlah';
    noteLabel.textContent = type.value === 'masuk' ? 'Catatan (opsional)' : 'Alasan (wajib)';
  }

  type.addEventListener('change', apply);
  apply();
})();