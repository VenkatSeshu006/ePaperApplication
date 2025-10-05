<?php
session_start();

require_once __DIR__ . '/../shared/config/platform_config.php';
require_once __DIR__ . '/../shared/classes/DatabaseManager.php';

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (!empty($email) && !empty($password)) {
        $dbManager = DatabaseManager::getInstance();
        $platformConn = $dbManager->getPlatformConnection();
        
        $stmt = $platformConn->prepare("
            SELECT id, email, password, first_name, last_name, role, status 
            FROM platform_admins 
            WHERE email = ? AND status = 'active'
        ");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        
        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['platform_admin_id'] = $admin['id'];
            $_SESSION['platform_admin_email'] = $admin['email'];
            $_SESSION['platform_admin_name'] = $admin['first_name'] . ' ' . $admin['last_name'];
            $_SESSION['platform_admin_role'] = $admin['role'];
            
            // Update last login
            $updateStmt = $platformConn->prepare("UPDATE platform_admins SET last_login_at = NOW() WHERE id = ?");
            $updateStmt->execute([$admin['id']]);
            
            header('Location: ' . PLATFORM_ADMIN_URL . 'index.php');
            exit;
        } else {
            $error_message = 'Invalid email or password';
        }
    } else {
        $error_message = 'Please enter both email and password';
    }
}

// If already logged in, redirect to dashboard
if (isset($_SESSION['platform_admin_id'])) {
    header('Location: ' . PLATFORM_ADMIN_URL . 'index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Platform Admin Login | ePaper SaaS</title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Bootstrap 4 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.0/css/bootstrap.min.css">
    <!-- AdminLTE -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/admin-lte/3.2.0/css/adminlte.min.css">
    
    <style>
        .login-page {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .login-box {
            width: 400px;
        }
        
        .card {
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border: none;
            border-radius: 15px;
        }
        
        .card-header {
            background: transparent;
            border-bottom: none;
            text-align: center;
            padding: 2rem 1rem 1rem;
        }
        
        .login-logo {
            font-size: 2.5rem;
            font-weight: 300;
            color: #495057;
            margin-bottom: 0;
        }
        
        .card-body {
            padding: 2rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 600;
        }
        
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .form-control {
            border-radius: 25px;
            padding: 15px 20px;
            border: 1px solid #e0e0e0;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .input-group-text {
            background: transparent;
            border: 1px solid #e0e0e0;
            border-right: none;
            border-radius: 25px 0 0 25px;
        }
        
        .input-group .form-control {
            border-left: none;
            border-radius: 0 25px 25px 0;
        }
    </style>
</head>
<body class="hold-transition login-page">
<div class="login-box">
    <div class="card card-outline">
        <div class="card-header">
            <h1 class="login-logo">
                <i class="fas fa-newspaper text-primary"></i><br>
                <span style="font-size: 1.5rem;">ePaper SaaS</span><br>
                <small style="font-size: 0.9rem; color: #6c757d;">Platform Administration</small>
            </h1>
        </div>
        <div class="card-body">
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="close" data-dismiss="alert">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <?php endif; ?>

            <form method="post">
                <div class="input-group mb-3">
                    <div class="input-group-prepend">
                        <span class="input-group-text">
                            <i class="fas fa-envelope"></i>
                        </span>
                    </div>
                    <input type="email" name="email" class="form-control" placeholder="Email Address" 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>
                
                <div class="input-group mb-4">
                    <div class="input-group-prepend">
                        <span class="input-group-text">
                            <i class="fas fa-lock"></i>
                        </span>
                    </div>
                    <input type="password" name="password" class="form-control" placeholder="Password" required>
                </div>
                
                <div class="row">
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-sign-in-alt mr-2"></i>
                            Sign In to Platform
                        </button>
                    </div>
                </div>
            </form>
            
            <div class="text-center mt-4">
                <small class="text-muted">
                    <i class="fas fa-shield-alt mr-1"></i>
                    Secure Platform Administration Access
                </small>
            </div>
        </div>
    </div>
    
    <div class="text-center mt-3">
        <small class="text-white-50">
            ePaper SaaS Platform &copy; <?php echo date('Y'); ?> | Version 1.0
        </small>
    </div>
</div>

<!-- jQuery -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.0/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/admin-lte/3.2.0/js/adminlte.min.js"></script>
</body>
</html>