<?php
session_start();

require_once __DIR__ . '/../shared/config/platform_config.php';

// Check if admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../shared/classes/DatabaseManager.php';

// Get database connection
$dbManager = DatabaseManager::getInstance();
$pdo = $dbManager->getPlatformConnection();

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 50;
$offset = ($page - 1) * $perPage;

// Filters
$actionFilter = isset($_GET['action']) ? $_GET['action'] : '';
$entityTypeFilter = isset($_GET['entity_type']) ? $_GET['entity_type'] : '';
$tenantFilter = isset($_GET['tenant_id']) ? (int)$_GET['tenant_id'] : 0;
$adminFilter = isset($_GET['admin_id']) ? (int)$_GET['admin_id'] : 0;
$dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$whereConditions = [];
$params = [];

if ($actionFilter) {
    $whereConditions[] = "al.action = :action";
    $params[':action'] = $actionFilter;
}

if ($entityTypeFilter) {
    $whereConditions[] = "al.entity_type = :entity_type";
    $params[':entity_type'] = $entityTypeFilter;
}

if ($tenantFilter > 0) {
    $whereConditions[] = "al.tenant_id = :tenant_id";
    $params[':tenant_id'] = $tenantFilter;
}

if ($adminFilter > 0) {
    $whereConditions[] = "al.admin_id = :admin_id";
    $params[':admin_id'] = $adminFilter;
}

if ($dateFrom) {
    $whereConditions[] = "DATE(al.created_at) >= :date_from";
    $params[':date_from'] = $dateFrom;
}

if ($dateTo) {
    $whereConditions[] = "DATE(al.created_at) <= :date_to";
    $params[':date_to'] = $dateTo;
}

if ($searchTerm) {
    $whereConditions[] = "(al.action LIKE :search OR al.entity_type LIKE :search OR al.ip_address LIKE :search)";
    $params[':search'] = "%$searchTerm%";
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM audit_logs al $whereClause";
$countStmt = $pdo->prepare($countQuery);
$countStmt->execute($params);
$totalLogs = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($totalLogs / $perPage);

// Get logs
$query = "SELECT al.*, 
          t.company_name as tenant_name,
          CONCAT(pa.first_name, ' ', pa.last_name) as admin_name
          FROM audit_logs al
          LEFT JOIN tenants t ON al.tenant_id = t.id
          LEFT JOIN platform_admins pa ON al.admin_id = pa.id
          $whereClause
          ORDER BY al.created_at DESC
          LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique actions for filter
$actionsQuery = "SELECT DISTINCT action FROM audit_logs ORDER BY action";
$actions = $pdo->query($actionsQuery)->fetchAll(PDO::FETCH_COLUMN);

// Get unique entity types for filter
$entityTypesQuery = "SELECT DISTINCT entity_type FROM audit_logs ORDER BY entity_type";
$entityTypes = $pdo->query($entityTypesQuery)->fetchAll(PDO::FETCH_COLUMN);

// Get all tenants for filter
$tenantsQuery = "SELECT id, company_name FROM tenants ORDER BY company_name";
$tenants = $pdo->query($tenantsQuery)->fetchAll(PDO::FETCH_ASSOC);

// Get all admins for filter
$adminsQuery = "SELECT id, first_name, last_name FROM platform_admins ORDER BY first_name, last_name";
$admins = $pdo->query($adminsQuery)->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$statsQuery = "SELECT 
    COUNT(*) as total_logs,
    COUNT(DISTINCT tenant_id) as unique_tenants,
    COUNT(DISTINCT admin_id) as unique_admins,
    COUNT(DISTINCT DATE(created_at)) as days_with_activity
    FROM audit_logs
    WHERE DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
$stats = $pdo->query($statsQuery)->fetch(PDO::FETCH_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Audit Logs</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="<?php echo PLATFORM_ADMIN_URL; ?>">Dashboard</a></li>
                        <li class="breadcrumb-item active">Audit Logs</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <!-- Statistics Cards -->
            <div class="row">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?php echo number_format($stats['total_logs'] ?? 0); ?></h3>
                            <p>Total Logs (30 Days)</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?php echo number_format($stats['unique_tenants'] ?? 0); ?></h3>
                            <p>Active Tenants</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?php echo number_format($stats['unique_admins'] ?? 0); ?></h3>
                            <p>Active Admins</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-user-shield"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-primary">
                        <div class="inner">
                            <h3><?php echo number_format($stats['days_with_activity'] ?? 0); ?></h3>
                            <p>Days with Activity</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Filter Logs</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <form method="GET" action="" class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Action</label>
                                <select name="action" class="form-control form-control-sm">
                                    <option value="">All Actions</option>
                                    <?php foreach ($actions as $action): ?>
                                        <option value="<?php echo htmlspecialchars($action); ?>" 
                                            <?php echo $actionFilter === $action ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($action); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Entity Type</label>
                                <select name="entity_type" class="form-control form-control-sm">
                                    <option value="">All Types</option>
                                    <?php foreach ($entityTypes as $entityType): ?>
                                        <option value="<?php echo htmlspecialchars($entityType); ?>" 
                                            <?php echo $entityTypeFilter === $entityType ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($entityType); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Tenant</label>
                                <select name="tenant_id" class="form-control form-control-sm">
                                    <option value="0">All Tenants</option>
                                    <?php foreach ($tenants as $tenant): ?>
                                        <option value="<?php echo $tenant['id']; ?>" 
                                            <?php echo $tenantFilter == $tenant['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($tenant['company_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Admin</label>
                                <select name="admin_id" class="form-control form-control-sm">
                                    <option value="0">All Admins</option>
                                    <?php foreach ($admins as $admin): ?>
                                        <option value="<?php echo $admin['id']; ?>" 
                                            <?php echo $adminFilter == $admin['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Date From</label>
                                <input type="date" name="date_from" class="form-control form-control-sm" value="<?php echo htmlspecialchars($dateFrom); ?>">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Date To</label>
                                <input type="date" name="date_to" class="form-control form-control-sm" value="<?php echo htmlspecialchars($dateTo); ?>">
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>Search</label>
                                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search action, entity type, IP..." value="<?php echo htmlspecialchars($searchTerm); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <i class="fas fa-filter"></i> Apply Filters
                                    </button>
                                    <a href="audit-logs.php" class="btn btn-default btn-sm">
                                        <i class="fas fa-undo"></i> Reset
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Audit Logs Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Activity Log (<?php echo number_format($totalLogs); ?> entries)</h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap table-sm">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Timestamp</th>
                                <th>Action</th>
                                <th>Entity</th>
                                <th>Tenant</th>
                                <th>Admin</th>
                                <th>IP Address</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($logs) > 0): ?>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><?php echo $log['id']; ?></td>
                                        <td>
                                            <small><?php echo date('Y-m-d H:i:s', strtotime($log['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <?php
                                            $actionClass = 'info';
                                            if (strpos($log['action'], 'delete') !== false) $actionClass = 'danger';
                                            elseif (strpos($log['action'], 'create') !== false) $actionClass = 'success';
                                            elseif (strpos($log['action'], 'update') !== false) $actionClass = 'warning';
                                            ?>
                                            <span class="badge badge-<?php echo $actionClass; ?>">
                                                <?php echo htmlspecialchars($log['action']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small>
                                                <strong><?php echo htmlspecialchars($log['entity_type']); ?></strong>
                                                <?php if ($log['entity_id']): ?>
                                                    <br>#<?php echo $log['entity_id']; ?>
                                                <?php endif; ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php if ($log['tenant_name']): ?>
                                                <small><?php echo htmlspecialchars($log['tenant_name']); ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($log['admin_name']): ?>
                                                <small><?php echo htmlspecialchars($log['admin_name']); ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">System</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <code><?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?></code>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-xs btn-info" 
                                                    onclick="showDetails(<?php echo $log['id']; ?>)"
                                                    data-old="<?php echo htmlspecialchars($log['old_values'] ?? '{}'); ?>"
                                                    data-new="<?php echo htmlspecialchars($log['new_values'] ?? '{}'); ?>"
                                                    data-agent="<?php echo htmlspecialchars($log['user_agent'] ?? ''); ?>">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">No logs found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($totalPages > 1): ?>
                <div class="card-footer clearfix">
                    <ul class="pagination pagination-sm m-0 float-right">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo ($page - 1); ?><?php echo $actionFilter ? '&action=' . urlencode($actionFilter) : ''; ?><?php echo $entityTypeFilter ? '&entity_type=' . urlencode($entityTypeFilter) : ''; ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?><?php echo $actionFilter ? '&action=' . urlencode($actionFilter) : ''; ?><?php echo $entityTypeFilter ? '&entity_type=' . urlencode($entityTypeFilter) : ''; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo ($page + 1); ?><?php echo $actionFilter ? '&action=' . urlencode($actionFilter) : ''; ?><?php echo $entityTypeFilter ? '&entity_type=' . urlencode($entityTypeFilter) : ''; ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<!-- Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Audit Log Details</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <h6>User Agent:</h6>
                <p id="userAgent" class="text-muted"></p>
                
                <h6>Old Values:</h6>
                <pre id="oldValues" style="max-height: 200px; overflow-y: auto;"></pre>
                
                <h6>New Values:</h6>
                <pre id="newValues" style="max-height: 200px; overflow-y: auto;"></pre>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function showDetails(logId) {
    const btn = event.target.closest('button');
    const oldValues = btn.getAttribute('data-old');
    const newValues = btn.getAttribute('data-new');
    const userAgent = btn.getAttribute('data-agent');
    
    document.getElementById('userAgent').textContent = userAgent || 'N/A';
    
    try {
        document.getElementById('oldValues').textContent = oldValues && oldValues !== '{}' 
            ? JSON.stringify(JSON.parse(oldValues), null, 2) 
            : 'No data';
    } catch(e) {
        document.getElementById('oldValues').textContent = oldValues || 'No data';
    }
    
    try {
        document.getElementById('newValues').textContent = newValues && newValues !== '{}' 
            ? JSON.stringify(JSON.parse(newValues), null, 2) 
            : 'No data';
    } catch(e) {
        document.getElementById('newValues').textContent = newValues || 'No data';
    }
    
    $('#detailsModal').modal('show');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
