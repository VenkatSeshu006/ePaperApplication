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

$successMessage = '';
$errorMessage = '';

// Handle mark as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    try {
        $notificationId = (int)$_POST['notification_id'];
        
        $updateStmt = $pdo->prepare("UPDATE platform_notifications SET is_read = 1 WHERE id = ?");
        $updateStmt->execute([$notificationId]);
        
        $successMessage = 'Notification marked as read!';
    } catch (Exception $e) {
        $errorMessage = 'Error updating notification: ' . $e->getMessage();
    }
}

// Handle mark all as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    try {
        $adminId = $_SESSION['platform_admin_id'];
        
        $updateStmt = $pdo->prepare("UPDATE platform_notifications SET is_read = 1 WHERE (admin_id = ? OR admin_id IS NULL) AND is_read = 0");
        $updateStmt->execute([$adminId]);
        
        $successMessage = 'All notifications marked as read!';
    } catch (Exception $e) {
        $errorMessage = 'Error updating notifications: ' . $e->getMessage();
    }
}

// Handle delete notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_notification'])) {
    try {
        $notificationId = (int)$_POST['notification_id'];
        
        $deleteStmt = $pdo->prepare("DELETE FROM platform_notifications WHERE id = ?");
        $deleteStmt->execute([$notificationId]);
        
        $successMessage = 'Notification deleted!';
    } catch (Exception $e) {
        $errorMessage = 'Error deleting notification: ' . $e->getMessage();
    }
}

// Handle create notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_notification'])) {
    try {
        $tenantId = $_POST['tenant_id'] ? (int)$_POST['tenant_id'] : null;
        $adminId = $_POST['admin_id'] ? (int)$_POST['admin_id'] : null;
        $type = $_POST['type'];
        $title = trim($_POST['title']);
        $message = trim($_POST['message']);
        
        $insertStmt = $pdo->prepare("INSERT INTO platform_notifications (tenant_id, admin_id, type, title, message) VALUES (?, ?, ?, ?, ?)");
        $insertStmt->execute([$tenantId, $adminId, $type, $title, $message]);
        
        $successMessage = 'Notification created successfully!';
    } catch (Exception $e) {
        $errorMessage = 'Error creating notification: ' . $e->getMessage();
    }
}

// Filters
$typeFilter = isset($_GET['type']) ? $_GET['type'] : '';
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query
$whereConditions = ['(admin_id = :admin_id OR admin_id IS NULL)'];
$params = [':admin_id' => $_SESSION['platform_admin_id']];

if ($typeFilter) {
    $whereConditions[] = "type = :type";
    $params[':type'] = $typeFilter;
}

if ($statusFilter === 'unread') {
    $whereConditions[] = "is_read = 0";
} elseif ($statusFilter === 'read') {
    $whereConditions[] = "is_read = 1";
}

$whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

// Get notifications
$query = "SELECT n.*, 
          t.company_name as tenant_name,
          CONCAT(pa.first_name, ' ', pa.last_name) as target_admin_name
          FROM platform_notifications n
          LEFT JOIN tenants t ON n.tenant_id = t.id
          LEFT JOIN platform_admins pa ON n.admin_id = pa.id
          $whereClause
          ORDER BY n.created_at DESC
          LIMIT 100";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$statsQuery = "SELECT 
    COUNT(*) as total_notifications,
    SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread_notifications,
    SUM(CASE WHEN is_read = 1 THEN 1 ELSE 0 END) as read_notifications,
    SUM(CASE WHEN type = 'system' THEN 1 ELSE 0 END) as system_notifications,
    SUM(CASE WHEN type = 'billing' THEN 1 ELSE 0 END) as billing_notifications,
    SUM(CASE WHEN type = 'storage' THEN 1 ELSE 0 END) as storage_notifications
    FROM platform_notifications
    WHERE (admin_id = :admin_id OR admin_id IS NULL)";

$statsStmt = $pdo->prepare($statsQuery);
$statsStmt->execute([':admin_id' => $_SESSION['platform_admin_id']]);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Get all tenants for notification creation
$tenantsQuery = "SELECT id, company_name FROM tenants ORDER BY company_name";
$tenants = $pdo->query($tenantsQuery)->fetchAll(PDO::FETCH_ASSOC);

// Get all admins for notification creation
$adminsQuery = "SELECT id, first_name, last_name FROM platform_admins ORDER BY first_name, last_name";
$admins = $pdo->query($adminsQuery)->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Notifications</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="<?php echo PLATFORM_ADMIN_URL; ?>">Dashboard</a></li>
                        <li class="breadcrumb-item active">Notifications</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <?php if ($successMessage): ?>
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <?php echo htmlspecialchars($successMessage); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($errorMessage): ?>
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <?php echo htmlspecialchars($errorMessage); ?>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="row">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?php echo number_format($stats['total_notifications'] ?? 0); ?></h3>
                            <p>Total Notifications</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-bell"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?php echo number_format($stats['unread_notifications'] ?? 0); ?></h3>
                            <p>Unread</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?php echo number_format($stats['read_notifications'] ?? 0); ?></h3>
                            <p>Read</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-envelope-open"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3><?php echo number_format($stats['system_notifications'] ?? 0); ?></h3>
                            <p>System Alerts</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Notifications List -->
                <div class="col-md-8">
                    <!-- Filters -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Filter Notifications</h3>
                        </div>
                        <div class="card-body">
                            <form method="GET" action="" class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Type</label>
                                        <select name="type" class="form-control" onchange="this.form.submit()">
                                            <option value="">All Types</option>
                                            <option value="system" <?php echo $typeFilter === 'system' ? 'selected' : ''; ?>>System</option>
                                            <option value="billing" <?php echo $typeFilter === 'billing' ? 'selected' : ''; ?>>Billing</option>
                                            <option value="storage" <?php echo $typeFilter === 'storage' ? 'selected' : ''; ?>>Storage</option>
                                            <option value="security" <?php echo $typeFilter === 'security' ? 'selected' : ''; ?>>Security</option>
                                            <option value="general" <?php echo $typeFilter === 'general' ? 'selected' : ''; ?>>General</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Status</label>
                                        <select name="status" class="form-control" onchange="this.form.submit()">
                                            <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All</option>
                                            <option value="unread" <?php echo $statusFilter === 'unread' ? 'selected' : ''; ?>>Unread</option>
                                            <option value="read" <?php echo $statusFilter === 'read' ? 'selected' : ''; ?>>Read</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <form method="POST" action="">
                                            <button type="submit" name="mark_all_read" class="btn btn-primary btn-block">
                                                <i class="fas fa-check-double"></i> Mark All as Read
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Notifications -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Your Notifications</h3>
                        </div>
                        <div class="card-body p-0">
                            <div class="list-group list-group-flush">
                                <?php if (count($notifications) > 0): ?>
                                    <?php foreach ($notifications as $notification): ?>
                                        <div class="list-group-item <?php echo $notification['is_read'] == 0 ? 'bg-light' : ''; ?>">
                                            <div class="row">
                                                <div class="col-md-10">
                                                    <div class="d-flex w-100 justify-content-between">
                                                        <h6 class="mb-1">
                                                            <?php
                                                            $typeIcons = [
                                                                'system' => 'fa-cog',
                                                                'billing' => 'fa-dollar-sign',
                                                                'storage' => 'fa-database',
                                                                'security' => 'fa-shield-alt',
                                                                'general' => 'fa-info-circle'
                                                            ];
                                                            $icon = $typeIcons[$notification['type']] ?? 'fa-bell';
                                                            
                                                            $typeColors = [
                                                                'system' => 'primary',
                                                                'billing' => 'success',
                                                                'storage' => 'warning',
                                                                'security' => 'danger',
                                                                'general' => 'info'
                                                            ];
                                                            $color = $typeColors[$notification['type']] ?? 'secondary';
                                                            ?>
                                                            <i class="fas <?php echo $icon; ?> text-<?php echo $color; ?>"></i>
                                                            <?php echo htmlspecialchars($notification['title']); ?>
                                                            <?php if ($notification['is_read'] == 0): ?>
                                                                <span class="badge badge-warning">New</span>
                                                            <?php endif; ?>
                                                        </h6>
                                                        <small class="text-muted"><?php echo date('M d, Y H:i', strtotime($notification['created_at'])); ?></small>
                                                    </div>
                                                    <p class="mb-1"><?php echo nl2br(htmlspecialchars($notification['message'])); ?></p>
                                                    <?php if ($notification['tenant_name']): ?>
                                                        <small class="text-muted">Tenant: <?php echo htmlspecialchars($notification['tenant_name']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="col-md-2 text-right">
                                                    <?php if ($notification['is_read'] == 0): ?>
                                                        <form method="POST" action="" style="display: inline;">
                                                            <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                                            <button type="submit" name="mark_read" class="btn btn-sm btn-success" title="Mark as read">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Delete this notification?');">
                                                        <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                                        <button type="submit" name="delete_notification" class="btn btn-sm btn-danger" title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="list-group-item text-center text-muted">
                                        <i class="fas fa-inbox fa-3x mb-3"></i>
                                        <p>No notifications found</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Create Notification -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Create Notification</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label>Type <span class="text-danger">*</span></label>
                                    <select name="type" class="form-control" required>
                                        <option value="system">System</option>
                                        <option value="billing">Billing</option>
                                        <option value="storage">Storage</option>
                                        <option value="security">Security</option>
                                        <option value="general">General</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Target Tenant</label>
                                    <select name="tenant_id" class="form-control">
                                        <option value="">All Tenants (Broadcast)</option>
                                        <?php foreach ($tenants as $tenant): ?>
                                            <option value="<?php echo $tenant['id']; ?>">
                                                <?php echo htmlspecialchars($tenant['company_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="form-text text-muted">Leave empty to broadcast to all</small>
                                </div>
                                
                                <div class="form-group">
                                    <label>Target Admin</label>
                                    <select name="admin_id" class="form-control">
                                        <option value="">All Admins</option>
                                        <?php foreach ($admins as $admin): ?>
                                            <option value="<?php echo $admin['id']; ?>">
                                                <?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="form-text text-muted">Leave empty for all admins</small>
                                </div>
                                
                                <div class="form-group">
                                    <label>Title <span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>Message <span class="text-danger">*</span></label>
                                    <textarea name="message" class="form-control" rows="4" required></textarea>
                                </div>
                                
                                <button type="submit" name="create_notification" class="btn btn-primary btn-block">
                                    <i class="fas fa-paper-plane"></i> Send Notification
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
