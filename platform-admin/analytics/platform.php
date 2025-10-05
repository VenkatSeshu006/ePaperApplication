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

// Get tenant statistics
$tenantStatsQuery = "SELECT 
    COUNT(*) as total_tenants,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_tenants,
    SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) as suspended_tenants,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_tenants,
    SUM(CASE WHEN DATE(created_at) >= :start_date THEN 1 ELSE 0 END) as new_tenants
    FROM tenants";

$tenantStmt = $pdo->prepare($tenantStatsQuery);
$tenantStmt->execute([':start_date' => $startDate]);
$tenantStats = $tenantStmt->fetch(PDO::FETCH_ASSOC);

// Get subscription statistics
$subscriptionStatsQuery = "SELECT 
    COUNT(*) as total_subscriptions,
    SUM(CASE WHEN ts.status = 'active' THEN 1 ELSE 0 END) as active_subscriptions,
    SUM(CASE WHEN ts.status = 'trialing' THEN 1 ELSE 0 END) as trial_subscriptions,
    SUM(CASE WHEN ts.status = 'expired' THEN 1 ELSE 0 END) as expired_subscriptions,
    sp.name as plan_name,
    COUNT(ts.id) as plan_count
    FROM tenant_subscriptions ts
    LEFT JOIN subscription_plans sp ON ts.plan_id = sp.id
    GROUP BY sp.id, sp.name
    ORDER BY plan_count DESC";

$subscriptionStats = $pdo->query($subscriptionStatsQuery)->fetchAll(PDO::FETCH_ASSOC);

// Get overall subscription counts
$overallSubQuery = "SELECT 
    COUNT(*) as total_subscriptions,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_subscriptions,
    SUM(CASE WHEN status = 'trialing' THEN 1 ELSE 0 END) as trial_subscriptions,
    SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired_subscriptions
    FROM tenant_subscriptions";
$overallSub = $pdo->query($overallSubQuery)->fetch(PDO::FETCH_ASSOC);

// Get revenue statistics
$revenueStatsQuery = "SELECT 
    COUNT(*) as total_transactions,
    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_revenue,
    SUM(CASE WHEN status = 'completed' AND DATE(created_at) >= :start_date THEN amount ELSE 0 END) as period_revenue,
    AVG(CASE WHEN status = 'completed' THEN amount ELSE NULL END) as avg_transaction
    FROM payment_transactions
    WHERE created_at BETWEEN :start_date AND :end_date";

$revenueStmt = $pdo->prepare($revenueStatsQuery);
$revenueStmt->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate . ' 23:59:59'
]);
$revenueStats = $revenueStmt->fetch(PDO::FETCH_ASSOC);

// Get support ticket statistics
$supportStatsQuery = "SELECT 
    COUNT(*) as total_tickets,
    SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open_tickets,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_tickets,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_tickets,
    AVG(CASE WHEN resolved_at IS NOT NULL THEN TIMESTAMPDIFF(HOUR, created_at, resolved_at) ELSE NULL END) as avg_resolution_time
    FROM support_tickets
    WHERE created_at BETWEEN :start_date AND :end_date";

$supportStmt = $pdo->prepare($supportStatsQuery);
$supportStmt->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate . ' 23:59:59'
]);
$supportStats = $supportStmt->fetch(PDO::FETCH_ASSOC);

// Get daily sign-ups for the chart
$dailySignupsQuery = "SELECT 
    DATE(created_at) as date,
    COUNT(*) as count
    FROM tenants
    WHERE DATE(created_at) BETWEEN :start_date AND :end_date
    GROUP BY DATE(created_at)
    ORDER BY date ASC";

$dailySignupsStmt = $pdo->prepare($dailySignupsQuery);
$dailySignupsStmt->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);
$dailySignups = $dailySignupsStmt->fetchAll(PDO::FETCH_ASSOC);

// Get daily revenue for the chart
$dailyRevenueQuery = "SELECT 
    DATE(created_at) as date,
    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as revenue
    FROM payment_transactions
    WHERE DATE(created_at) BETWEEN :start_date AND :end_date
    GROUP BY DATE(created_at)
    ORDER BY date ASC";

$dailyRevenueStmt = $pdo->prepare($dailyRevenueQuery);
$dailyRevenueStmt->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);
$dailyRevenue = $dailyRevenueStmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Platform Analytics</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="<?php echo PLATFORM_ADMIN_URL; ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="#">Analytics</a></li>
                        <li class="breadcrumb-item active">Platform Analytics</li>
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
                    <h3 class="card-title">Date Range Filter</h3>
                </div>
                <div class="card-body">
                    <form method="GET" action="" class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Quick Range</label>
                                <select name="range" class="form-control" onchange="this.form.submit()">
                                    <option value="7" <?php echo $dateRange == '7' ? 'selected' : ''; ?>>Last 7 Days</option>
                                    <option value="30" <?php echo $dateRange == '30' ? 'selected' : ''; ?>>Last 30 Days</option>
                                    <option value="90" <?php echo $dateRange == '90' ? 'selected' : ''; ?>>Last 90 Days</option>
                                    <option value="365" <?php echo $dateRange == '365' ? 'selected' : ''; ?>>Last Year</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Start Date</label>
                                <input type="date" name="start_date" class="form-control" value="<?php echo $startDate; ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>End Date</label>
                                <input type="date" name="end_date" class="form-control" value="<?php echo $endDate; ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-block">Apply</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tenant Statistics -->
            <div class="row">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?php echo number_format($tenantStats['total_tenants']); ?></h3>
                            <p>Total Tenants</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <a href="<?php echo PLATFORM_ADMIN_URL; ?>customers/" class="small-box-footer">
                            View All <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?php echo number_format($tenantStats['active_tenants'] ?? 0); ?></h3>
                            <p>Active Tenants</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?php echo number_format($tenantStats['new_tenants'] ?? 0); ?></h3>
                            <p>New Tenants (<?php echo $dateRange; ?> days)</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-user-plus"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3><?php echo number_format(($tenantStats['suspended_tenants'] ?? 0) + ($tenantStats['cancelled_tenants'] ?? 0)); ?></h3>
                            <p>Suspended/Cancelled</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-ban"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Revenue Statistics -->
            <div class="row">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-primary">
                        <div class="inner">
                            <h3>$<?php echo number_format($revenueStats['total_revenue'] ?? 0, 2); ?></h3>
                            <p>Total Revenue</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <a href="<?php echo PLATFORM_ADMIN_URL; ?>billing/analytics.php" class="small-box-footer">
                            View Details <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3>$<?php echo number_format($revenueStats['period_revenue'] ?? 0, 2); ?></h3>
                            <p>Revenue (Period)</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?php echo number_format($overallSub['active_subscriptions'] ?? 0); ?></h3>
                            <p>Active Subscriptions</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3>$<?php echo number_format($revenueStats['avg_transaction'] ?? 0, 2); ?></h3>
                            <p>Avg Transaction</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-calculator"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Daily Sign-ups</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="signupsChart" height="200"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Daily Revenue</h3>
                        </div>
                        <div class="card-body">
                            <canvas id="revenueChart" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Subscription Plans Distribution -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Subscription Plans Distribution</h3>
                        </div>
                        <div class="card-body">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Plan Name</th>
                                        <th>Subscribers</th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $totalSubs = $overallSub['total_subscriptions'];
                                    foreach ($subscriptionStats as $plan): 
                                        $percentage = $totalSubs > 0 ? ($plan['plan_count'] / $totalSubs) * 100 : 0;
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($plan['plan_name'] ?? 'Unknown'); ?></td>
                                            <td><?php echo number_format($plan['plan_count']); ?></td>
                                            <td>
                                                <div class="progress">
                                                    <div class="progress-bar" role="progressbar" style="width: <?php echo $percentage; ?>%">
                                                        <?php echo number_format($percentage, 1); ?>%
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Support Tickets Statistics -->
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Support Tickets Overview</h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-6 text-center">
                                    <h4><?php echo number_format($supportStats['total_tickets'] ?? 0); ?></h4>
                                    <p>Total Tickets</p>
                                </div>
                                <div class="col-6 text-center">
                                    <h4><?php echo number_format($supportStats['open_tickets'] ?? 0); ?></h4>
                                    <p>Open Tickets</p>
                                </div>
                                <div class="col-6 text-center">
                                    <h4><?php echo number_format($supportStats['resolved_tickets'] ?? 0); ?></h4>
                                    <p>Resolved Tickets</p>
                                </div>
                                <div class="col-6 text-center">
                                    <h4><?php echo $supportStats['avg_resolution_time'] ? number_format($supportStats['avg_resolution_time'], 1) . ' hrs' : 'N/A'; ?></h4>
                                    <p>Avg Resolution Time</p>
                                </div>
                            </div>
                            <a href="<?php echo PLATFORM_ADMIN_URL; ?>support/" class="btn btn-primary btn-block mt-3">
                                View All Tickets
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
// Sign-ups Chart
const signupsCtx = document.getElementById('signupsChart').getContext('2d');
const signupsChart = new Chart(signupsCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($dailySignups, 'date')); ?>,
        datasets: [{
            label: 'New Sign-ups',
            data: <?php echo json_encode(array_column($dailySignups, 'count')); ?>,
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});

// Revenue Chart
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
const revenueChart = new Chart(revenueCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($dailyRevenue, 'date')); ?>,
        datasets: [{
            label: 'Revenue ($)',
            data: <?php echo json_encode(array_column($dailyRevenue, 'revenue')); ?>,
            backgroundColor: 'rgba(54, 162, 235, 0.5)',
            borderColor: 'rgb(54, 162, 235)',
            borderWidth: 1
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
