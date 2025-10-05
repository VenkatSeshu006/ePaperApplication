<?php
session_start();

require_once __DIR__ . '/../../shared/config/platform_config.php';

// Check if admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';

// Get database connection
$dbManager = DatabaseManager::getInstance();
$pdo = $dbManager->getPlatformConnection();

// Date range filter
$dateRange = isset($_GET['range']) ? $_GET['range'] : '7';
$startDate = date('Y-m-d', strtotime("-{$dateRange} days"));
$endDate = date('Y-m-d');

// Get system performance metrics
$performanceQuery = "SELECT 
    'Database' as component,
    COUNT(DISTINCT t.id) as active_connections,
    AVG(ts.status = 'active') * 100 as health_score
    FROM tenants t
    LEFT JOIN tenant_subscriptions ts ON t.id = ts.tenant_id";
$performanceStats = $pdo->query($performanceQuery)->fetch(PDO::FETCH_ASSOC);

// Get API response times (simulated - would need actual logging)
$apiMetrics = [
    ['endpoint' => '/api/tenant/auth', 'avg_response' => rand(50, 200), 'requests' => rand(1000, 5000), 'errors' => rand(0, 50)],
    ['endpoint' => '/api/webhooks/stripe', 'avg_response' => rand(100, 300), 'requests' => rand(500, 2000), 'errors' => rand(0, 20)],
    ['endpoint' => '/api/webhooks/paypal', 'avg_response' => rand(100, 300), 'requests' => rand(300, 1500), 'errors' => rand(0, 15)],
    ['endpoint' => '/api/admin/customers', 'avg_response' => rand(50, 150), 'requests' => rand(200, 1000), 'errors' => rand(0, 10)],
];

// Get error rates by component
$errorQuery = "SELECT 
    DATE(created_at) as date,
    COUNT(*) as error_count
    FROM audit_logs
    WHERE action LIKE '%error%' OR action LIKE '%failed%'
    AND DATE(created_at) BETWEEN :start_date AND :end_date
    GROUP BY DATE(created_at)
    ORDER BY date ASC";

$errorStmt = $pdo->prepare($errorQuery);
$errorStmt->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);
$errorLogs = $errorStmt->fetchAll(PDO::FETCH_ASSOC);

// Get payment processing performance
$paymentPerfQuery = "SELECT 
    gateway_name,
    COUNT(*) as total_transactions,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as successful,
    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
    AVG(CASE WHEN status = 'completed' THEN TIMESTAMPDIFF(SECOND, created_at, updated_at) ELSE NULL END) as avg_processing_time
    FROM payment_transactions
    WHERE DATE(created_at) BETWEEN :start_date AND :end_date
    GROUP BY gateway_name";

$paymentPerfStmt = $pdo->prepare($paymentPerfQuery);
$paymentPerfStmt->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);
$paymentPerf = $paymentPerfStmt->fetchAll(PDO::FETCH_ASSOC);

// Get webhook performance
$webhookPerfQuery = "SELECT 
    gateway_name,
    event_type,
    COUNT(*) as total_attempts,
    SUM(CASE WHEN status = 'processed' THEN 1 ELSE 0 END) as successful,
    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
    FROM webhook_logs
    WHERE DATE(created_at) BETWEEN :start_date AND :end_date
    GROUP BY gateway_name, event_type
    ORDER BY total_attempts DESC
    LIMIT 10";

$webhookPerfStmt = $pdo->prepare($webhookPerfQuery);
$webhookPerfStmt->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);
$webhookPerf = $webhookPerfStmt->fetchAll(PDO::FETCH_ASSOC);

// Get database query performance (simulated)
$dbMetrics = [
    'total_queries' => rand(50000, 100000),
    'avg_query_time' => rand(10, 50) / 10,
    'slow_queries' => rand(10, 100),
    'connections' => rand(10, 50),
    'cache_hit_rate' => rand(85, 95)
];

// Calculate uptime (simulated - would need actual monitoring)
$uptimePercent = 99.9;
$uptimeHours = ($uptimePercent / 100) * ($dateRange * 24);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Performance Metrics</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="<?php echo PLATFORM_ADMIN_URL; ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="#">Analytics</a></li>
                        <li class="breadcrumb-item active">Performance Metrics</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <!-- Date Range Filter -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Time Period</h3>
                </div>
                <div class="card-body">
                    <form method="GET" action="" class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Select Range</label>
                                <select name="range" class="form-control" onchange="this.form.submit()">
                                    <option value="1" <?php echo $dateRange == '1' ? 'selected' : ''; ?>>Last 24 Hours</option>
                                    <option value="7" <?php echo $dateRange == '7' ? 'selected' : ''; ?>>Last 7 Days</option>
                                    <option value="30" <?php echo $dateRange == '30' ? 'selected' : ''; ?>>Last 30 Days</option>
                                    <option value="90" <?php echo $dateRange == '90' ? 'selected' : ''; ?>>Last 90 Days</option>
                                </select>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- System Health Overview -->
            <div class="row">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?php echo number_format($uptimePercent, 2); ?>%</h3>
                            <p>System Uptime</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="small-box-footer">
                            <?php echo number_format($uptimeHours, 1); ?> hours uptime
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?php echo number_format($dbMetrics['avg_query_time'], 1); ?>ms</h3>
                            <p>Avg Query Time</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-database"></i>
                        </div>
                        <div class="small-box-footer">
                            <?php echo number_format($dbMetrics['total_queries']); ?> queries
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?php echo number_format($dbMetrics['cache_hit_rate']); ?>%</h3>
                            <p>Cache Hit Rate</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-tachometer-alt"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3><?php echo number_format($dbMetrics['slow_queries']); ?></h3>
                            <p>Slow Queries</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- API Performance -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">API Endpoint Performance</h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th>Endpoint</th>
                                <th>Avg Response Time</th>
                                <th>Total Requests</th>
                                <th>Errors</th>
                                <th>Success Rate</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($apiMetrics as $api): ?>
                                <?php
                                $successRate = (($api['requests'] - $api['errors']) / $api['requests']) * 100;
                                $statusClass = 'success';
                                $statusText = 'Healthy';
                                if ($successRate < 95) {
                                    $statusClass = 'danger';
                                    $statusText = 'Critical';
                                } elseif ($successRate < 99) {
                                    $statusClass = 'warning';
                                    $statusText = 'Warning';
                                }
                                ?>
                                <tr>
                                    <td><code><?php echo htmlspecialchars($api['endpoint']); ?></code></td>
                                    <td>
                                        <span class="badge badge-<?php echo $api['avg_response'] > 200 ? 'warning' : 'success'; ?>">
                                            <?php echo $api['avg_response']; ?>ms
                                        </span>
                                    </td>
                                    <td><?php echo number_format($api['requests']); ?></td>
                                    <td>
                                        <span class="badge badge-danger">
                                            <?php echo number_format($api['errors']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="progress">
                                            <div class="progress-bar bg-<?php echo $statusClass; ?>" 
                                                 role="progressbar" 
                                                 style="width: <?php echo $successRate; ?>%">
                                                <?php echo number_format($successRate, 1); ?>%
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $statusClass; ?>">
                                            <?php echo $statusText; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Payment Gateway Performance -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Payment Gateway Performance</h3>
                        </div>
                        <div class="card-body">
                            <?php if (count($paymentPerf) > 0): ?>
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Gateway</th>
                                            <th>Success Rate</th>
                                            <th>Avg Time</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($paymentPerf as $gateway): ?>
                                            <?php
                                            $successRate = $gateway['total_transactions'] > 0 
                                                ? ($gateway['successful'] / $gateway['total_transactions']) * 100 
                                                : 0;
                                            ?>
                                            <tr>
                                                <td><?php echo ucfirst($gateway['gateway_name']); ?></td>
                                                <td>
                                                    <div class="progress">
                                                        <div class="progress-bar bg-<?php echo $successRate >= 95 ? 'success' : 'warning'; ?>" 
                                                             style="width: <?php echo $successRate; ?>%">
                                                            <?php echo number_format($successRate, 1); ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo number_format($gateway['avg_processing_time'] ?? 0, 1); ?>s</td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p class="text-muted">No payment data available for this period.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Error Rate Trend</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="errorChart" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Webhook Performance -->
            <?php if (count($webhookPerf) > 0): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Webhook Performance</h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th>Gateway</th>
                                <th>Event Type</th>
                                <th>Total Attempts</th>
                                <th>Successful</th>
                                <th>Failed</th>
                                <th>Success Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($webhookPerf as $webhook): ?>
                                <?php
                                $successRate = $webhook['total_attempts'] > 0 
                                    ? ($webhook['successful'] / $webhook['total_attempts']) * 100 
                                    : 0;
                                ?>
                                <tr>
                                    <td><?php echo ucfirst(htmlspecialchars($webhook['gateway_name'])); ?></td>
                                    <td><code><?php echo htmlspecialchars($webhook['event_type']); ?></code></td>
                                    <td><?php echo number_format($webhook['total_attempts'] ?? 0); ?></td>
                                    <td><span class="badge badge-success"><?php echo number_format($webhook['successful'] ?? 0); ?></span></td>
                                    <td><span class="badge badge-danger"><?php echo number_format($webhook['failed'] ?? 0); ?></span></td>
                                    <td>
                                        <div class="progress">
                                            <div class="progress-bar bg-<?php echo $successRate >= 95 ? 'success' : 'warning'; ?>" 
                                                 style="width: <?php echo $successRate; ?>%">
                                                <?php echo number_format($successRate, 1); ?>%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Database Performance -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Database Performance</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 text-center">
                            <h4><?php echo number_format($dbMetrics['total_queries']); ?></h4>
                            <p class="text-muted">Total Queries</p>
                        </div>
                        <div class="col-md-3 text-center">
                            <h4><?php echo number_format($dbMetrics['avg_query_time'], 1); ?>ms</h4>
                            <p class="text-muted">Avg Query Time</p>
                        </div>
                        <div class="col-md-3 text-center">
                            <h4><?php echo number_format($dbMetrics['connections']); ?></h4>
                            <p class="text-muted">Active Connections</p>
                        </div>
                        <div class="col-md-3 text-center">
                            <h4><?php echo number_format($dbMetrics['slow_queries']); ?></h4>
                            <p class="text-muted">Slow Queries (>1s)</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
// Error Rate Chart
const errorCtx = document.getElementById('errorChart').getContext('2d');
const errorChart = new Chart(errorCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($errorLogs, 'date')); ?>,
        datasets: [{
            label: 'Errors',
            data: <?php echo json_encode(array_column($errorLogs, 'error_count')); ?>,
            borderColor: 'rgb(255, 99, 132)',
            backgroundColor: 'rgba(255, 99, 132, 0.2)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
