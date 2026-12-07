/* Dashboard charts share the same aggregate snapshot as the live overview. */
var dashboardAnalyticsInitial = <?= json_encode($attentionSnapshot['analytics'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var dashboardStatusLabels = ['Approved', 'Pending', 'Under Review', 'Evaluation', 'Incomplete', 'Rejected'];
var dashboardStatusColors = ['#338563', '#c99c39', '#5483b9', '#9470b6', '#d68748', '#c35367'];
var dashboardBarValues = {
  id: 'dashboardBarValues',
  afterDatasetsDraw: function (chart) {
    var context = chart.ctx;
    context.save(); context.font = "600 11px system-ui, sans-serif"; context.fillStyle = '#595460'; context.textBaseline = 'middle';
    chart.getDatasetMeta(0).data.forEach(function (bar, index) {
      context.fillText(chart.data.datasets[0].data[index], bar.x + 7, bar.y);
    });
    context.restore();
  }
};
function dashboardBarOptions() {
  return {
    indexAxis: 'y', responsive: true, maintainAspectRatio: false, animation: false,
    layout: { padding: { right: 26 } },
    interaction: { mode: 'nearest', intersect: true },
    plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (context) { return context.parsed.x + ' application' + (context.parsed.x === 1 ? '' : 's'); } } } },
    scales: {
      x: { beginAtZero: true, grace: '15%', border: { display: false }, ticks: { precision: 0, color: '#8c8792', font: { size: 10 }, maxTicksLimit: 5 }, grid: { color: '#f0edf2', drawTicks: false } },
      y: { border: { display: false }, ticks: { color: '#655e6b', font: { size: 11 }, padding: 8 }, grid: { display: false } }
    }
  };
}
var dashboardMonthlyChart = new Chart(document.getElementById('monthlyChart'), {
  type: 'line',
  data: { labels: monthlyLabels, datasets: [
    { label: 'Submitted', data: dashboardAnalyticsInitial.monthly.map(function (month) { return month.submitted; }), borderColor: '#687b95', backgroundColor: 'rgba(104,123,149,.08)', borderWidth: 2.5, tension: .28, fill: true, pointRadius: 3, pointHoverRadius: 5, pointBackgroundColor: '#fff', pointBorderWidth: 2 },
    { label: 'Approved', data: dashboardAnalyticsInitial.monthly.map(function (month) { return month.approved; }), borderColor: '#338563', backgroundColor: 'rgba(51,133,99,.04)', borderWidth: 2.5, tension: .28, fill: false, pointRadius: 3, pointHoverRadius: 5, pointBackgroundColor: '#fff', pointBorderWidth: 2 }
  ] },
  options: { responsive: true, maintainAspectRatio: false, animation: false, plugins: { legend: { display: false } }, scales: {
    x: { border: { display: false }, ticks: { color: '#8c8792', font: { size: 10 } }, grid: { display: false } },
    y: { beginAtZero: true, border: { display: false }, ticks: { precision: 0, color: '#8c8792', font: { size: 10 }, maxTicksLimit: 5 }, grid: { color: '#f0edf2', drawTicks: false } }
  } }
});
var dashboardStatusChart = new Chart(document.getElementById('dashboardStatusChart'), {
  type: 'bar',
  data: { labels: dashboardStatusLabels, datasets: [{ label: 'Applications', data: dashboardStatusLabels.map(function (label) { return dashboardAnalyticsInitial.statuses[label] || 0; }), backgroundColor: dashboardStatusColors, borderRadius: 5, borderSkipped: false, maxBarThickness: 12 }] },
  options: dashboardBarOptions(), plugins: [dashboardBarValues]
});
var dashboardTypeChart = new Chart(document.getElementById('dashboardTypeChart'), {
  type: 'bar',
  data: { labels: dashboardAnalyticsInitial.types.map(function (type) { return type.label; }), datasets: [{ label: 'Applications', data: dashboardAnalyticsInitial.types.map(function (type) { return type.count; }), backgroundColor: '#b74c61', borderRadius: 5, borderSkipped: false, maxBarThickness: 14 }] },
  options: dashboardBarOptions(), plugins: [dashboardBarValues]
});
window.refreshOcaDashboardAnalytics = function (data) {
  dashboardMonthlyChart.data.labels = data.monthly.map(function (month) { return month.month; });
  dashboardMonthlyChart.data.datasets[0].data = data.monthly.map(function (month) { return month.submitted; });
  dashboardMonthlyChart.data.datasets[1].data = data.monthly.map(function (month) { return month.approved; });
  dashboardStatusChart.data.datasets[0].data = dashboardStatusLabels.map(function (label) { return data.statuses[label] || 0; });
  dashboardTypeChart.data.labels = data.types.map(function (type) { return type.label; });
  dashboardTypeChart.data.datasets[0].data = data.types.map(function (type) { return type.count; });
  [dashboardMonthlyChart, dashboardStatusChart, dashboardTypeChart].forEach(function (chart) { chart.update('none'); });
  document.querySelector('[data-dashboard-total]').textContent = data.total;
  document.getElementById('dashboardStatusSummary').textContent = ((data.statuses.Approved || 0) + (data.statuses.Rejected || 0)) + ' of ' + data.total + ' applications resolved.';
  document.getElementById('dashboardStatusChart').setAttribute('aria-label', 'Application counts by status: ' + dashboardStatusLabels.map(function (label) { return label + ' ' + (data.statuses[label] || 0); }).join(', '));
  document.getElementById('dashboardTypeChart').setAttribute('aria-label', 'Applications by service: ' + data.types.map(function (type) { return type.label + ' ' + type.count; }).join(', '));
};
