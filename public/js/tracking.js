(function () {
  'use strict';

  const el = document.getElementById('track-map');
  if (!el || typeof L === 'undefined') return;

  const custLat = parseFloat(el.dataset.lat);
  const custLng = parseFloat(el.dataset.lng);
  const initialStatus = el.dataset.status;
  const statusUrl = el.dataset.statusUrl;
  const interval = parseInt(el.dataset.interval, 10) || 8000;
  const shouldPoll = el.dataset.poll === '1';

  const infoEl = document.getElementById('mech-location-info');
  const gmapsBtn = document.getElementById('gmaps-btn');

  const map = L.map(el).setView([custLat, custLng], 15);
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

  L.marker([custLat, custLng], { icon: customerIcon }).addTo(map).bindPopup('Lokasi Anda');

  let mechMarker = null;
  let fitted = false;

  function minutesAgo(iso) {
    if (!iso) return null;
    const m = Math.round((Date.now() - new Date(iso).getTime()) / 60000);
    return m <= 0 ? 'baru saja' : m + ' menit lalu';
  }

  function render(d) {
    const m = d.mechanic;

    if (!m) { infoEl.textContent = 'Lokasi mekanik belum tersedia.'; return; }

    if (m.lat === null || m.lng === null) {
      infoEl.textContent = 'Lokasi ' + m.name + ' belum dibagikan.';
      return;
    }

    const pos = [m.lat, m.lng];
    if (!mechMarker) {
      mechMarker = L.marker(pos, { icon: mechanicIcon }).addTo(map);
    } else {
      mechMarker.setLatLng(pos);
    }
    const popup = document.createElement('div');
    popup.textContent = m.name; // textContent mencegah XSS
    mechMarker.bindPopup(popup);

    if (!fitted) {
      map.fitBounds([[custLat, custLng], pos], { padding: [40, 40], maxZoom: 16 });
      fitted = true;
    }

    const dist = m.distance_km !== null ? m.distance_km.toString().replace('.', ',') + ' km dari lokasi Anda' : '';
    const ago = minutesAgo(m.located_at);
    infoEl.textContent = m.name + (dist ? ' · ' + dist : '') + (ago ? ' · diperbarui ' + ago : '') +
      (m.stale ? ' (data lokasi mungkin sudah usang)' : '');

    gmapsBtn.href = 'https://www.google.com/maps/dir/?api=1&origin=' + m.lat + ',' + m.lng +
      '&destination=' + custLat + ',' + custLng;
  }

  async function poll() {
    try {
      const r = await fetch(statusUrl, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
      });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json();

      if (d.status !== initialStatus) { window.location.reload(); return; }
      render(d);
      if (d.is_final) return;
    } catch (e) {
      infoEl.textContent = 'Gagal memperbarui data. Mencoba lagi…';
    }
    setTimeout(poll, interval);
  }

  setTimeout(() => map.invalidateSize(), 250);
  if (shouldPoll) poll();
})();