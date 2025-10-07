<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ePaper SaaS Platform Admin</title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.21/css/dataTables.bootstrap4.min.css">
    <!-- Bootstrap 4 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.0/css/bootstrap.min.css">
    <!-- AdminLTE -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/admin-lte/3.2.0/css/adminlte.min.css">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        .main-header .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .main-sidebar {
            background: #2c3e50;
        }
        
        .sidebar-dark-primary .nav-sidebar>.nav-item>.nav-link.active {
            background-color: #667eea;
            color: #fff;
        }
        
        .content-wrapper {
            background: #f8f9fa;
        }
        
        .small-box {
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .card {
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            border: none;
        }
        
        .btn {
            border-radius: 20px;
        }
        
        .badge {
            border-radius: 10px;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-dark">
        <!-- Left navbar links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button">
                    <i class="fas fa-bars"></i>
                </a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="<?php echo PLATFORM_ADMIN_URL; ?>" class="nav-link">Home</a>
            </li>
        </ul>

        <!-- Right navbar links -->
        <ul class="navbar-nav ml-auto">
            <!-- Notifications Dropdown Menu -->
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#">
                    <i class="far fa-bell"></i>
                    <span class="badge badge-warning navbar-badge">3</span>
                </a>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                    <span class="dropdown-item dropdown-header">3 Notifications</span>
                    <div class="dropdown-divider"></div>
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-envelope mr-2"></i> New tenant registration
                        <span class="float-right text-muted text-sm">3 mins</span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-users mr-2"></i> Storage limit reached
                        <span class="float-right text-muted text-sm">12 hours</span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-file mr-2"></i> Payment failed
                        <span class="float-right text-muted text-sm">2 days</span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="#" class="dropdown-item dropdown-footer">See All Notifications</a>
                </div>
            </li>
            
            <!-- User Account Menu -->
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#">
                    <i class="far fa-user"></i>
                    <span class="d-none d-md-inline">
                        <?php echo htmlspecialchars($_SESSION['platform_admin_name'] ?? 'Admin'); ?>
                    </span>
                </a>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                    <div class="dropdown-divider"></div>
                    <a href="<?php echo PLATFORM_ADMIN_URL; ?>profile.php" class="dropdown-item">
                        <i class="fas fa-user mr-2"></i> Profile
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="<?php echo PLATFORM_ADMIN_URL; ?>settings.php" class="dropdown-item">
                        <i class="fas fa-cog mr-2"></i> Settings
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="<?php echo PLATFORM_ADMIN_URL; ?>logout.php" class="dropdown-item">
                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                    </a>
                </div>
            </li>
        </ul>
    </nav>
    <!-- /.navbar -->

    <!-- Main Sidebar Container -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <!-- Brand Logo -->
        <a href="<?php echo PLATFORM_ADMIN_URL; ?>" class="brand-link">
            <i class="fas fa-newspaper brand-image"></i>
            <span class="brand-text font-weight-light">ePaper SaaS</span>
        </a>

        <!-- Sidebar -->
        <div class="sidebar">
            <!-- Sidebar user panel -->
            <div class="user-panel mt-3 pb-3 mb-3 d-flex">
                <div class="image">
                    <i class="fas fa-user-circle fa-2x text-white"></i>
                </div>
                <div class="info">
                    <a href="#" class="d-block text-white">
                        <?php echo htmlspecialchars($_SESSION['platform_admin_name'] ?? 'Platform Admin'); ?>
                    </a>
                    <small class="text-light">
                        <?php echo ucfirst($_SESSION['platform_admin_role'] ?? 'admin'); ?>
                    </small>
                </div>
            </div>

            <!-- Sidebar Menu -->
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                    <li class="nav-item">
                        <a href="<?php echo PLATFORM_ADMIN_URL; ?>" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-users"></i>
                            <p>
                                Customer Management
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>customers/" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>All Customers</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>customers/create.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Add Customer</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-tags"></i>
                            <p>
                                Subscription Plans
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>subscriptions/plans.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>All Plans</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>subscriptions/create.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Create Plan</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-credit-card"></i>
                            <p>
                                Payment Management
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>billing/analytics.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Payment Analytics</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>billing/transactions.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Transactions</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>subscriptions/" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Subscriptions</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-server"></i>
                            <p>
                                System Monitoring
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>monitoring/server.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Server Usage</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>monitoring/storage.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Storage Management</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-life-ring"></i>
                            <p>
                                Support Tickets
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>support/" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>All Tickets</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>support/open.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Open Tickets</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>support/in-progress.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>In Progress</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>support/resolved.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Resolved</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-chart-bar"></i>
                            <p>
                                Analytics & Reports
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>analytics/platform.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Platform Analytics</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>analytics/usage.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Usage Reports</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>analytics/performance.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Performance Metrics</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-cog"></i>
                            <p>
                                System Settings
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>settings/platform.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Platform Settings</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>settings/payment-gateways.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Payment Gateways</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>subscriptions/plans.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Subscription Plans</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>settings/email-templates.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Email Templates</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo PLATFORM_ADMIN_URL; ?>settings/admins.php" class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Platform Admins</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    
                    <li class="nav-item">
                        <a href="<?php echo PLATFORM_ADMIN_URL; ?>audit-logs.php" class="nav-link">
                            <i class="nav-icon fas fa-clipboard-list"></i>
                            <p>Audit Logs</p>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a href="<?php echo PLATFORM_ADMIN_URL; ?>notifications.php" class="nav-link">
                            <i class="nav-icon fas fa-bell"></i>
                            <p>Notifications</p>
                        </a>
                    </li>
                </ul>
            </nav>
            <!-- /.sidebar-menu -->
        </div>
        <!-- /.sidebar -->
    </aside>