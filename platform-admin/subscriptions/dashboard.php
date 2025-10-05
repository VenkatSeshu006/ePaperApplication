<?php
/**
 * Platform Admin - Subscriptions Dashboard
 * Central hub for subscription and plan management
 */
session_start();

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../../shared/classes/SubscriptionPlanManager.php';

// Check if platform admin is logged in
if (!isset($_SESSION['platform_admin_id'])) {
    header('Location: ../login.php');
    exit;
}

$planManager = new SubscriptionPlanManager();

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1><i class="fas fa-credit-card"></i> Subscription Management</h1>
                <div>
                    <a href="create.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> New Plan
                    </a>
                    <a href="plans.php" class="btn btn-outline-primary">
                        <i class="fas fa-list"></i> View All Plans
                    </a>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-3 col-sm-6">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-list fa-2x text-primary mb-2"></i>
                            <h5>All Subscriptions</h5>
                            <p class="text-muted">View active subscriptions</p>
                            <a href="index.php" class="btn btn-outline-primary">View Subscriptions</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 col-sm-6">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-layer-group fa-2x text-success mb-2"></i>
                            <h5>Subscription Plans</h5>
                            <p class="text-muted">Manage pricing plans</p>
                            <a href="plans.php" class="btn btn-outline-success">Manage Plans</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 col-sm-6">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-plus fa-2x text-info mb-2"></i>
                            <h5>Create Plan</h5>
                            <p class="text-muted">Add new pricing plan</p>
                            <a href="plans/create.php" class="btn btn-outline-info">Create Plan</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 col-sm-6">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-edit fa-2x text-warning mb-2"></i>
                            <h5>Edit Plans</h5>
                            <p class="text-muted">Modify existing plans</p>
                            <a href="plans/edit.php" class="btn btn-outline-warning">Edit Plans</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Include the actual subscription management content -->
            <div class="row">
                <div class="col-md-12">
                    <?php include 'index.php'; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>