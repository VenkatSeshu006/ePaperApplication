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

$successMessage = '';
$errorMessage = '';

// Handle admin creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_admin'])) {
    try {
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $firstName = trim($_POST['first_name']);
        $lastName = trim($_POST['last_name']);
        $role = $_POST['role'];
        
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email address');
        }
        
        // Check if email already exists
        $checkStmt = $pdo->prepare("SELECT id FROM platform_admins WHERE email = ?");
        $checkStmt->execute([$email]);
        if ($checkStmt->fetch()) {
            throw new Exception('Email already exists');
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert admin
        $insertStmt = $pdo->prepare("INSERT INTO platform_admins (email, password, first_name, last_name, role, status) VALUES (?, ?, ?, ?, ?, 'active')");
        $insertStmt->execute([$email, $hashedPassword, $firstName, $lastName, $role]);
        
        $successMessage = 'Admin created successfully!';
    } catch (Exception $e) {
        $errorMessage = 'Error creating admin: ' . $e->getMessage();
    }
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    try {
        $adminId = (int)$_POST['admin_id'];
        $status = $_POST['status'];
        
        $updateStmt = $pdo->prepare("UPDATE platform_admins SET status = ? WHERE id = ?");
        $updateStmt->execute([$status, $adminId]);
        
        $successMessage = 'Admin status updated successfully!';
    } catch (Exception $e) {
        $errorMessage = 'Error updating status: ' . $e->getMessage();
    }
}

// Handle admin deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_admin'])) {
    try {
        $adminId = (int)$_POST['admin_id'];
        
        // Don't allow deleting yourself
        if ($adminId == $_SESSION['platform_admin_id']) {
            throw new Exception('Cannot delete your own account');
        }
        
        $deleteStmt = $pdo->prepare("DELETE FROM platform_admins WHERE id = ?");
        $deleteStmt->execute([$adminId]);
        
        $successMessage = 'Admin deleted successfully!';
    } catch (Exception $e) {
        $errorMessage = 'Error deleting admin: ' . $e->getMessage();
    }
}

// Get all admins
$adminsQuery = "SELECT * FROM platform_admins ORDER BY created_at DESC";
$admins = $pdo->query($adminsQuery)->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Platform Admins</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="<?php echo PLATFORM_ADMIN_URL; ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="#">Settings</a></li>
                        <li class="breadcrumb-item active">Platform Admins</li>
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

            <!-- Create Admin Form -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Create New Admin</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>First Name <span class="text-danger">*</span></label>
                                    <input type="text" name="first_name" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Last Name <span class="text-danger">*</span></label>
                                    <input type="text" name="last_name" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Password <span class="text-danger">*</span></label>
                                    <input type="password" name="password" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Role <span class="text-danger">*</span></label>
                                    <select name="role" class="form-control" required>
                                        <option value="admin">Admin</option>
                                        <option value="support">Support</option>
                                        <option value="super_admin">Super Admin</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <button type="submit" name="create_admin" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Create Admin
                        </button>
                    </form>
                </div>
            </div>

            <!-- Admins List -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">All Platform Admins</h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Last Login</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($admins as $admin): ?>
                                <tr>
                                    <td>#<?php echo $admin['id']; ?></td>
                                    <td><?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                    <td>
                                        <?php
                                        $roleClass = [
                                            'super_admin' => 'danger',
                                            'admin' => 'primary',
                                            'support' => 'info'
                                        ];
                                        $class = $roleClass[$admin['role']] ?? 'secondary';
                                        ?>
                                        <span class="badge badge-<?php echo $class; ?>">
                                            <?php echo ucwords(str_replace('_', ' ', $admin['role'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $admin['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($admin['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo $admin['last_login_at'] ? date('M d, Y H:i', strtotime($admin['last_login_at'])) : 'Never'; ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($admin['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <!-- Status Toggle -->
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="hidden" name="admin_id" value="<?php echo $admin['id']; ?>">
                                                <input type="hidden" name="status" value="<?php echo $admin['status'] === 'active' ? 'inactive' : 'active'; ?>">
                                                <button type="submit" name="update_status" 
                                                        class="btn btn-sm btn-<?php echo $admin['status'] === 'active' ? 'warning' : 'success'; ?>"
                                                        title="<?php echo $admin['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>">
                                                    <i class="fas fa-<?php echo $admin['status'] === 'active' ? 'ban' : 'check'; ?>"></i>
                                                </button>
                                            </form>
                                            
                                            <!-- Delete Button -->
                                            <?php if ($admin['id'] != $_SESSION['platform_admin_id']): ?>
                                                <form method="POST" action="" style="display: inline;" 
                                                      onsubmit="return confirm('Are you sure you want to delete this admin?');">
                                                    <input type="hidden" name="admin_id" value="<?php echo $admin['id']; ?>">
                                                    <button type="submit" name="delete_admin" class="btn btn-sm btn-danger" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-secondary" disabled title="Cannot delete yourself">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
