<?php
/**
 * Platform Admin - Monitoring Dashboard
 * Central hub for system monitoring and health checks
 */

require_once __DIR__ . '/../../shared/config/platform_config.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1><i class="fas fa-tachometer-alt"></i> System Monitoring</h1>
                <div>
                    <a href="server.php" class="btn btn-primary">
                        <i class="fas fa-server"></i> Server Status
                    </a>
                    <a href="storage.php" class="btn btn-outline-primary">
                        <i class="fas fa-hdd"></i> Storage Monitor
                    </a>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-6 col-sm-12">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-server fa-2x text-primary mb-2"></i>
                            <h5>Server Monitoring</h5>
                            <p class="text-muted">System health and performance</p>
                            <a href="server.php" class="btn btn-outline-primary">View Server Status</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-sm-12">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-hdd fa-2x text-warning mb-2"></i>
                            <h5>Storage Monitoring</h5>
                            <p class="text-muted">Disk usage and tenant storage</p>
                            <a href="storage.php" class="btn btn-outline-warning">View Storage Status</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- System Status Overview -->
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-chart-area"></i> System Overview</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="text-center">
                                        <div class="text-success">
                                            <i class="fas fa-check-circle fa-2x"></i>
                                        </div>
                                        <h6 class="mt-2">System Status</h6>
                                        <small class="text-muted">Online</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center">
                                        <div class="text-info">
                                            <i class="fas fa-database fa-2x"></i>
                                        </div>
                                        <h6 class="mt-2">Database</h6>
                                        <small class="text-muted">Connected</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center">
                                        <div class="text-warning">
                                            <i class="fas fa-hdd fa-2x"></i>
                                        </div>
                                        <h6 class="mt-2">Storage</h6>
                                        <small class="text-muted">Monitoring</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center">
                                        <div class="text-primary">
                                            <i class="fas fa-users fa-2x"></i>
                                        </div>
                                        <h6 class="mt-2">Active Tenants</h6>
                                        <small class="text-muted">Tracked</small>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <a href="server.php" class="btn btn-block btn-outline-primary">
                                        <i class="fas fa-server"></i> Detailed Server Monitoring
                                    </a>
                                </div>
                                <div class="col-md-6">
                                    <a href="storage.php" class="btn btn-block btn-outline-warning">
                                        <i class="fas fa-hdd"></i> Detailed Storage Monitoring
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>