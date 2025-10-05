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

// Email template types
$templateTypes = [
    'welcome' => 'Welcome Email',
    'subscription_activated' => 'Subscription Activated',
    'subscription_expiring' => 'Subscription Expiring',
    'subscription_expired' => 'Subscription Expired',
    'subscription_renewed' => 'Subscription Renewed',
    'payment_received' => 'Payment Received',
    'payment_failed' => 'Payment Failed',
    'password_reset' => 'Password Reset',
    'support_ticket_created' => 'Support Ticket Created',
    'support_ticket_updated' => 'Support Ticket Updated',
    'support_ticket_resolved' => 'Support Ticket Resolved'
];

// Handle template update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_template'])) {
    try {
        $templateType = $_POST['template_type'];
        $subject = trim($_POST['subject']);
        $body = $_POST['body'];
        
        // Store as JSON in platform_settings
        $templateData = json_encode([
            'subject' => $subject,
            'body' => $body
        ]);
        
        $settingKey = 'email_template_' . $templateType;
        
        // Check if template setting exists
        $checkStmt = $pdo->prepare("SELECT id FROM platform_settings WHERE setting_key = ?");
        $checkStmt->execute([$settingKey]);
        
        if ($checkStmt->fetch()) {
            // Update existing
            $updateStmt = $pdo->prepare("UPDATE platform_settings SET setting_value = ?, setting_type = 'json' WHERE setting_key = ?");
            $updateStmt->execute([$templateData, $settingKey]);
        } else {
            // Create new
            $insertStmt = $pdo->prepare("INSERT INTO platform_settings (setting_key, setting_value, setting_type, description) VALUES (?, ?, 'json', ?)");
            $insertStmt->execute([$settingKey, $templateData, 'Email template for ' . $templateType]);
        }
        
        $successMessage = 'Email template updated successfully!';
    } catch (Exception $e) {
        $errorMessage = 'Error updating template: ' . $e->getMessage();
    }
}

// Get selected template
$selectedTemplate = isset($_GET['template']) ? $_GET['template'] : 'welcome';

// Get template from platform_settings
$settingKey = 'email_template_' . $selectedTemplate;
$templateQuery = "SELECT setting_value FROM platform_settings WHERE setting_key = ?";
$templateStmt = $pdo->prepare($templateQuery);
$templateStmt->execute([$settingKey]);
$templateRow = $templateStmt->fetch(PDO::FETCH_ASSOC);

$template = null;
if ($templateRow && $templateRow['setting_value']) {
    $templateData = json_decode($templateRow['setting_value'], true);
    if ($templateData) {
        $template = [
            'template_type' => $selectedTemplate,
            'subject' => $templateData['subject'] ?? '',
            'body' => $templateData['body'] ?? ''
        ];
    }
}

// Default templates if not in database
$defaultTemplates = [
    'welcome' => [
        'subject' => 'Welcome to {platform_name}!',
        'body' => "Hi {tenant_name},\n\nWelcome to {platform_name}! Your account has been successfully created.\n\nYou can access your dashboard at: {tenant_url}\n\nBest regards,\n{platform_name} Team"
    ],
    'subscription_activated' => [
        'subject' => 'Your Subscription is Now Active',
        'body' => "Hi {tenant_name},\n\nYour {plan_name} subscription has been activated!\n\nPlan Details:\n- Storage: {storage_limit} GB\n- Billing Cycle: {billing_cycle}\n\nThank you for choosing {platform_name}!\n\nBest regards,\n{platform_name} Team"
    ],
    'payment_received' => [
        'subject' => 'Payment Received - Invoice #{invoice_number}',
        'body' => "Hi {tenant_name},\n\nWe have received your payment of {amount} {currency}.\n\nInvoice: #{invoice_number}\nPayment Method: {payment_method}\nDate: {payment_date}\n\nThank you for your payment!\n\nBest regards,\n{platform_name} Team"
    ]
];

// Use default if not in database
if (!$template) {
    $template = [
        'template_type' => $selectedTemplate,
        'subject' => $defaultTemplates[$selectedTemplate]['subject'] ?? 'Email Subject',
        'body' => $defaultTemplates[$selectedTemplate]['body'] ?? 'Email body content...'
    ];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Email Templates</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="<?php echo PLATFORM_ADMIN_URL; ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="#">Settings</a></li>
                        <li class="breadcrumb-item active">Email Templates</li>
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

            <div class="row">
                <!-- Template Selector -->
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Select Template</h3>
                        </div>
                        <div class="card-body p-0">
                            <ul class="nav nav-pills flex-column">
                                <?php foreach ($templateTypes as $type => $label): ?>
                                    <li class="nav-item">
                                        <a href="?template=<?php echo $type; ?>" 
                                           class="nav-link <?php echo $selectedTemplate === $type ? 'active' : ''; ?>">
                                            <i class="far fa-envelope"></i> <?php echo $label; ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>

                    <!-- Available Variables -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Available Variables</h3>
                        </div>
                        <div class="card-body">
                            <small class="text-muted">
                                <p><strong>Common:</strong></p>
                                <ul class="pl-3">
                                    <li>{platform_name}</li>
                                    <li>{tenant_name}</li>
                                    <li>{tenant_url}</li>
                                    <li>{admin_email}</li>
                                </ul>
                                <p><strong>Subscription:</strong></p>
                                <ul class="pl-3">
                                    <li>{plan_name}</li>
                                    <li>{storage_limit}</li>
                                    <li>{billing_cycle}</li>
                                    <li>{expiry_date}</li>
                                </ul>
                                <p><strong>Payment:</strong></p>
                                <ul class="pl-3">
                                    <li>{amount}</li>
                                    <li>{currency}</li>
                                    <li>{invoice_number}</li>
                                    <li>{payment_method}</li>
                                    <li>{payment_date}</li>
                                </ul>
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Template Editor -->
                <div class="col-md-9">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Edit Template: <?php echo $templateTypes[$selectedTemplate]; ?></h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <input type="hidden" name="template_type" value="<?php echo $selectedTemplate; ?>">
                                
                                <div class="form-group">
                                    <label>Email Subject <span class="text-danger">*</span></label>
                                    <input type="text" 
                                           name="subject" 
                                           class="form-control" 
                                           value="<?php echo htmlspecialchars($template['subject']); ?>" 
                                           required>
                                    <small class="form-text text-muted">
                                        You can use variables like {platform_name}, {tenant_name}, etc.
                                    </small>
                                </div>
                                
                                <div class="form-group">
                                    <label>Email Body <span class="text-danger">*</span></label>
                                    <textarea name="body" 
                                              class="form-control" 
                                              rows="15" 
                                              required><?php echo htmlspecialchars($template['body']); ?></textarea>
                                    <small class="form-text text-muted">
                                        Use plain text or HTML. Variables will be replaced when the email is sent.
                                    </small>
                                </div>
                                
                                <button type="submit" name="update_template" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Template
                                </button>
                                <button type="button" class="btn btn-secondary" onclick="sendTestEmail()">
                                    <i class="fas fa-paper-plane"></i> Send Test Email
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
function sendTestEmail() {
    alert('Test email functionality coming soon! This will send a test email to your registered email address.');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
