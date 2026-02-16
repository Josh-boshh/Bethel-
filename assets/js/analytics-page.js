// Analytics page JS extracted from admin/analytics.php
function changeTimeframe(timeframe) {
    window.location.href = `analytics.php?timeframe=${timeframe}`;
}

function exportAnalytics() {
    showAlert('Analytics export functionality will be implemented soon.', 'info');
}

function printReport() {
    window.print();
}
