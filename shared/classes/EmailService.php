<?php

class EmailService {
    private $smtpHost;
    private $smtpPort;
    private $smtpUsername;
    private $smtpPassword;
    private $fromEmail;
    private $fromName;
    
    public function __construct() {
        $this->smtpHost = SMTP_HOST;
        $this->smtpPort = SMTP_PORT;
        $this->smtpUsername = SMTP_USERNAME;
        $this->smtpPassword = SMTP_PASSWORD;
        $this->fromEmail = SMTP_FROM_EMAIL;
        $this->fromName = SMTP_FROM_NAME;
    }
    
    /**
     * Send welcome email with credentials to new tenant admin
     */
    public function sendTenantWelcomeEmail($tenantData, $credentials) {
        $subject = "Welcome to {$this->fromName} - Your Account is Ready!";
        
        $htmlContent = $this->getTenantWelcomeTemplate($tenantData, $credentials);
        $textContent = $this->getTenantWelcomeTextTemplate($tenantData, $credentials);
        
        return $this->sendEmail(
            $tenantData['admin_email'],
            $tenantData['admin_first_name'] . ' ' . $tenantData['admin_last_name'],
            $subject,
            $htmlContent,
            $textContent
        );
    }
    
    /**
     * Send plan upgrade/downgrade confirmation email
     */
    public function sendPlanChangeConfirmation($tenantData, $oldPlan, $newPlan, $effectiveDate) {
        $subject = "Plan Change Confirmation - {$tenantData['company_name']}";
        
        $htmlContent = $this->getPlanChangeTemplate($tenantData, $oldPlan, $newPlan, $effectiveDate);
        $textContent = $this->getPlanChangeTextTemplate($tenantData, $oldPlan, $newPlan, $effectiveDate);
        
        return $this->sendEmail(
            $tenantData['admin_email'],
            $tenantData['admin_first_name'] . ' ' . $tenantData['admin_last_name'],
            $subject,
            $htmlContent,
            $textContent
        );
    }
    
    /**
     * Send storage limit warning email
     */
    public function sendStorageWarningEmail($tenantData, $usagePercent) {
        $subject = "Storage Usage Warning - {$tenantData['company_name']}";
        
        $htmlContent = $this->getStorageWarningTemplate($tenantData, $usagePercent);
        $textContent = $this->getStorageWarningTextTemplate($tenantData, $usagePercent);
        
        return $this->sendEmail(
            $tenantData['admin_email'],
            $tenantData['admin_first_name'] . ' ' . $tenantData['admin_last_name'],
            $subject,
            $htmlContent,
            $textContent
        );
    }
    
    /**
     * Send generic email
     */
    public function sendEmail($toEmail, $toName, $subject, $htmlContent, $textContent = null) {
        try {
            // For now, we'll use PHP's mail() function
            // In production, you'd want to use a proper email service like PHPMailer or SwiftMailer
            
            $headers = [
                'From: ' . $this->fromName . ' <' . $this->fromEmail . '>',
                'Reply-To: ' . $this->fromEmail,
                'X-Mailer: PHP/' . phpversion(),
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8'
            ];
            
            $success = mail($toEmail, $subject, $htmlContent, implode("\r\n", $headers));
            
            // Log email attempt
            $this->logEmailAttempt($toEmail, $subject, $success);
            
            return $success;
            
        } catch (Exception $e) {
            error_log("Email sending failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Log email attempts for tracking
     */
    private function logEmailAttempt($toEmail, $subject, $success) {
        global $pdo;
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO email_logs (to_email, subject, status, sent_at) 
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$toEmail, $subject, $success ? 'sent' : 'failed']);
        } catch (Exception $e) {
            error_log("Failed to log email attempt: " . $e->getMessage());
        }
    }
    
    /**
     * Get welcome email HTML template
     */
    private function getTenantWelcomeTemplate($tenantData, $credentials) {
        $adminUrl = "http://{$tenantData['subdomain']}.aumverse.local/epaper-saas/ePaper/admin";
        $publicUrl = "http://{$tenantData['subdomain']}.aumverse.local/epaper-saas/ePaper";
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <title>Welcome to {$this->fromName}</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #007bff; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f8f9fa; }
                .credentials { background: white; padding: 15px; border-radius: 5px; margin: 15px 0; }
                .button { background: #28a745; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 10px 0; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Welcome to {$this->fromName}!</h1>
                    <p>Your ePaper platform is ready</p>
                </div>
                
                <div class='content'>
                    <h2>Hello {$tenantData['admin_first_name']}!</h2>
                    
                    <p>Congratulations! Your ePaper platform for <strong>{$tenantData['company_name']}</strong> has been successfully created.</p>
                    
                    <div class='credentials'>
                        <h3>Your Admin Login Credentials:</h3>
                        <p><strong>Admin URL:</strong> <a href='{$adminUrl}'>{$adminUrl}</a></p>
                        <p><strong>Email:</strong> {$credentials['email']}</p>
                        <p><strong>Password:</strong> {$credentials['password']}</p>
                        <p><strong>Public URL:</strong> <a href='{$publicUrl}'>{$publicUrl}</a></p>
                    </div>
                    
                    <p><strong>Important:</strong> Please change your password after your first login for security.</p>
                    
                    <div style='text-align: center;'>
                        <a href='{$adminUrl}' class='button'>Access Your Admin Panel</a>
                    </div>
                    
                    <h3>What's Next?</h3>
                    <ul>
                        <li>Log into your admin panel</li>
                        <li>Customize your publication settings</li>
                        <li>Create your first categories</li>
                        <li>Upload your content</li>
                        <li>Configure your publication's appearance</li>
                    </ul>
                    
                    <p>If you need help getting started, our support team is here to assist you.</p>
                </div>
                
                <div class='footer'>
                    <p>This email was sent from {$this->fromName}. If you have any questions, please contact our support team.</p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Get welcome email text template
     */
    private function getTenantWelcomeTextTemplate($tenantData, $credentials) {
        $adminUrl = "http://{$tenantData['subdomain']}.aumverse.local/epaper-saas/ePaper/admin";
        $publicUrl = "http://{$tenantData['subdomain']}.aumverse.local/epaper-saas/ePaper";
        
        return "
Welcome to {$this->fromName}!

Hello {$tenantData['admin_first_name']}!

Congratulations! Your ePaper platform for {$tenantData['company_name']} has been successfully created.

Your Admin Login Credentials:
- Admin URL: {$adminUrl}
- Email: {$credentials['email']}
- Password: {$credentials['password']}
- Public URL: {$publicUrl}

IMPORTANT: Please change your password after your first login for security.

What's Next?
1. Log into your admin panel
2. Customize your publication settings
3. Create your first categories
4. Upload your content
5. Configure your publication's appearance

If you need help getting started, our support team is here to assist you.

This email was sent from {$this->fromName}. If you have any questions, please contact our support team.
        ";
    }
    
    /**
     * Get plan change email template
     */
    private function getPlanChangeTemplate($tenantData, $oldPlan, $newPlan, $effectiveDate) {
        $isUpgrade = $newPlan['price'] > $oldPlan['price'];
        $changeType = $isUpgrade ? 'Upgrade' : 'Downgrade';
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <title>Plan {$changeType} Confirmation</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: " . ($isUpgrade ? '#28a745' : '#ffc107') . "; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f8f9fa; }
                .plan-comparison { background: white; padding: 15px; border-radius: 5px; margin: 15px 0; }
                .button { background: #007bff; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 10px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Plan {$changeType} Confirmed!</h1>
                    <p>{$tenantData['company_name']}</p>
                </div>
                
                <div class='content'>
                    <h2>Hello {$tenantData['admin_first_name']}!</h2>
                    
                    <p>Your plan {$changeType} has been successfully processed.</p>
                    
                    <div class='plan-comparison'>
                        <h3>Plan Change Details:</h3>
                        <p><strong>Previous Plan:</strong> {$oldPlan['name']} (\${$oldPlan['price']}/month)</p>
                        <p><strong>New Plan:</strong> {$newPlan['name']} (\${$newPlan['price']}/month)</p>
                        <p><strong>Effective Date:</strong> {$effectiveDate}</p>
                        <p><strong>Storage Limit:</strong> {$newPlan['storage_limit_gb']} GB</p>
                        <p><strong>Max Users:</strong> {$newPlan['max_users']}</p>
                    </div>
                    
                    " . ($isUpgrade ? 
                    "<p><strong>Great news!</strong> Your enhanced features are now available in your admin panel.</p>" :
                    "<p><strong>Note:</strong> Your plan features have been adjusted. Please review your current usage to ensure compatibility.</p>"
                    ) . "
                    
                    <div style='text-align: center;'>
                        <a href='http://{$tenantData['subdomain']}.aumverse.local/epaper-saas/ePaper/admin' class='button'>Access Your Admin Panel</a>
                    </div>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Get plan change text template
     */
    private function getPlanChangeTextTemplate($tenantData, $oldPlan, $newPlan, $effectiveDate) {
        $isUpgrade = $newPlan['price'] > $oldPlan['price'];
        $changeType = $isUpgrade ? 'Upgrade' : 'Downgrade';
        
        return "
Plan {$changeType} Confirmed!

Hello {$tenantData['admin_first_name']}!

Your plan {$changeType} for {$tenantData['company_name']} has been successfully processed.

Plan Change Details:
- Previous Plan: {$oldPlan['name']} (\${$oldPlan['price']}/month)
- New Plan: {$newPlan['name']} (\${$newPlan['price']}/month)  
- Effective Date: {$effectiveDate}
- Storage Limit: {$newPlan['storage_limit_gb']} GB
- Max Users: {$newPlan['max_users']}

" . ($isUpgrade ? 
"Great news! Your enhanced features are now available in your admin panel." :
"Note: Your plan features have been adjusted. Please review your current usage to ensure compatibility."
) . "

Access your admin panel: http://{$tenantData['subdomain']}.aumverse.local/epaper-saas/ePaper/admin
        ";
    }
    
    /**
     * Get storage warning template
     */
    private function getStorageWarningTemplate($tenantData, $usagePercent) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <title>Storage Usage Warning</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #dc3545; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f8f9fa; }
                .warning { background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 15px 0; }
                .button { background: #007bff; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 10px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Storage Usage Warning</h1>
                    <p>{$tenantData['company_name']}</p>
                </div>
                
                <div class='content'>
                    <h2>Hello {$tenantData['admin_first_name']}!</h2>
                    
                    <div class='warning'>
                        <h3>⚠️ Storage Usage Alert</h3>
                        <p>Your current storage usage is at <strong>{$usagePercent}%</strong> of your plan limit.</p>
                        <p>Consider upgrading your plan or managing your content to avoid service interruption.</p>
                    </div>
                    
                    <h3>What can you do?</h3>
                    <ul>
                        <li>Upgrade to a higher plan for more storage</li>
                        <li>Delete unused files and old content</li>
                        <li>Compress images to reduce file sizes</li>
                        <li>Archive old editions to free up space</li>
                    </ul>
                    
                    <div style='text-align: center;'>
                        <a href='http://{$tenantData['subdomain']}.aumverse.local/epaper-saas/ePaper/admin' class='button'>Manage Your Storage</a>
                    </div>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Get storage warning text template
     */
    private function getStorageWarningTextTemplate($tenantData, $usagePercent) {
        return "
Storage Usage Warning - {$tenantData['company_name']}

Hello {$tenantData['admin_first_name']}!

Your current storage usage is at {$usagePercent}% of your plan limit.

Consider upgrading your plan or managing your content to avoid service interruption.

What can you do?
1. Upgrade to a higher plan for more storage
2. Delete unused files and old content  
3. Compress images to reduce file sizes
4. Archive old editions to free up space

Manage your storage: http://{$tenantData['subdomain']}.aumverse.local/epaper-saas/ePaper/admin
        ";
    }
    
    /**
     * Send subscription cancellation email
     */
    public function sendSubscriptionCancellationEmail($emailData) {
        $subject = "Subscription Cancellation Confirmation - {$emailData['company_name']}";
        
        $htmlContent = $this->getSubscriptionCancellationTemplate($emailData);
        $textContent = $this->getSubscriptionCancellationTextTemplate($emailData);
        
        return $this->sendEmail(
            $emailData['admin_email'],
            $emailData['admin_first_name'],
            $subject,
            $htmlContent,
            $textContent
        );
    }
    
    /**
     * Get subscription cancellation HTML template
     */
    private function getSubscriptionCancellationTemplate($emailData) {
        $isImmediate = $emailData['cancellation_type'] === 'immediate';
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <title>Subscription Cancelled</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #ffc107; color: #333; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f8f9fa; }
                .info-box { background: white; border-left: 4px solid #ffc107; padding: 15px; margin: 15px 0; }
                .button { background: #007bff; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 10px 0; }
                .footer { background: #343a40; color: white; padding: 15px; text-align: center; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Subscription Cancelled</h1>
                    <p>{$emailData['company_name']}</p>
                </div>
                
                <div class='content'>
                    <h2>Hello {$emailData['admin_first_name']},</h2>
                    
                    <p>We're writing to confirm that your subscription has been cancelled as requested.</p>
                    
                    <div class='info-box'>
                        <h3>Cancellation Details</h3>
                        <p><strong>Plan:</strong> " . ucfirst($emailData['plan']) . "</p>
                        <p><strong>Cancellation Type:</strong> " . ($isImmediate ? 'Immediate' : 'End of Billing Period') . "</p>
                        " . (!$isImmediate ? "<p><strong>Access Until:</strong> {$emailData['period_end']}</p>" : "<p><strong>Access Ends:</strong> Immediately</p>") . "
                        " . (!empty($emailData['reason']) ? "<p><strong>Reason:</strong> {$emailData['reason']}</p>" : "") . "
                    </div>
                    
                    " . ($isImmediate ? 
                        "<p>Your access has been <strong>suspended immediately</strong>. You will no longer be able to log in to your admin panel.</p>" :
                        "<p>Your subscription will remain <strong>active until {$emailData['period_end']}</strong>. You can continue using all features until then.</p>"
                    ) . "
                    
                    <h3>What happens next?</h3>
                    <ul>
                        <li>No further charges will be made to your account</li>
                        <li>Your data will be retained for 30 days</li>
                        <li>You can reactivate your subscription at any time during this period</li>
                        <li>After 30 days, your account and data will be permanently deleted</li>
                    </ul>
                    
                    <h3>Want to come back?</h3>
                    <p>We'd love to have you back! Contact our support team anytime to reactivate your account.</p>
                    
                    <div style='text-align: center;'>
                        <a href='mailto:{$this->fromEmail}' class='button'>Contact Support</a>
                    </div>
                    
                    <p style='margin-top: 20px;'><em>We're sorry to see you go. If there's anything we could have done better, please let us know.</em></p>
                </div>
                
                <div class='footer'>
                    <p>© " . date('Y') . " {$this->fromName}. All rights reserved.</p>
                    <p>This is an automated message. Please do not reply directly to this email.</p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Get subscription cancellation text template
     */
    private function getSubscriptionCancellationTextTemplate($emailData) {
        $isImmediate = $emailData['cancellation_type'] === 'immediate';
        
        return "
Subscription Cancellation Confirmation
{$emailData['company_name']}

Hello {$emailData['admin_first_name']},

We're writing to confirm that your subscription has been cancelled as requested.

CANCELLATION DETAILS
Plan: " . ucfirst($emailData['plan']) . "
Cancellation Type: " . ($isImmediate ? 'Immediate' : 'End of Billing Period') . "
" . (!$isImmediate ? "Access Until: {$emailData['period_end']}" : "Access Ends: Immediately") . "
" . (!empty($emailData['reason']) ? "Reason: {$emailData['reason']}" : "") . "

" . ($isImmediate ? 
    "Your access has been suspended immediately. You will no longer be able to log in to your admin panel." :
    "Your subscription will remain active until {$emailData['period_end']}. You can continue using all features until then."
) . "

WHAT HAPPENS NEXT?
- No further charges will be made to your account
- Your data will be retained for 30 days
- You can reactivate your subscription at any time during this period
- After 30 days, your account and data will be permanently deleted

WANT TO COME BACK?
We'd love to have you back! Contact our support team anytime to reactivate your account.

Contact Support: {$this->fromEmail}

We're sorry to see you go. If there's anything we could have done better, please let us know.

---
© " . date('Y') . " {$this->fromName}. All rights reserved.
This is an automated message. Please do not reply directly to this email.
        ";
    }
    
    /**
     * Send tenant deletion notification email
     */
    public function sendTenantDeletionEmail($emailData) {
        $subject = "Account Deletion Confirmation - {$emailData['company_name']}";
        
        $htmlContent = $this->getTenantDeletionTemplate($emailData);
        $textContent = $this->getTenantDeletionTextTemplate($emailData);
        
        return $this->sendEmail(
            $emailData['admin_email'],
            $emailData['admin_first_name'],
            $subject,
            $htmlContent,
            $textContent
        );
    }
    
    /**
     * Get tenant deletion HTML template
     */
    private function getTenantDeletionTemplate($emailData) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <title>Account Deleted</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #dc3545; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f8f9fa; }
                .warning-box { background: #fff3cd; border: 2px solid #ffc107; padding: 15px; margin: 15px 0; border-radius: 5px; }
                .button { background: #28a745; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 10px 0; }
                .footer { background: #343a40; color: white; padding: 15px; text-align: center; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Account Deletion Complete</h1>
                    <p>{$emailData['company_name']}</p>
                </div>
                
                <div class='content'>
                    <h2>Hello {$emailData['admin_first_name']},</h2>
                    
                    <p>This email confirms that your account has been <strong>permanently deleted</strong> from our system.</p>
                    
                    <div class='warning-box'>
                        <h3>⚠️ Important Information</h3>
                        <p><strong>Company:</strong> {$emailData['company_name']}</p>
                        <p><strong>Subdomain:</strong> {$emailData['subdomain']}</p>
                        <p><strong>Deleted On:</strong> {$emailData['deleted_at']}</p>
                        <p><strong>Status:</strong> All data permanently removed</p>
                    </div>
                    
                    <h3>What has been deleted:</h3>
                    <ul>
                        <li>✓ Your account and subscription records</li>
                        <li>✓ All uploaded content (editions, images, clips)</li>
                        <li>✓ User accounts and permissions</li>
                        <li>✓ Database and all stored data</li>
                        <li>✓ Payment and billing history</li>
                        <li>✓ All configuration and settings</li>
                    </ul>
                    
                    <div class='warning-box'>
                        <p><strong>⚠️ This action cannot be undone.</strong></p>
                        <p>Your data has been permanently removed from our servers and cannot be recovered.</p>
                    </div>
                    
                    <h3>Want to start fresh?</h3>
                    <p>If you'd like to use our service again in the future, you can create a new account anytime. Note that this will be a completely new account with no connection to your previous data.</p>
                    
                    <div style='text-align: center;'>
                        <a href='http://aumverse.local/signup.php' class='button'>Create New Account</a>
                    </div>
                    
                    <p style='margin-top: 20px;'><em>Thank you for using our service. We're sorry to see you go!</em></p>
                </div>
                
                <div class='footer'>
                    <p>© " . date('Y') . " {$this->fromName}. All rights reserved.</p>
                    <p>This is an automated message. Please do not reply directly to this email.</p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Get tenant deletion text template
     */
    private function getTenantDeletionTextTemplate($emailData) {
        return "
Account Deletion Complete
{$emailData['company_name']}

Hello {$emailData['admin_first_name']},

This email confirms that your account has been PERMANENTLY DELETED from our system.

DELETION DETAILS
Company: {$emailData['company_name']}
Subdomain: {$emailData['subdomain']}
Deleted On: {$emailData['deleted_at']}
Status: All data permanently removed

WHAT HAS BEEN DELETED:
✓ Your account and subscription records
✓ All uploaded content (editions, images, clips)
✓ User accounts and permissions
✓ Database and all stored data
✓ Payment and billing history
✓ All configuration and settings

⚠️ WARNING: This action cannot be undone.
Your data has been permanently removed from our servers and cannot be recovered.

WANT TO START FRESH?
If you'd like to use our service again in the future, you can create a new account anytime. Note that this will be a completely new account with no connection to your previous data.

Create New Account: http://aumverse.local/signup.php

Thank you for using our service. We're sorry to see you go!

---
© " . date('Y') . " {$this->fromName}. All rights reserved.
This is an automated message. Please do not reply directly to this email.
        ";
    }
}

?>