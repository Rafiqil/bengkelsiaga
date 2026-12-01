(function () {
  'use strict';

  // Cegah kirim ganda (tidak mengunci tombol jika pengguna membatalkan dialog konfirmasi)
  document.querySelectorAll('form.js-once').forEach((f) => {
    f.addEventListener('submit', (e) => {
      if (e.defaultPrevented) return;
      f.querySelectorAll('button[type="submit"]').forEach((b) => { b.disabled = true; });
    });
  });

  const modalEl = document.getElementById('qris-modal');
  if (!modalEl || typeof bootstrap === 'undefined') return;

  const modal = new bootstrap.Modal(modalEl);
  const qrEl = document.getElementById('qris-qr');
  let rendered = false;

  modalEl.addEventListener('shown.bs.modal', () => {
    if (rendered) return;
    rendered = true;

    const payload = qrEl.dataset.payload;

    if (typeof QRCode === 'undefined') {
      qrEl.style.lineHeight = '1.4';
      qrEl.style.color = '#111';
      qrEl.textContent = 'Kode QR tidak dapat ditampilkan (pustaka gagal dimuat). Kode: ' + payload;
      return;
    }

    new QRCode(qrEl, {
      text: payload,
      width: 200,
      height: 200,
      colorDark: '#000000',
      colorLight: '#ffffff',
      correctLevel: QRCode.CorrectLevel.M,
    });
  });

  const openBtn = document.getElementById('btn-open-qris');
  if (openBtn) openBtn.addEventListener('click', () => modal.show());

  if (modalEl.dataset.autoOpen === '1') modal.show();
})();