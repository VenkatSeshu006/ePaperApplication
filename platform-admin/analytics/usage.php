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
$dateRange = isset($_GET['range']) ? $_GET['range'] : '30';
$startDate = date('Y-m-d', strtotime("-{$dateRange} days"));
$endDate = date('Y-m-d');

// Custom date range
if (isset($_GET['start_date']) && isset($_GET['end_date'])) {
    $startDate = $_GET['start_date'];
    $endDate = $_GET['end_date'];
}

// Tenant filter
$tenantFilter = isset($_GET['tenant_id']) ? (int)$_GET['tenant_id'] : 0;

// Get all tenants for filter dropdown
$tenantsQuery = "SELECT id, company_name, subdomain FROM tenants ORDER BY company_name";
$tenants = $pdo->query($tenantsQuery)->fetchAll(PDO::FETCH_ASSOC);

// Build where clause for tenant filter
$tenantWhere = $tenantFilter > 0 ? "AND tenant_id = :tenant_id" : "";
$params = [
    ':start_date' => $startDate,
    ':end_date' => $endDate
];
if ($tenantFilter > 0) {
    $params[':tenant_id'] = $tenantFilter;
}

// Get storage usage statistics
$storageQuery = "SELECT 
    t.id,
    t.company_name,
    t.subdomain,
    sp.storage_limit,
    sp.name as plan_name,
    COALESCE(SUM(CASE WHEN ua.metric_name = 'storage_used' THEN ua.metric_value ELSE 0 END), 0) as storage_used
    FROM tenants t
    LEFT JOIN tenant_subscriptions ts ON t.id = ts.tenant_id AND ts.status = 'active'
    LEFT JOIN subscription_plans sp ON ts.plan_id = sp.id
    LEFT JOIN usage_analytics ua ON t.id = ua.tenant_id 
        AND ua.recorded_date BETWEEN :start_date AND :end_date
    WHERE 1=1 $tenantWhere
    GROUP BY t.id, t.company_name, t.subdomain, sp.storage_limit, sp.name
    ORDER BY storage_used DESC
    LIMIT 50";

$storageStmt = $pdo->prepare($storageQuery);
$storageStmt->execute($params);
$storageUsage = $storageStmt->fetchAll(PDO::FETCH_ASSOC);

// Get usage metrics summary
$metricsQuery = "SELECT 
    metric_name,
    COUNT(DISTINCT tenant_id) as tenant_count,
    SUM(metric_value) as total_value,
    AVG(metric_value) as avg_value,
    MAX(metric_value) as max_value
    FROM usage_analytics
    WHERE recorded_date BETWEEN :start_date AND :end_date
    $tenantWhere
    GROUP BY metric_name
    ORDER BY total_value DESC";

$metricsStmt = $pdo->prepare($metricsQuery);
$metricsStmt->execute($params);
$metrics = $metricsStmt->fetchAll(PDO::FETCH_ASSOC);

// Get daily usage trends
$trendsQuery = "SELECT 
    recorded_date as date,
    metric_name,
    SUM(metric_value) as total_value
    FROM usage_analytics
    WHERE recorded_date BETWEEN :start_date AND :end_date
    $tenantWhere
    GROUP BY recorded_date, metric_name
    ORDER BY recorded_date ASC, metric_name";

$trendsStmt = $pdo->prepare($trendsQuery);
$trendsStmt->execute($params);
$trends = $trendsStmt->fetchAll(PDO::FETCH_ASSOC);

// Organize trends by metric
$trendsByMetric = [];
foreach ($trends as $trend) {
    $trendsByMetric[$trend['metric_name']][] = $trend;
}

// Get top storage users
$topStorageQuery = "SELECT 
    t.company_name,
    t.subdomain,
    SUM(ua.metric_value) as total_storage
    FROM usage_analytics ua
    JOIN tenants t ON ua.tenant_id = t.id
    WHERE ua.metric_name = 'storage_used'
    AND ua.recorded_date BETWEEN :start_date AND :end_date
    GROUP BY t.id, t.company_name, t.subdomain
    ORDER BY total_storage DESC
    LIMIT 10";

$topStorageStmt = $pdo->prepare($topStorageQuery);
$topStorageStmt->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);
$topStorage = $topStorageStmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Usage Reports</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="<?php echo PLATFORM_ADMIN_URL; ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="#">Analytics</a></li>
                        <li class="breadcrumb-item active">Usage Reports</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <!-- Filters -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Filter Options</h3>
                </div>
                <div class="card-body">
                    <form method="GET" action="" class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tenant</label>
                                <select name="tenant_id" class="form-control">
                                    <option value="0">All Tenants</option>
                                    <?php foreach ($tenants as $tenant): ?>
                                        <option value="<?php echo $tenant['id']; ?>" <?php echo $tenantFilter == $tenant['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($tenant['company_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Quick Range</label>
                                <select name="range" class="form-control">
                                    <option value="7" <?php echo $dateRange == '7' ? 'selected' : ''; ?>>Last 7 Days</option>
                                    <option value="30" <?php echo $dateRange == '30' ? 'selected' : ''; ?>>Last 30 Days</option>
                                    <option value="90" <?php echo $dateRange == '90' ? 'selected' : ''; ?>>Last 90 Days</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Start Date</label>
                                <input type="date" name="start_date" class="form-control" value="<?php echo $startDate; ?>">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>End Date</label>
                                <input type="date" name="end_date" class="form-control" value="<?php echo $endDate; ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-block">Apply Filter</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Usage Metrics Summary -->
            <div class="row">
                <?php foreach ($metrics as $metric): ?>
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3><?php echo number_format($metric['total_value']); ?></h3>
                                <p><?php echo ucwords(str_replace('_', ' ', $metric['metric_name'])); ?></p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <div class="small-box-footer">
                                Avg: <?php echo number_format($metric['avg_value'], 2); ?> | 
                                Max: <?php echo number_format($metric['max_value']); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Top Storage Users -->
            <?php if (count($topStorage) > 0): ?>
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Top 10 Storage Users</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="storageChart" height="300"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Top Storage Users Details</h3>
                        </div>
                        <div class="card-body table-responsive p-0" style="max-height: 400px;">
                            <table class="table table-hover text-nowrap">
                                <thead>
                                    <tr>
                                        <th>Tenant</th>
                                        <th>Subdomain</th>
                                        <th class="text-right">Storage Used</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topStorage as $tenant): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($tenant['company_name']); ?></td>
                                            <td><?php echo htmlspecialchars($tenant['subdomain']); ?></td>
                                            <td class="text-right">
                                                <?php echo number_format($tenant['total_storage'] / (1024 * 1024), 2); ?> MB
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Storage Usage Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Tenant Storage Usage</h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th>Tenant</th>
                                <th>Subdomain</th>
                                <th>Plan</th>
                                <th>Storage Limit</th>
                                <th>Storage Used</th>
                                <th>Usage %</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($storageUsage as $tenant): ?>
                                <?php
                                $limitBytes = $tenant['storage_limit'] * 1024 * 1024 * 1024; // Convert GB to bytes
                                $usedBytes = $tenant['storage_used'];
                                $usagePercent = $limitBytes > 0 ? ($usedBytes / $limitBytes) * 100 : 0;
                                
                                $statusClass = 'success';
                                $statusText = 'Normal';
                                if ($usagePercent >= 90) {
                                    $statusClass = 'danger';
                                    $statusText = 'Critical';
                                } elseif ($usagePercent >= 75) {
                                    $statusClass = 'warning';
                                    $statusText = 'Warning';
                                }
                                ?>
                                <tr>
                                    <td>
                                        <a href="<?php echo PLATFORM_ADMIN_URL; ?>customers/details.php?id=<?php echo $tenant['id']; ?>">
                                            <?php echo htmlspecialchars($tenant['company_name']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo htmlspecialchars($tenant['subdomain']); ?></td>
                                    <td><?php echo htmlspecialchars($tenant['plan_name'] ?? 'No Plan'); ?></td>
                                    <td><?php echo $tenant['storage_limit'] ? $tenant['storage_limit'] . ' GB' : 'N/A'; ?></td>
                                    <td><?php echo number_format($usedBytes / (1024 * 1024 * 1024), 2); ?> GB</td>
                                    <td>
                                        <div class="progress">
                                            <div class="progress-bar bg-<?php echo $statusClass; ?>" 
                                                 role="progressbar" 
                                                 style="width: <?php echo min(100, $usagePercent); ?>%">
                                                <?php echo number_format($usagePercent, 1); ?>%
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
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
<?php if (count($topStorage) > 0): ?>
// Storage Usage Chart
const storageCtx = document.getElementById('storageChart').getContext('2d');
const storageChart = new Chart(storageCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($topStorage, 'company_name')); ?>,
        datasets: [{
            label: 'Storage Used (MB)',
            data: <?php echo json_encode(array_map(function($t) { return $t['total_storage'] / (1024 * 1024); }, $topStorage)); ?>,
            backgroundColor: 'rgba(54, 162, 235, 0.5)',
            borderColor: 'rgb(54, 162, 235)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        scales: {
            x: {
                beginAtZero: true
            }
        }
    }
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
