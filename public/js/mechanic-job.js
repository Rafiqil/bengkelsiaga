(function () {
  'use strict';

  const csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

  // Cegah kirim ganda
  document.querySelectorAll('form.js-once').forEach((f) => {
        f.addEventListener('submit', (e) => {
      if (e.defaultPrevented) return; // pengguna membatalkan dialog konfirmasi
      f.querySelectorAll('button[type="submit"]').forEach((b) => { b.disabled = true; });
    });
  });

  // Pratinjau total tagihan (server tetap menghitung ulang)
  const totalEl = document.getElementById('bill-total');
  if (totalEl) {
    const fmt = new Intl.NumberFormat('id-ID');
    const calc = () => {
      let sum = 0;
      document.querySelectorAll('.bill-qty').forEach((i) => {
        const qty = Math.max(0, parseInt(i.value, 10) || 0);
        sum += qty * (parseFloat(i.dataset.price) || 0);
      });
      document.querySelectorAll('.bill-extra').forEach((i) => {
        sum += Math.max(0, parseFloat(i.value) || 0);
      });
      totalEl.textContent = 'Rp ' + fmt.format(Math.round(sum));
    };
    document.querySelectorAll('.bill-qty, .bill-extra').forEach((i) => i.addEventListener('input', calc));
    calc();
  }

  const mapEl = document.getElementById('job-map');
  if (!mapEl || typeof L === 'undefined') return;

  const custLat = parseFloat(mapEl.dataset.lat);
  const custLng = parseFloat(mapEl.dataset.lng);
  const orderId = mapEl.dataset.orderId;
  const locationUrl = mapEl.dataset.locationUrl;
  const canShare = mapEl.dataset.share === '1';
  const storeKey = 'bs_share_' + orderId;

  const map = L.map(mapEl).setView([custLat, custLng], 15);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map);

  const customerIcon = L.divIcon({
    className: 'pin pin-customer', html: '<i class="bi bi-geo-alt-fill"></i>',
    iconSize: [30, 30], iconAnchor: [15, 15],
  });
  const mechanicIcon = L.divIcon({
    className: 'pin pin-mechanic', html: '<i class="bi bi-wrench-adjustable"></i>',
    iconSize: [30, 30], iconAnchor: [15, 15],
  });

  L.marker([custLat, custLng], { icon: customerIcon }).addTo(map).bindPopup('Lokasi pelanggan');
  setTimeout(() => map.invalidateSize(), 250);

  function storeGet() { try { return sessionStorage.getItem(storeKey); } catch (e) { return null; } }
  function storeSet(v) { try { v ? sessionStorage.setItem(storeKey, '1') : sessionStorage.removeItem(storeKey); } catch (e) { /* abaikan */ } }

  // Tombol "Berangkat" menandai bahwa berbagi lokasi dimulai otomatis setelah halaman dimuat ulang
  document.querySelectorAll('form[data-start-share]').forEach((f) => {
    f.addEventListener('submit', () => storeSet(true));
  });

  if (!canShare) { storeSet(false); return; }

  const btn = document.getElementById('btn-share');
  const statusEl = document.getElementById('share-status');
  let watchId = null;
  let lastSent = 0;
  let mechMarker = null;
  let fitted = false;

  function setStatus(text, kind) {
    statusEl.textContent = text;
    statusEl.className = 'small ' + (kind === 'error' ? 'text-danger' : kind === 'ok' ? 'text-success' : 'text-muted');
  }

  async function send(lat, lng, acc) {
    try {
      const r = await fetch(locationUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json', 'Accept': 'application/json',
          'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify({ latitude: lat, longitude: lng, accuracy: acc }),
      });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json();
      if (d.shared === false) {
        stop('Berbagi lokasi dihentikan karena pesanan tidak lagi dalam fase menuju lokasi.');
        return;
      }
      setStatus('Lokasi dibagikan ke pelanggan (akurasi ±' + Math.round(acc || 0) + ' m).', 'ok');
    } catch (e) {
      setStatus('Gagal mengirim lokasi. Mencoba lagi pada pembaruan berikutnya.', 'error');
    }
  }

  function onPosition(pos) {
    const lat = pos.coords.latitude;
    const lng = pos.coords.longitude;

    if (!mechMarker) mechMarker = L.marker([lat, lng], { icon: mechanicIcon }).addTo(map).bindPopup('Posisi Anda');
    else mechMarker.setLatLng([lat, lng]);

    if (!fitted) {
      map.fitBounds([[custLat, custLng], [lat, lng]], { padding: [40, 40], maxZoom: 16 });
      fitted = true;
    }

    const now = Date.now();
    if (now - lastSent < 10000) return; // kirim paling cepat tiap 10 detik
    lastSent = now;
    send(lat, lng, pos.coords.accuracy);
  }

  function onError(err) {
    const msg = {
      1: 'Izin lokasi ditolak. Izinkan akses lokasi di browser lalu tekan tombol lagi.',
      2: 'Lokasi tidak tersedia saat ini.',
      3: 'Waktu deteksi lokasi habis. Mencoba lagi…',
    };
    setStatus(msg[err.code] || 'Gagal mendeteksi lokasi.', 'error');
    if (err.code === 1) stop(msg[1]);
  }

  function start() {
    if (!('geolocation' in navigator)) { setStatus('Browser tidak mendukung geolokasi.', 'error'); return; }
    if (!window.isSecureContext) {
      setStatus('Geolokasi hanya berfungsi lewat HTTPS atau http://localhost.', 'error');
      return;
    }
    if (watchId !== null) return;
    storeSet(true);
    btn.innerHTML = '<i class="bi bi-stop-circle"></i> Hentikan Berbagi Lokasi';
    setStatus('Mendeteksi lokasi Anda…');
    watchId = navigator.geolocation.watchPosition(onPosition, onError, {
      enableHighAccuracy: true, maximumAge: 5000, timeout: 20000,
    });
  }

  function stop(message) {
    if (watchId !== null) navigator.geolocation.clearWatch(watchId);
    watchId = null;
    storeSet(false);
    btn.innerHTML = '<i class="bi bi-broadcast"></i> Bagikan Lokasi Saya';
    setStatus(message || 'Berbagi lokasi dihentikan.');
  }

  btn.addEventListener('click', () => { watchId === null ? start() : stop(); });

  if (storeGet() === '1') start();
})();