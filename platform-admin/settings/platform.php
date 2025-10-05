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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        foreach ($_POST['settings'] as $key => $value) {
            // Get current setting to check type
            $stmt = $pdo->prepare("SELECT setting_type FROM platform_settings WHERE setting_key = ?");
            $stmt->execute([$key]);
            $setting = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($setting) {
                // Convert value based on type
                $finalValue = $value;
                if ($setting['setting_type'] === 'boolean') {
                    $finalValue = $value ? '1' : '0';
                } elseif ($setting['setting_type'] === 'integer') {
                    $finalValue = (int)$value;
                }
                
                // Update setting
                $updateStmt = $pdo->prepare("UPDATE platform_settings SET setting_value = ? WHERE setting_key = ?");
                $updateStmt->execute([$finalValue, $key]);
            }
        }
        
        $successMessage = 'Settings updated successfully!';
    } catch (Exception $e) {
        $errorMessage = 'Error updating settings: ' . $e->getMessage();
    }
}

// Get all settings grouped by category
$settingsQuery = "SELECT * FROM platform_settings ORDER BY setting_key";
$settings = $pdo->query($settingsQuery)->fetchAll(PDO::FETCH_ASSOC);

// Organize settings by category
$settingsByCategory = [
    'General' => [],
    'Email' => [],
    'Payment' => [],
    'Security' => [],
    'Other' => []
];

foreach ($settings as $setting) {
    $key = $setting['setting_key'];
    if (strpos($key, 'email_') === 0) {
        $settingsByCategory['Email'][] = $setting;
    } elseif (strpos($key, 'payment_') === 0 || strpos($key, 'stripe_') === 0 || strpos($key, 'paypal_') === 0) {
        $settingsByCategory['Payment'][] = $setting;
    } elseif (strpos($key, 'security_') === 0 || strpos($key, 'session_') === 0) {
        $settingsByCategory['Security'][] = $setting;
    } elseif (strpos($key, 'site_') === 0 || strpos($key, 'app_') === 0 || strpos($key, 'platform_') === 0) {
        $settingsByCategory['General'][] = $setting;
    } else {
        $settingsByCategory['Other'][] = $setting;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Platform Settings</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="<?php echo PLATFORM_ADMIN_URL; ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="#">Settings</a></li>
                        <li class="breadcrumb-item active">Platform Settings</li>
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

            <form method="POST" action="">
                <?php foreach ($settingsByCategory as $category => $categorySettings): ?>
                    <?php if (count($categorySettings) > 0): ?>
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title"><?php echo $category; ?> Settings</h3>
                            </div>
                            <div class="card-body">
                                <?php foreach ($categorySettings as $setting): ?>
                                    <div class="form-group row">
                                        <label class="col-sm-4 col-form-label">
                                            <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $setting['setting_key']))); ?>
                                            <?php if ($setting['description']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($setting['description']); ?></small>
                                            <?php endif; ?>
                                        </label>
                                        <div class="col-sm-8">
                                            <?php if ($setting['setting_type'] === 'boolean'): ?>
                                                <div class="custom-control custom-switch">
                                                    <input type="checkbox" 
                                                           class="custom-control-input" 
                                                           id="<?php echo $setting['setting_key']; ?>"
                                                           name="settings[<?php echo $setting['setting_key']; ?>]"
                                                           value="1"
                                                           <?php echo $setting['setting_value'] == '1' ? 'checked' : ''; ?>>
                                                    <label class="custom-control-label" for="<?php echo $setting['setting_key']; ?>">
                                                        <?php echo $setting['setting_value'] == '1' ? 'Enabled' : 'Disabled'; ?>
                                                    </label>
                                                </div>
                                            <?php elseif ($setting['setting_type'] === 'integer'): ?>
                                                <input type="number" 
                                                       class="form-control" 
                                                       name="settings[<?php echo $setting['setting_key']; ?>]"
                                                       value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                            <?php elseif ($setting['setting_type'] === 'json'): ?>
                                                <textarea class="form-control" 
                                                          name="settings[<?php echo $setting['setting_key']; ?>]"
                                                          rows="4"><?php echo htmlspecialchars($setting['setting_value']); ?></textarea>
                                            <?php else: ?>
                                                <input type="text" 
                                                       class="form-control" 
                                                       name="settings[<?php echo $setting['setting_key']; ?>]"
                                                       value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>

                <div class="card">
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Settings
                        </button>
                        <a href="<?php echo PLATFORM_ADMIN_URL; ?>" class="btn btn-default">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
