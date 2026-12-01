(function () {
  'use strict';

  const mapEl = document.getElementById('pick-map');
  if (!mapEl || typeof L === 'undefined') return;

  const latInput = document.getElementById('latitude');
  const lngInput = document.getElementById('longitude');
  const addrInput = document.getElementById('address');
  const statusEl = document.getElementById('location-status');
  const searchInput = document.getElementById('map-search');
  const btnLocate = document.getElementById('btn-locate');
  const btnSearch = document.getElementById('btn-search');
  const form = document.getElementById('order-form');
  const btnSubmit = document.getElementById('btn-submit');

  const center = [parseFloat(mapEl.dataset.lat), parseFloat(mapEl.dataset.lng)];
  const map = L.map(mapEl).setView(center, 13);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map);

  const pinIcon = L.divIcon({
    className: 'pin pin-customer',
    html: '<i class="bi bi-geo-alt-fill"></i>',
    iconSize: [30, 30],
    iconAnchor: [15, 15],
  });

  let marker = null;
  let addressEdited = addrInput.value.trim() !== '';
  let reverseTimer = null;

  addrInput.addEventListener('input', () => { addressEdited = addrInput.value.trim() !== ''; });

  function setStatus(text, kind) {
    statusEl.textContent = text;
    statusEl.className = 'small mt-2 ' + (kind === 'error' ? 'text-danger' : kind === 'ok' ? 'text-success' : 'text-muted');
  }

  function setPoint(lat, lng, opts) {
    opts = opts || {};
    latInput.value = lat.toFixed(7);
    lngInput.value = lng.toFixed(7);

    if (!marker) {
      marker = L.marker([lat, lng], { icon: pinIcon, draggable: true }).addTo(map);
      marker.on('dragend', () => {
        const p = marker.getLatLng();
        setPoint(p.lat, p.lng, { source: 'geser pin' });
      });
    } else {
      marker.setLatLng([lat, lng]);
    }

    if (opts.zoom) map.setView([lat, lng], opts.zoom);
    setStatus('Lokasi dipilih (' + (opts.source || 'peta') + '): ' + lat.toFixed(5) + ', ' + lng.toFixed(5), 'ok');

    if (opts.reverse !== false) {
      clearTimeout(reverseTimer);
      reverseTimer = setTimeout(() => reverseGeocode(lat, lng), 600);
    }
  }

  async function reverseGeocode(lat, lng) {
    if (addressEdited) return; // jangan timpa alamat yang diketik pelanggan
    try {
      const r = await fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&accept-language=id&lat=' + lat + '&lon=' + lng);
      if (!r.ok) return;
      const d = await r.json();
      if (d && d.display_name && !addressEdited) addrInput.value = d.display_name;
    } catch (e) { /* alamat otomatis bersifat opsional */ }
  }

  map.on('click', (e) => setPoint(e.latlng.lat, e.latlng.lng, { source: 'klik peta' }));

  // Geolokasi browser
  btnLocate.addEventListener('click', () => {
    if (!('geolocation' in navigator)) {
      setStatus('Browser tidak mendukung geolokasi. Pilih lokasi dengan klik peta atau cari alamat.', 'error');
      return;
    }
    if (!window.isSecureContext) {
      setStatus('Geolokasi hanya berfungsi lewat HTTPS atau http://localhost. Pilih lokasi dengan klik peta.', 'error');
      return;
    }
    btnLocate.disabled = true;
    setStatus('Mendeteksi lokasi Anda…');

    navigator.geolocation.getCurrentPosition(
      (pos) => {
        btnLocate.disabled = false;
        setPoint(pos.coords.latitude, pos.coords.longitude, {
          zoom: 17,
          source: 'GPS, akurasi ±' + Math.round(pos.coords.accuracy) + ' m',
        });
      },
      (err) => {
        btnLocate.disabled = false;
        const msg = {
          1: 'Izin lokasi ditolak. Izinkan akses lokasi di browser, atau pilih lokasi lewat peta.',
          2: 'Lokasi tidak tersedia. Pilih lokasi lewat peta.',
          3: 'Waktu deteksi lokasi habis. Coba lagi atau pilih lewat peta.',
        };
        setStatus(msg[err.code] || 'Gagal mendeteksi lokasi.', 'error');
      },
      { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
    );
  });

  // Pencarian alamat (Nominatim, hanya saat tombol ditekan)
  async function search() {
    const q = searchInput.value.trim();
    if (q.length < 3) { setStatus('Ketik minimal 3 karakter untuk mencari.', 'error'); return; }
    btnSearch.disabled = true;
    setStatus('Mencari alamat…');
    try {
      const r = await fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=id&accept-language=id&q=' + encodeURIComponent(q));
      const d = await r.json();
      if (!d.length) { setStatus('Alamat tidak ditemukan. Coba kata kunci lain atau klik peta.', 'error'); return; }
      setPoint(parseFloat(d[0].lat), parseFloat(d[0].lon), { zoom: 17, source: 'pencarian', reverse: false });
      if (!addressEdited) addrInput.value = d[0].display_name;
    } catch (e) {
      setStatus('Pencarian gagal. Periksa koneksi internet Anda.', 'error');
    } finally {
      btnSearch.disabled = false;
    }
  }
  btnSearch.addEventListener('click', search);
  searchInput.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); search(); } });

  // Pulihkan pin setelah validasi server gagal
  const oldLat = parseFloat(latInput.value);
  const oldLng = parseFloat(lngInput.value);
  if (!isNaN(oldLat) && !isNaN(oldLng)) {
    setPoint(oldLat, oldLng, { zoom: 16, source: 'pilihan sebelumnya', reverse: false });
  }

  // Cegah kirim ganda & pastikan lokasi dipilih
  form.addEventListener('submit', (e) => {
    if (!latInput.value || !lngInput.value) {
      e.preventDefault();
      setStatus('Pilih lokasi Anda terlebih dahulu (tombol "Lokasi Saya" atau klik peta).', 'error');
      mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
    if (form.dataset.submitting === '1') { e.preventDefault(); return; }
    form.dataset.submitting = '1';
    btnSubmit.disabled = true;
    btnSubmit.querySelector('.btn-label').classList.add('d-none');
    btnSubmit.querySelector('.btn-loading').classList.remove('d-none');
  });

  // Peta perlu dihitung ulang ukurannya setelah layout selesai
  setTimeout(() => map.invalidateSize(), 250);
})();