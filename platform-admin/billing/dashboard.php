<?php
/**
 * Platform Admin - Billing Dashboard
 * Central hub for billing and financial analytics
 */

session_start();

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/DatabaseManager.php';

// Check if platform admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: ../login.php');
    exit;
}

// Get database connection
$dbManager = DatabaseManager::getInstance();
$pdo = $dbManager->getPlatformConnection();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-dollar-sign"></i> Billing & Analytics</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Billing</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            
            <!-- Quick Action Buttons -->
            <div class="row mb-3">
                <div class="col-md-12">
                    <a href="transactions.php" class="btn btn-primary mr-2">
                        <i class="fas fa-receipt"></i> View Transactions
                    </a>
                    <a href="analytics.php" class="btn btn-success">
                        <i class="fas fa-chart-line"></i> View Analytics
                    </a>
                </div>
            </div>

            <!-- Feature Cards -->
            <div class="row mb-4">
                <div class="col-md-6 col-sm-12">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-chart-line fa-2x text-primary mb-2"></i>
                            <h5>Payment Analytics</h5>
                            <p class="text-muted">Revenue and payment insights</p>
                            <a href="analytics.php" class="btn btn-outline-primary">View Analytics</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-sm-12">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-receipt fa-2x text-success mb-2"></i>
                            <h5>Payment Transactions</h5>
                            <p class="text-muted">Transaction history and details</p>
                            <a href="transactions.php" class="btn btn-outline-success">View Transactions</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Revenue Overview -->
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-chart-bar"></i> Revenue Overview</h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted">Access detailed billing analytics and transaction management from the buttons above.</p>
                            <div class="row">
                                <div class="col-md-6">
                                    <a href="analytics.php" class="btn btn-block btn-outline-primary">
                                        <i class="fas fa-chart-line"></i> View Analytics
                                    </a>
                                </div>
                                <div class="col-md-6">
                                    <a href="transactions.php" class="btn btn-block btn-outline-success">
                                        <i class="fas fa-receipt"></i> View Transactions
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- /.content -->
</div>
<!-- /.content-wrapper -->

<?php require_once __DIR__ . '/../includes/footer.php'; ?>