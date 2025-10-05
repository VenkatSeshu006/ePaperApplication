<?php
$page_title = "Payment Transactions"; 

session_start();

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';
require_once __DIR__ . '/../../shared/classes/PaymentGatewayManager.php';

// Check if platform admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: ../login.php');
    exit;
}

// Get database connection
$dbManager = DatabaseManager::getInstance();
$pdo = $dbManager->getPlatformConnection();

require_once '../includes/header.php';

// Pagination settings
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 25;
$offset = ($page - 1) * $perPage;

// Filter settings
$status = $_GET['status'] ?? '';
$gateway = $_GET['gateway'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$searchTenant = $_GET['search_tenant'] ?? '';

// Build WHERE clause
$whereConditions = [];
$params = [];

if ($status) {
    $whereConditions[] = "pt.status = ?";
    $params[] = $status;
}

if ($gateway) {
    $whereConditions[] = "pt.gateway_name = ?";
    $params[] = $gateway;
}

if ($dateFrom) {
    $whereConditions[] = "DATE(pt.created_at) >= ?";
    $params[] = $dateFrom;
}

if ($dateTo) {
    $whereConditions[] = "DATE(pt.created_at) <= ?";
    $params[] = $dateTo;
}

if ($searchTenant) {
    $whereConditions[] = "t.company_name LIKE ?";
    $params[] = "%$searchTenant%";
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get total count for pagination
$countQuery = "
    SELECT COUNT(*) as total
    FROM payment_transactions pt
    LEFT JOIN tenants t ON pt.tenant_id = t.id
    $whereClause
";
$countStmt = $pdo->prepare($countQuery);
$countStmt->execute($params);
$totalTransactions = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($totalTransactions / $perPage);

// Cast pagination values to integers to avoid SQL syntax error
$perPage = (int)$perPage;
$offset = (int)$offset;

// Get transactions
$query = "
    SELECT pt.*, sp.name as plan_name, t.company_name as tenant_name, t.admin_email as tenant_email
    FROM payment_transactions pt
    LEFT JOIN subscription_plans sp ON pt.plan_id = sp.id
    LEFT JOIN tenants t ON pt.tenant_id = t.id
    $whereClause
    ORDER BY pt.created_at DESC
    LIMIT $perPage OFFSET $offset
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get filter options
$gateways = ['stripe', 'paypal', 'razorpay'];
$statuses = ['pending', 'completed', 'failed', 'cancelled', 'refunded'];
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Payment Transactions</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="dashboard.php">Billing</a></li>
                        <li class="breadcrumb-item active">Transactions</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            
            <!-- Filters -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Filters</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <form method="GET" action="">
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="">All Statuses</option>
                                    <?php foreach ($statuses as $s): ?>
                                        <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>>
                                            <?= ucfirst($s) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Gateway</label>
                                <select name="gateway" class="form-control">
                                    <option value="">All Gateways</option>
                                    <?php foreach ($gateways as $g): ?>
                                        <option value="<?= $g ?>" <?= $gateway === $g ? 'selected' : '' ?>>
                                            <?= ucfirst($g) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Date From</label>
                                <input type="date" name="date_from" class="form-control" value="<?= $dateFrom ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Date To</label>
                                <input type="date" name="date_to" class="form-control" value="<?= $dateTo ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Tenant</label>
                                <input type="text" name="search_tenant" class="form-control" placeholder="Search tenant..." value="<?= htmlspecialchars($searchTenant) ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary">Filter</button>
                                    <a href="payment_transactions.php" class="btn btn-secondary">Clear</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Transactions Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    Transactions (<?= number_format($totalTransactions) ?> total)
                </h3>
                <div class="card-tools">
                    <a href="?export=csv<?= $_SERVER['QUERY_STRING'] ? '&' . $_SERVER['QUERY_STRING'] : '' ?>" class="btn btn-sm btn-success">
                        <i class="fas fa-download"></i> Export CSV
                    </a>
                </div>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Tenant</th>
                            <th>Plan</th>
                            <th>Amount</th>
                            <th>Gateway</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Gateway ID</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="10" class="text-center py-4">
                                    <p class="text-muted">No transactions found</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $transaction): ?>
                                <tr>
                                    <td>
                                        <span class="badge badge-secondary">#<?= $transaction['id'] ?></span>
                                    </td>
                                    <td>
                                        <small>
                                            <?= date('M j, Y', strtotime($transaction['created_at'])) ?><br>
                                            <?= date('H:i:s', strtotime($transaction['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($transaction['tenant_name'] ?? 'N/A') ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars($transaction['tenant_email'] ?? '') ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($transaction['plan_name'] ?? 'N/A') ?></td>
                                    <td>
                                        <strong>$<?= number_format($transaction['amount'], 2) ?></strong>
                                        <?php if ($transaction['currency'] !== 'USD'): ?>
                                            <br><small class="text-muted"><?= $transaction['currency'] ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-info"><?= ucfirst($transaction['gateway_name']) ?></span>
                                    </td>
                                    <td>
                                        <?= ucfirst($transaction['payment_method'] ?? 'N/A') ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClasses = [
                                            'completed' => 'success',
                                            'failed' => 'danger',
                                            'pending' => 'warning',
                                            'cancelled' => 'secondary',
                                            'refunded' => 'info'
                                        ];
                                        $statusClass = $statusClasses[$transaction['status']] ?? 'secondary';
                                        ?>
                                        <span class="badge badge-<?= $statusClass ?>">
                                            <?= ucfirst($transaction['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <code class="small"><?= htmlspecialchars($transaction['gateway_transaction_id'] ?? 'N/A') ?></code>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-info btn-xs" onclick="viewTransaction(<?= $transaction['id'] ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($transaction['status'] === 'completed'): ?>
                                                <button type="button" class="btn btn-warning btn-xs" onclick="refundTransaction(<?= $transaction['id'] ?>)">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($transaction['status'] === 'failed'): ?>
                                                <button type="button" class="btn btn-success btn-xs" onclick="retryTransaction(<?= $transaction['id'] ?>)">
                                                    <i class="fas fa-redo"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="card-footer clearfix">
                    <ul class="pagination pagination-sm m-0 float-right">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $page - 1 ?><?= $_SERVER['QUERY_STRING'] ? '&' . $_SERVER['QUERY_STRING'] : '' ?>">
                                    &laquo; Previous
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        
                        for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?><?= $_SERVER['QUERY_STRING'] ? '&' . $_SERVER['QUERY_STRING'] : '' ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $page + 1 ?><?= $_SERVER['QUERY_STRING'] ? '&' . $_SERVER['QUERY_STRING'] : '' ?>">
                                    Next &raquo;
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                    
                    <div class="float-left">
                        Showing <?= number_format($offset + 1) ?> to <?= number_format(min($offset + $perPage, $totalTransactions)) ?> 
                        of <?= number_format($totalTransactions) ?> transactions
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
    </div>
</section>

<!-- Transaction Details Modal -->
<div class="modal fade" id="transactionModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Transaction Details</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="transactionDetails">
                <!-- Transaction details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<script>
function viewTransaction(transactionId) {
    // Load transaction details via AJAX
    $.get('ajax/get_transaction_details.php', { id: transactionId }, function(response) {
        $('#transactionDetails').html(response);
        $('#transactionModal').modal('show');
    }).fail(function() {
        alert('Error loading transaction details');
    });
}

function refundTransaction(transactionId) {
    if (confirm('Are you sure you want to refund this transaction?')) {
        $.post('ajax/refund_transaction.php', { id: transactionId }, function(response) {
            if (response.success) {
                alert('Transaction refunded successfully');
                location.reload();
            } else {
                alert('Error: ' + response.message);
            }
        }, 'json').fail(function() {
            alert('Error processing refund');
        });
    }
}

function retryTransaction(transactionId) {
    if (confirm('Are you sure you want to retry this failed transaction?')) {
        $.post('ajax/retry_transaction.php', { id: transactionId }, function(response) {
            if (response.success) {
                alert('Transaction retry initiated');
                location.reload();
            } else {
                alert('Error: ' + response.message);
            }
        }, 'json').fail(function() {
            alert('Error retrying transaction');
        });
    }
}
</script>

        </div>
    </section>
    <!-- /.content -->
</div>
<!-- /.content-wrapper -->

<?php require_once '../includes/footer.php'; ?>