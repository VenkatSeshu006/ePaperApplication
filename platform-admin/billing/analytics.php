<?php
$page_title = "Payment Analytics"; 

session_start();

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';
require_once __DIR__ . '/../../shared/classes/PaymentGatewayManager.php';
require_once __DIR__ . '/../../shared/utils/currency_helper.php';

// Check if platform admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: ../login.php');
    exit;
}

require_once '../includes/header.php';

$dbManager = DatabaseManager::getInstance();
$platformConn = $dbManager->getPlatformConnection();
$paymentManager = new PaymentGatewayManager($platformConn);

/**
 * Helper functions for analytics
 */
function getTotalRevenue() {
    global $platformConn;
    $stmt = $platformConn->prepare("
        SELECT SUM(amount) as total_revenue 
        FROM payment_transactions 
        WHERE status = 'completed'
    ");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['total_revenue'] ?? 0;
}

function getMonthlyRevenue() {
    global $platformConn;
    $stmt = $platformConn->prepare("
        SELECT SUM(amount) as monthly_revenue 
        FROM payment_transactions 
        WHERE status = 'completed' 
        AND created_at >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)
    ");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['monthly_revenue'] ?? 0;
}

function getActiveSubscriptionsCount() {
    global $platformConn;
    $stmt = $platformConn->prepare("SELECT COUNT(*) as count FROM tenant_subscriptions WHERE status = 'active'");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'] ?? 0;
}

function getFailedPaymentsCount() {
    global $platformConn;
    $stmt = $platformConn->prepare("
        SELECT COUNT(*) as count 
        FROM payment_transactions 
        WHERE status = 'failed' 
        AND created_at >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)
    ");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'] ?? 0;
}

function getTopSellingPlans() {
    global $platformConn;
    $stmt = $platformConn->prepare("
        SELECT sp.name, sp.price, COUNT(ts.id) as subscription_count,
               SUM(sp.price) as total_revenue
        FROM subscription_plans sp
        LEFT JOIN tenant_subscriptions ts ON sp.id = ts.plan_id
        WHERE ts.status = 'active'
        GROUP BY sp.id, sp.name, sp.price
        ORDER BY subscription_count DESC
        LIMIT 5
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getRecentTransactions($limit = 10) {
    global $platformConn;
    // Cast limit to integer to avoid SQL syntax error
    $limit = (int)$limit;
    $stmt = $platformConn->prepare("
        SELECT pt.*, sp.name as plan_name, t.company_name as tenant_name
        FROM payment_transactions pt
        LEFT JOIN subscription_plans sp ON pt.plan_id = sp.id
        LEFT JOIN tenants t ON pt.tenant_id = t.id
        ORDER BY pt.created_at DESC
        LIMIT $limit
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPaymentMethodStats() {
    global $platformConn;
    $stmt = $platformConn->prepare("
        SELECT payment_method, COUNT(*) as count, SUM(amount) as total_amount
        FROM payment_transactions 
        WHERE status = 'completed' 
        AND payment_method IS NOT NULL
        GROUP BY payment_method
        ORDER BY count DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getGatewayStats() {
    global $platformConn;
    $stmt = $platformConn->prepare("
        SELECT gateway_name, 
               COUNT(*) as total_transactions,
               SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as successful_transactions,
               SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_transactions,
               SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_revenue
        FROM payment_transactions 
        GROUP BY gateway_name
        ORDER BY total_revenue DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getRevenueChart() {
    global $platformConn;
    $stmt = $platformConn->prepare("
        SELECT DATE(created_at) as date, SUM(amount) as daily_revenue
        FROM payment_transactions 
        WHERE status = 'completed' 
        AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get payment analytics data
$totalRevenue = getTotalRevenue();
$monthlyRevenue = getMonthlyRevenue();
$activeSubscriptions = getActiveSubscriptionsCount();
$failedPayments = getFailedPaymentsCount();
$topPlans = getTopSellingPlans();
$recentTransactions = getRecentTransactions(10);
$paymentMethodStats = getPaymentMethodStats();
$gatewayStats = getGatewayStats();
$revenueChartData = getRevenueChart();
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Payment Analytics</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="dashboard.php">Billing</a></li>
                        <li class="breadcrumb-item active">Analytics</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
        
        <!-- Summary Cards -->
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?= formatCurrency($totalRevenue) ?></h3>
                        <p>Total Revenue</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-rupee-sign"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?= formatCurrency($monthlyRevenue) ?></h3>
                        <p>Monthly Revenue</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3><?= number_format($activeSubscriptions) ?></h3>
                        <p>Active Subscriptions</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-6">
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3><?= number_format($failedPayments) ?></h3>
                        <p>Failed Payments (30d)</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Revenue Chart -->
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Daily Revenue (Last 30 Days)</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="revenueChart" width="400" height="150"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Payment Methods</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="paymentMethodChart" width="200" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gateway Performance -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Payment Gateway Performance</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Gateway</th>
                                        <th>Total Transactions</th>
                                        <th>Successful</th>
                                        <th>Failed</th>
                                        <th>Success Rate</th>
                                        <th>Total Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($gatewayStats as $gateway): ?>
                                        <?php 
                                        $successRate = $gateway['total_transactions'] > 0 
                                            ? ($gateway['successful_transactions'] / $gateway['total_transactions']) * 100 
                                            : 0;
                                        ?>
                                        <tr>
                                            <td>
                                                <span class="badge badge-primary"><?= ucfirst($gateway['gateway_name']) ?></span>
                                            </td>
                                            <td><?= number_format($gateway['total_transactions']) ?></td>
                                            <td><span class="text-success"><?= number_format($gateway['successful_transactions']) ?></span></td>
                                            <td><span class="text-danger"><?= number_format($gateway['failed_transactions']) ?></span></td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar" role="progressbar" style="width: <?= $successRate ?>%">
                                                        <?= number_format($successRate, 1) ?>%
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?= formatCurrency($gateway['total_revenue']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Plans and Recent Transactions -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Top Selling Plans</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Plan</th>
                                        <th>Price</th>
                                        <th>Subscribers</th>
                                        <th>Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topPlans as $plan): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($plan['name']) ?></td>
                                            <td><?= formatCurrency($plan['price']) ?></td>
                                            <td><?= number_format($plan['subscription_count']) ?></td>
                                            <td><?= formatCurrency($plan['total_revenue']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Transactions</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Tenant</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentTransactions as $transaction): ?>
                                        <tr>
                                            <td><?= date('M j, Y', strtotime($transaction['created_at'])) ?></td>
                                            <td><?= htmlspecialchars($transaction['tenant_name'] ?? 'N/A') ?></td>
                                            <td><?= formatCurrency($transaction['amount']) ?></td>
                                            <td>
                                                <?php
                                                $statusClass = [
                                                    'completed' => 'success',
                                                    'failed' => 'danger',
                                                    'pending' => 'warning',
                                                    'cancelled' => 'secondary'
                                                ];
                                                $class = $statusClass[$transaction['status']] ?? 'secondary';
                                                ?>
                                                <span class="badge badge-<?= $class ?>"><?= ucfirst($transaction['status']) ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
    <!-- /.container-fluid -->
</section>
<!-- /.content -->

</div>
<!-- /.content-wrapper -->

<!-- Chart.js for analytics -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Revenue Chart
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
const revenueChart = new Chart(revenueCtx, {
    type: 'line',
    data: {
        labels: [
            <?php foreach ($revenueChartData as $data): ?>
                '<?= date('M j', strtotime($data['date'])) ?>',
            <?php endforeach; ?>
        ],
        datasets: [{
            label: 'Daily Revenue ($)',
            data: [
                <?php foreach ($revenueChartData as $data): ?>
                    <?= $data['daily_revenue'] ?>,
                <?php endforeach; ?>
            ],
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '$' + value.toLocaleString();
                    }
                }
            }
        }
    }
});

// Payment Methods Chart
const methodCtx = document.getElementById('paymentMethodChart').getContext('2d');
const methodChart = new Chart(methodCtx, {
    type: 'doughnut',
    data: {
        labels: [
            <?php foreach ($paymentMethodStats as $method): ?>
                '<?= ucfirst($method['payment_method'] ?? 'Unknown') ?>',
            <?php endforeach; ?>
        ],
        datasets: [{
            data: [
                <?php foreach ($paymentMethodStats as $method): ?>
                    <?= $method['count'] ?>,
                <?php endforeach; ?>
            ],
            backgroundColor: [
                '#FF6384',
                '#36A2EB',
                '#FFCE56',
                '#4BC0C0',
                '#9966FF'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false
    }
});
</script>

        </div>
    </section>
    <!-- /.content -->
</div>
<!-- /.content-wrapper -->

<?php require_once '../includes/footer.php'; ?>