(function () {
  'use strict';

  const d = window.REPORT;
  if (!d || typeof Chart === 'undefined') return;

  const accent = '#F59E0B';
  const accent2 = '#FBBF24';
  const info = '#38BDF8';
  const muted = '#94A3B8';
  const grid = 'rgba(148, 163, 184, .15)';

  Chart.defaults.color = muted;
  Chart.defaults.borderColor = grid;
  Chart.defaults.font.family = "Inter, system-ui, sans-serif";

  const nf = new Intl.NumberFormat('id-ID');
  const rp = (v) => 'Rp ' + nf.format(Math.round(v));
  const compact = (v) => (v >= 1000000 ? (v / 1000000).toString().replace('.', ',') + ' jt'
    : v >= 1000 ? (v / 1000).toString().replace('.', ',') + ' rb' : v);

  const monthly = document.getElementById('chart-monthly');
  if (monthly) {
    new Chart(monthly, {
      type: 'bar',
      data: {
        labels: d.months.labels,
        datasets: [{
          label: 'Pendapatan',
          data: d.months.revenue,
          backgroundColor: d.months.revenue.map((_, i) => (i === d.months.selected ? accent2 : 'rgba(245, 158, 11, .45)')),
          borderRadius: 6,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: { callbacks: { label: (c) => rp(c.parsed.y) } },
        },
        scales: {
          y: { beginAtZero: true, ticks: { callback: (v) => compact(v) } },
          x: { grid: { display: false } },
        },
      },
    });
  }

  const daily = document.getElementById('chart-daily');
  if (daily) {
    new Chart(daily, {
      data: {
        labels: d.days.labels,
        datasets: [
          { type: 'bar', label: 'Transaksi', data: d.days.count, backgroundColor: 'rgba(245, 158, 11, .6)', borderRadius: 4, yAxisID: 'y' },
          { type: 'line', label: 'Pendapatan', data: d.days.revenue, borderColor: info, backgroundColor: info, tension: .25, pointRadius: 2, yAxisID: 'y1' },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          tooltip: {
            callbacks: {
              label: (c) => (c.dataset.yAxisID === 'y1' ? 'Pendapatan: ' + rp(c.parsed.y) : 'Transaksi: ' + c.parsed.y),
            },
          },
        },
        scales: {
          y: { beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Transaksi' } },
          y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { callback: (v) => compact(v) } },
          x: { grid: { display: false }, title: { display: true, text: 'Tanggal' } },
        },
      },
    });
  }

  const category = document.getElementById('chart-category');
  if (category && d.categories.labels.length) {
    const palette = [accent, info, '#22C55E', '#A78BFA', '#F87171', accent2, '#94A3B8', '#2DD4BF'];
    new Chart(category, {
      type: 'doughnut',
      data: {
        labels: d.categories.labels,
        datasets: [{
          data: d.categories.count,
          backgroundColor: d.categories.labels.map((_, i) => palette[i % palette.length]),
          borderWidth: 0,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom', labels: { boxWidth: 12 } },
          tooltip: { callbacks: { label: (c) => c.label + ': ' + c.parsed + ' order' } },
        },
      },
    });
  }
})();