<?php
session_start();

require_once __DIR__ . '/../../shared/config/platform_config.php';

// Check if admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: ' . PLATFORM_ADMIN_URL . 'login.php');
    exit;
}

require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';

// Get database connection
$dbManager = DatabaseManager::getInstance();
$pdo = $dbManager->getPlatformConnection();

// Get ticket ID
$ticketId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$ticketId) {
    header('Location: index.php');
    exit;
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $newStatus = $_POST['status'];
    $updateQuery = "UPDATE support_tickets SET status = :status";
    
    if ($newStatus === 'resolved' || $newStatus === 'closed') {
        $updateQuery .= ", resolved_at = NOW()";
    }
    
    $updateQuery .= " WHERE id = :ticket_id";
    
    $updateStmt = $pdo->prepare($updateQuery);
    $updateStmt->execute([
        ':status' => $newStatus,
        ':ticket_id' => $ticketId
    ]);
    
    header('Location: view.php?id=' . $ticketId . '&updated=1');
    exit;
}

// Handle assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_admin'])) {
    $adminId = $_POST['admin_id'] ? (int)$_POST['admin_id'] : null;
    
    $updateStmt = $pdo->prepare("UPDATE support_tickets SET assigned_admin_id = :admin_id WHERE id = :ticket_id");
    $updateStmt->execute([
        ':admin_id' => $adminId,
        ':ticket_id' => $ticketId
    ]);
    
    header('Location: view.php?id=' . $ticketId . '&assigned=1');
    exit;
}

// Handle priority update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_priority'])) {
    $newPriority = $_POST['priority'];
    
    $updateStmt = $pdo->prepare("UPDATE support_tickets SET priority = :priority WHERE id = :ticket_id");
    $updateStmt->execute([
        ':priority' => $newPriority,
        ':ticket_id' => $ticketId
    ]);
    
    header('Location: view.php?id=' . $ticketId . '&priority_updated=1');
    exit;
}

// Get ticket details
$query = "SELECT st.*, 
          t.company_name, t.subdomain, t.admin_email, t.admin_first_name, t.admin_last_name,
          CONCAT(pa.first_name, ' ', pa.last_name) as assigned_admin_name
          FROM support_tickets st
          LEFT JOIN tenants t ON st.tenant_id = t.id
          LEFT JOIN platform_admins pa ON st.assigned_admin_id = pa.id
          WHERE st.id = :ticket_id";

$stmt = $pdo->prepare($query);
$stmt->execute([':ticket_id' => $ticketId]);
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ticket) {
    header('Location: index.php');
    exit;
}

// Get all admins for assignment dropdown
$adminsQuery = "SELECT id, first_name, last_name, email FROM platform_admins ORDER BY first_name, last_name";
$adminsStmt = $pdo->query($adminsQuery);
$admins = $adminsStmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Ticket #<?php echo $ticket['id']; ?></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="<?php echo PLATFORM_ADMIN_URL; ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="index.php">Support Tickets</a></li>
                        <li class="breadcrumb-item active">Ticket #<?php echo $ticket['id']; ?></li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <?php if (isset($_GET['updated'])): ?>
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    Status updated successfully!
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['assigned'])): ?>
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    Ticket assigned successfully!
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['priority_updated'])): ?>
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    Priority updated successfully!
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- Ticket Details -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><?php echo htmlspecialchars($ticket['subject']); ?></h3>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <?php
                                $priorityClass = [
                                    'urgent' => 'danger',
                                    'high' => 'warning',
                                    'medium' => 'info',
                                    'low' => 'secondary'
                                ];
                                $statusClass = [
                                    'open' => 'warning',
                                    'in_progress' => 'primary',
                                    'waiting_customer' => 'info',
                                    'resolved' => 'success',
                                    'closed' => 'secondary'
                                ];
                                ?>
                                <span class="badge badge-<?php echo $priorityClass[$ticket['priority']] ?? 'secondary'; ?> mr-2">
                                    Priority: <?php echo ucfirst($ticket['priority']); ?>
                                </span>
                                <span class="badge badge-<?php echo $statusClass[$ticket['status']] ?? 'secondary'; ?>">
                                    Status: <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                                </span>
                            </div>
                            
                            <h5>Description:</h5>
                            <div class="p-3 bg-light rounded">
                                <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
                            </div>
                            
                            <hr>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Submitted:</strong> <?php echo date('M d, Y H:i', strtotime($ticket['created_at'])); ?></p>
                                    <p><strong>Last Updated:</strong> <?php echo date('M d, Y H:i', strtotime($ticket['updated_at'])); ?></p>
                                    <?php if ($ticket['resolved_at']): ?>
                                        <p><strong>Resolved:</strong> <?php echo date('M d, Y H:i', strtotime($ticket['resolved_at'])); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Tenant:</strong> 
                                        <a href="<?php echo PLATFORM_ADMIN_URL; ?>customers/details.php?id=<?php echo $ticket['tenant_id']; ?>">
                                            <?php echo htmlspecialchars($ticket['company_name']); ?>
                                        </a>
                                    </p>
                                    <p><strong>Subdomain:</strong> <?php echo htmlspecialchars($ticket['subdomain']); ?>.aumverse.local</p>
                                    <p><strong>Contact:</strong> <?php echo htmlspecialchars($ticket['admin_first_name'] . ' ' . $ticket['admin_last_name']); ?></p>
                                    <p><strong>Email:</strong> <a href="mailto:<?php echo htmlspecialchars($ticket['admin_email']); ?>"><?php echo htmlspecialchars($ticket['admin_email']); ?></a></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions Panel -->
                <div class="col-md-4">
                    <!-- Update Status -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Update Status</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status" class="form-control" required>
                                        <option value="open" <?php echo $ticket['status'] === 'open' ? 'selected' : ''; ?>>Open</option>
                                        <option value="in_progress" <?php echo $ticket['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                        <option value="waiting_customer" <?php echo $ticket['status'] === 'waiting_customer' ? 'selected' : ''; ?>>Waiting Customer</option>
                                        <option value="resolved" <?php echo $ticket['status'] === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                        <option value="closed" <?php echo $ticket['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                    </select>
                                </div>
                                <button type="submit" name="update_status" class="btn btn-primary btn-block">
                                    <i class="fas fa-save"></i> Update Status
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Update Priority -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Update Priority</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label>Priority</label>
                                    <select name="priority" class="form-control" required>
                                        <option value="urgent" <?php echo $ticket['priority'] === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                                        <option value="high" <?php echo $ticket['priority'] === 'high' ? 'selected' : ''; ?>>High</option>
                                        <option value="medium" <?php echo $ticket['priority'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                        <option value="low" <?php echo $ticket['priority'] === 'low' ? 'selected' : ''; ?>>Low</option>
                                    </select>
                                </div>
                                <button type="submit" name="update_priority" class="btn btn-warning btn-block">
                                    <i class="fas fa-flag"></i> Update Priority
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Assign Admin -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Assign to Admin</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label>Admin</label>
                                    <select name="admin_id" class="form-control">
                                        <option value="">Unassigned</option>
                                        <?php foreach ($admins as $admin): ?>
                                            <option value="<?php echo $admin['id']; ?>" 
                                                <?php echo $ticket['assigned_admin_id'] == $admin['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="submit" name="assign_admin" class="btn btn-info btn-block">
                                    <i class="fas fa-user-check"></i> Assign Admin
                                </button>
                            </form>
                            
                            <?php if ($ticket['assigned_admin_name']): ?>
                                <div class="mt-3">
                                    <small class="text-muted">Currently assigned to:</small><br>
                                    <strong><?php echo htmlspecialchars($ticket['assigned_admin_name']); ?></strong>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Quick Actions</h3>
                        </div>
                        <div class="card-body">
                            <a href="mailto:<?php echo htmlspecialchars($ticket['admin_email']); ?>?subject=Re: <?php echo urlencode($ticket['subject']); ?>" 
                               class="btn btn-secondary btn-block mb-2">
                                <i class="fas fa-envelope"></i> Email Customer
                            </a>
                            <a href="<?php echo PLATFORM_ADMIN_URL; ?>customers/details.php?id=<?php echo $ticket['tenant_id']; ?>" 
                               class="btn btn-secondary btn-block">
                                <i class="fas fa-building"></i> View Tenant Details
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
