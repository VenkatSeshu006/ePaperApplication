@echo off
REM ePaper SaaS - Aumverse Local Domain Setup Script
REM Run this script as Administrator

echo Setting up Aumverse local domain for ePaper SaaS...
echo.

REM Check if running as administrator
net session >nul 2>&1
if %errorLevel% neq 0 (
    echo ERROR: This script must be run as Administrator!
    echo Right-click on Command Prompt and select "Run as administrator"
    pause
    exit /b 1
)

echo [1/4] Backing up hosts file...
copy "C:\Windows\System32\drivers\etc\hosts" "C:\Windows\System32\drivers\etc\hosts.backup.%date:~10,4%%date:~4,2%%date:~7,2%"

echo [2/4] Adding aumverse.local to hosts file...
echo. >> "C:\Windows\System32\drivers\etc\hosts"
echo # ePaper SaaS - Aumverse Local Domain >> "C:\Windows\System32\drivers\etc\hosts"
echo 127.0.0.1    aumverse.local >> "C:\Windows\System32\drivers\etc\hosts"
echo 127.0.0.1    *.aumverse.local >> "C:\Windows\System32\drivers\etc\hosts"
echo 127.0.0.1    demo.aumverse.local >> "C:\Windows\System32\drivers\etc\hosts"
echo 127.0.0.1    test.aumverse.local >> "C:\Windows\System32\drivers\etc\hosts"

echo [3/4] Adding virtual host configuration...
type "apache_vhost.conf" >> "C:\xampp\apache\conf\extra\httpd-vhosts.conf"

echo [4/4] Restarting Apache...
net stop Apache2.4
net start Apache2.4

echo.
echo ========================================
echo Setup Complete!
echo ========================================
echo Main site: http://aumverse.local/epaper-saas
echo Admin panel: http://aumverse.local/epaper-saas/platform-admin
echo.
echo Test tenant URLs:
echo http://demo.aumverse.local/epaper-saas
echo http://test.aumverse.local/epaper-saas
echo.
echo Press any key to continue...
pause >nul