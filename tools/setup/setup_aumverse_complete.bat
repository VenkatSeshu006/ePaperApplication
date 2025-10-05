@echo off
echo ================================================================
echo        ePaper SaaS - Aumverse Domain Setup (Windows)
echo ================================================================
echo.

REM Check if running as administrator
net session >nul 2>&1
if %errorLevel% neq 0 (
    echo ❌ ERROR: This script must be run as Administrator!
    echo.
    echo Right-click on Command Prompt and select "Run as administrator"
    echo Then navigate to this directory and run the script again.
    echo.
    pause
    exit /b 1
)

echo ✅ Running with Administrator privileges
echo.

echo [1/5] Creating backup of hosts file...
set "backup_file=C:\Windows\System32\drivers\etc\hosts.backup.%date:~10,4%%date:~4,2%%date:~7,2%"
copy "C:\Windows\System32\drivers\etc\hosts" "%backup_file%" >nul
echo ✅ Backup created: %backup_file%

echo.
echo [2/5] Adding aumverse.local entries to hosts file...
echo. >> "C:\Windows\System32\drivers\etc\hosts"
echo # ePaper SaaS - Aumverse Local Domain >> "C:\Windows\System32\drivers\etc\hosts"
echo 127.0.0.1    aumverse.local >> "C:\Windows\System32\drivers\etc\hosts"
echo 127.0.0.1    demo.aumverse.local >> "C:\Windows\System32\drivers\etc\hosts"
echo 127.0.0.1    test.aumverse.local >> "C:\Windows\System32\drivers\etc\hosts"
echo 127.0.0.1    client1.aumverse.local >> "C:\Windows\System32\drivers\etc\hosts"
echo 127.0.0.1    client2.aumverse.local >> "C:\Windows\System32\drivers\etc\hosts"
echo ✅ Hosts file updated

echo.
echo [3/5] Backing up Apache virtual hosts configuration...
if exist "C:\xampp\apache\conf\extra\httpd-vhosts.conf" (
    copy "C:\xampp\apache\conf\extra\httpd-vhosts.conf" "C:\xampp\apache\conf\extra\httpd-vhosts.conf.backup" >nul
    echo ✅ Apache vhosts config backed up
) else (
    echo ⚠️  Apache vhosts config file not found, will create new one
)

echo.
echo [4/5] Adding virtual host configuration for aumverse.local...
echo. >> "C:\xampp\apache\conf\extra\httpd-vhosts.conf"
echo # ePaper SaaS - Aumverse Virtual Hosts >> "C:\xampp\apache\conf\extra\httpd-vhosts.conf"
type "apache_vhost.conf" >> "C:\xampp\apache\conf\extra\httpd-vhosts.conf"
echo ✅ Virtual host configuration added

echo.
echo [5/5] Restarting Apache...
net stop Apache2.4 >nul 2>&1
timeout /t 2 /nobreak >nul
net start Apache2.4 >nul 2>&1

if %errorLevel% equ 0 (
    echo ✅ Apache restarted successfully
) else (
    echo ⚠️  Apache restart may have failed. Please check XAMPP Control Panel
)

echo.
echo ================================================================
echo                    Setup Complete! 🎉
echo ================================================================
echo.
echo Your ePaper SaaS platform is now available at:
echo.
echo 🌐 Main Platform:     http://aumverse.local/epaper-saas/
echo 📝 Signup Page:       http://aumverse.local/epaper-saas/signup.php?plan=basic
echo 🔧 Admin Panel:       http://aumverse.local/epaper-saas/platform-admin/
echo 🧪 URL Test:          http://aumverse.local/epaper-saas/tools/verification/verify_aumverse_urls.php
echo.
echo Tenant URLs will follow this pattern:
echo 👥 Demo Tenant:       http://demo.aumverse.local/epaper-saas/
echo 👥 Test Tenant:       http://test.aumverse.local/epaper-saas/
echo 👥 Custom Tenant:     http://[subdomain].aumverse.local/epaper-saas/
echo.
echo Next Steps:
echo 1. Open your web browser
echo 2. Visit http://aumverse.local/epaper-saas/
echo 3. Try creating a new tenant through the signup process
echo 4. Test the tenant subdomain access
echo.
echo If you encounter issues:
echo - Check XAMPP Control Panel (Apache should be running)
echo - Verify hosts file entries were added correctly
echo - Run the URL verification test for detailed diagnostics
echo.
pause