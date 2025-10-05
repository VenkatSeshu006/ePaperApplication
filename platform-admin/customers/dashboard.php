<?php
/**
 * Platform Admin - Customers Dashboard
 * Central hub for customer/tenant management
 */

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1><i class="fas fa-users"></i> Customer Management</h1>
                <a href="create.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add New Customer
                </a>
            </div>

            <div class="row mb-4">
                <div class="col-md-3 col-sm-6">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-users fa-2x text-primary mb-2"></i>
                            <h5>View All Customers</h5>
                            <p class="text-muted">Manage existing tenants</p>
                            <a href="index.php" class="btn btn-outline-primary">View Customers</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 col-sm-6">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-plus fa-2x text-success mb-2"></i>
                            <h5>Create Customer</h5>
                            <p class="text-muted">Add new tenant</p>
                            <a href="create.php" class="btn btn-outline-success">Create New</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 col-sm-6">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-chart-bar fa-2x text-info mb-2"></i>
                            <h5>Customer Details</h5>
                            <p class="text-muted">View detailed info</p>
                            <a href="details.php" class="btn btn-outline-info">View Details</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 col-sm-6">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-hdd fa-2x text-warning mb-2"></i>
                            <h5>Storage Management</h5>
                            <p class="text-muted">Monitor usage</p>
                            <a href="storage.php" class="btn btn-outline-warning">View Storage</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Include the actual customer management content -->
            <div class="row">
                <div class="col-md-12">
                    <?php include 'index.php'; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>