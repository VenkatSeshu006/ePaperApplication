<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ePaper SaaS - URL Path Verification</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { padding: 20px; background: #f8f9fa; }
        .test-card { margin-bottom: 20px; }
        .status-pending { color: #6c757d; }
        .status-success { color: #28a745; }
        .status-error { color: #dc3545; }
        .config-display { background: #fff; padding: 15px; border-radius: 5px; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="mb-4">
            <i class="fas fa-check-circle text-primary"></i>
            ePaper SaaS - URL Configuration Verification
        </h1>

        <?php
        // Load platform configuration
        require_once __DIR__ . '/shared/config/platform_config.php';
        ?>

        <!-- Configuration Display -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5><i class="fas fa-cog"></i> Current Configuration</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6><i class="fas fa-server"></i> Platform URLs</h6>
                        <div class="config-display">
                            <strong>PLATFORM_BASE_URL:</strong><br>
                            <code><?php echo PLATFORM_BASE_URL; ?></code>
                        </div>
                        <div class="config-display">
                            <strong>PLATFORM_ADMIN_URL:</strong><br>
                            <code><?php echo PLATFORM_ADMIN_URL; ?></code>
                        </div>
                        <div class="config-display">
                            <strong>TENANT_BASE_URL:</strong><br>
                            <code><?php echo TENANT_BASE_URL; ?></code>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h6><i class="fas fa-folder"></i> File Paths</h6>
                        <div class="config-display">
                            <strong>ROOT_PATH:</strong><br>
                            <code><?php echo ROOT_PATH; ?></code>
                        </div>
                        <div class="config-display">
                            <strong>PLATFORM_ADMIN_PATH:</strong><br>
                            <code><?php echo PLATFORM_ADMIN_PATH; ?></code>
                        </div>
                        <div class="config-display">
                            <strong>TENANT_TEMPLATE_PATH:</strong><br>
                            <code><?php echo TENANT_TEMPLATE_PATH; ?></code>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- URL Tests -->
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h5><i class="fas fa-link"></i> URL Tests</h5>
            </div>
            <div class="card-body">
                <div id="test-results">
                    <p class="text-muted">Click "Run Tests" to verify all URLs...</p>
                </div>
                <button class="btn btn-primary" onclick="runTests()">
                    <i class="fas fa-play"></i> Run Tests
                </button>
            </div>
        </div>

        <!-- Path Validation -->
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5><i class="fas fa-check-double"></i> Path Validation</h5>
            </div>
            <div class="card-body">
                <?php
                $validations = [
                    'URLs have /epaper-saas/ removed' => !strpos(PLATFORM_BASE_URL, '/epaper-saas/'),
                    'PLATFORM_BASE_URL matches server' => PLATFORM_BASE_URL === 'http://aumverse.local/',
                    'TENANT_BASE_URL pattern correct' => TENANT_BASE_URL === 'http://{subdomain}.aumverse.local/',
                    'ROOT_PATH exists' => file_exists(ROOT_PATH),
                    'Platform admin path exists' => file_exists(PLATFORM_ADMIN_PATH),
                    'ePaper template exists' => file_exists(TENANT_TEMPLATE_PATH),
                ];

                foreach ($validations as $check => $passed) {
                    $icon = $passed ? '<i class="fas fa-check-circle text-success"></i>' : '<i class="fas fa-times-circle text-danger"></i>';
                    $status = $passed ? 'text-success' : 'text-danger';
                    echo "<div class='mb-2 {$status}'>{$icon} {$check}</div>";
                }
                ?>
            </div>
        </div>

        <!-- Important Files Check -->
        <div class="card mb-4">
            <div class="card-header bg-warning text-dark">
                <h5><i class="fas fa-file-code"></i> Critical Files</h5>
            </div>
            <div class="card-body">
                <?php
                $criticalFiles = [
                    'index.php' => ROOT_PATH . 'index.php',
                    'signup.php' => ROOT_PATH . 'signup.php',
                    'Platform Admin Index' => PLATFORM_ADMIN_PATH . 'index.php',
                    'Platform Admin Login' => PLATFORM_ADMIN_PATH . 'login.php',
                    'ePaper Config' => TENANT_TEMPLATE_PATH . 'config.php',
                    'ePaper Admin Index' => TENANT_TEMPLATE_PATH . 'admin/index.php',
                    'Platform Config' => ROOT_PATH . 'shared/config/platform_config.php',
                    'Database Manager' => ROOT_PATH . 'shared/classes/DatabaseManager.php',
                    'URL Helper' => ROOT_PATH . 'shared/utils/URLHelper.php',
                ];

                echo "<div class='row'>";
                foreach ($criticalFiles as $name => $path) {
                    $exists = file_exists($path);
                    $icon = $exists ? '<i class="fas fa-check-circle text-success"></i>' : '<i class="fas fa-times-circle text-danger"></i>';
                    $status = $exists ? 'text-success' : 'text-danger';
                    echo "<div class='col-md-6 mb-2'>";
                    echo "<span class='{$status}'>{$icon} <strong>{$name}</strong></span><br>";
                    echo "<small class='text-muted'>" . htmlspecialchars($path) . "</small>";
                    echo "</div>";
                }
                echo "</div>";
                ?>
            </div>
        </div>

        <!-- Server Info -->
        <div class="card">
            <div class="card-header bg-secondary text-white">
                <h5><i class="fas fa-info-circle"></i> Server Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <strong>Server Name:</strong><br>
                        <?php echo $_SERVER['SERVER_NAME']; ?>
                    </div>
                    <div class="col-md-4">
                        <strong>Document Root:</strong><br>
                        <?php echo $_SERVER['DOCUMENT_ROOT']; ?>
                    </div>
                    <div class="col-md-4">
                        <strong>HTTP Host:</strong><br>
                        <?php echo $_SERVER['HTTP_HOST']; ?>
                    </div>
                </div>
                <hr>
                <div class="row mt-3">
                    <div class="col-md-4">
                        <strong>PHP Version:</strong><br>
                        <?php echo phpversion(); ?>
                    </div>
                    <div class="col-md-4">
                        <strong>Environment:</strong><br>
                        <?php echo ENVIRONMENT; ?>
                    </div>
                    <div class="col-md-4">
                        <strong>Current URL:</strong><br>
                        <?php echo 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function runTests() {
            const testUrls = [
                { name: 'Platform Home', url: 'http://aumverse.local/' },
                { name: 'Platform Index', url: 'http://aumverse.local/index.php' },
                { name: 'Signup Page', url: 'http://aumverse.local/signup.php' },
                { name: 'Platform Admin Login', url: 'http://aumverse.local/platform-admin/login.php' },
                { name: 'Platform Admin Dashboard', url: 'http://aumverse.local/platform-admin/' },
                { name: 'Analytics Page', url: 'http://aumverse.local/platform-admin/billing/analytics.php' },
                { name: 'ePaper Public', url: 'http://aumverse.local/ePaper/public/' },
                { name: 'ePaper Admin', url: 'http://aumverse.local/ePaper/admin/' }
            ];

            const resultsDiv = document.getElementById('test-results');
            resultsDiv.innerHTML = '<h6>Testing URLs...</h6>';

            let html = '<div class="list-group">';
            let completedTests = 0;

            testUrls.forEach((test, index) => {
                html += `<div class="list-group-item" id="test-${index}">
                    <i class="fas fa-spinner fa-spin status-pending"></i>
                    <strong>${test.name}:</strong> 
                    <a href="${test.url}" target="_blank">${test.url}</a>
                    <span id="status-${index}" class="float-end">Testing...</span>
                </div>`;
            });
            html += '</div>';
            resultsDiv.innerHTML = html;

            testUrls.forEach((test, index) => {
                fetch(test.url, { method: 'HEAD' })
                    .then(response => {
                        const statusSpan = document.getElementById(`status-${index}`);
                        const testDiv = document.getElementById(`test-${index}`);
                        const icon = testDiv.querySelector('i');
                        
                        if (response.ok) {
                            icon.className = 'fas fa-check-circle status-success';
                            statusSpan.innerHTML = `<span class="badge bg-success">OK (${response.status})</span>`;
                        } else {
                            icon.className = 'fas fa-times-circle status-error';
                            statusSpan.innerHTML = `<span class="badge bg-danger">Error ${response.status}</span>`;
                        }
                    })
                    .catch(error => {
                        const statusSpan = document.getElementById(`status-${index}`);
                        const testDiv = document.getElementById(`test-${index}`);
                        const icon = testDiv.querySelector('i');
                        
                        icon.className = 'fas fa-exclamation-circle status-error';
                        statusSpan.innerHTML = `<span class="badge bg-danger">Failed</span>`;
                    })
                    .finally(() => {
                        completedTests++;
                        if (completedTests === testUrls.length) {
                            resultsDiv.insertAdjacentHTML('beforeend', 
                                '<div class="alert alert-info mt-3"><i class="fas fa-info-circle"></i> All tests completed!</div>');
                        }
                    });
            });
        }
    </script>
</body>
</html>
