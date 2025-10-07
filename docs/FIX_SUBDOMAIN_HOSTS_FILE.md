# Fix Tenant Subdomain Access - Add to Hosts File

## Problem
Accessing `http://amrutha.aumverse.local/` doesn't work because Windows doesn't know how to resolve this domain name.

## Why This Happens
- Windows hosts file **does NOT support wildcard domains** like `*.aumverse.local`
- Each subdomain must be added explicitly
- Your current hosts file has `*.aumverse.local` which doesn't work in Windows

## Solution: Add Subdomain to Hosts File

### Method 1: Automatic (PowerShell Script)

**Step 1**: Open PowerShell **AS ADMINISTRATOR**
- Press `Windows Key`
- Type `PowerShell`
- Right-click "Windows PowerShell"
- Select "Run as administrator"

**Step 2**: Navigate to the tools directory
```powershell
cd C:\xampp\htdocs\epaper-saas\tools\setup
```

**Step 3**: Run the script
```powershell
.\add_tenant_to_hosts.ps1
```

**Step 4**: Flush DNS and restart browser
```powershell
ipconfig /flushdns
```
Then restart your browser.

---

### Method 2: Manual Edit

**Step 1**: Open Notepad **AS ADMINISTRATOR**
- Press `Windows Key`
- Type `Notepad`
- Right-click "Notepad"
- Select "Run as administrator"

**Step 2**: Open hosts file
- In Notepad: File → Open
- Navigate to: `C:\Windows\System32\drivers\etc\`
- Change file filter to "All Files (*.*)"
- Open the file named `hosts` (no extension)

**Step 3**: Add this line at the end:
```
127.0.0.1    amrutha.aumverse.local
```

**Step 4**: Save and close

**Step 5**: Flush DNS cache
- Open Command Prompt or PowerShell
- Run: `ipconfig /flushdns`

**Step 6**: Restart your browser

---

## Current Hosts File Issue

### ❌ This DOESN'T work in Windows:
```
127.0.0.1    *.aumverse.local
```
Windows hosts file doesn't support wildcards!

### ✅ This WORKS:
```
127.0.0.1    aumverse.local
127.0.0.1    amrutha.aumverse.local
127.0.0.1    demo.aumverse.local
127.0.0.1    test.aumverse.local
```
Each subdomain must be listed explicitly.

---

## Expected Hosts File Format

Your `C:\Windows\System32\drivers\etc\hosts` file should look like this:

```
# Copyright (c) 1993-2009 Microsoft Corp.
#
# This is a sample HOSTS file used by Microsoft TCP/IP for Windows.
#
# localhost name resolution is handled within DNS itself.
#       127.0.0.1       localhost
#       ::1             localhost

# ePaper SaaS - Aumverse Local Domain
127.0.0.1    aumverse.local
127.0.0.1    amrutha.aumverse.local
127.0.0.1    demo.aumverse.local
127.0.0.1    test.aumverse.local

# Add more tenant subdomains as needed:
# 127.0.0.1    newscompany.aumverse.local
# 127.0.0.1    dailypaper.aumverse.local
```

---

## Verification

After adding the entry and flushing DNS, test in your browser:

### ✅ These should now work:
- `http://aumverse.local/` - Main platform site
- `http://amrutha.aumverse.local/` - Tenant public viewer
- `http://amrutha.aumverse.local/admin/` - Tenant admin panel

### Test from command line:
```powershell
# Ping test
ping amrutha.aumverse.local

# Should return:
# Pinging amrutha.aumverse.local [127.0.0.1] with 32 bytes of data:
# Reply from 127.0.0.1: bytes=32 time<1ms TTL=128
```

---

## For Future Tenants

**Every time you create a new tenant**, you need to:

1. Add the subdomain to hosts file:
   ```
   127.0.0.1    [subdomain].aumverse.local
   ```

2. Flush DNS:
   ```powershell
   ipconfig /flushdns
   ```

3. Restart browser (or use incognito/private mode)

---

## Alternative: Use DNS Server (Advanced)

Instead of manually adding each subdomain, you could set up a local DNS server like:
- **Acrylic DNS Proxy** (free, Windows)
- **dnsmasq** (if using WSL/Linux)

These support wildcard domains and automatically resolve all `*.aumverse.local` subdomains.

### Using Acrylic DNS Proxy (Recommended for Windows):

1. Download from: http://mayakron.altervista.org/support/acrylic/Home.htm
2. Install and configure
3. Add wildcard rule in Acrylic configuration:
   ```
   *.aumverse.local=127.0.0.1
   ```
4. Set Windows DNS to `127.0.0.1`

This way, all tenant subdomains work automatically without editing hosts file!

---

## Troubleshooting

### Issue: "This site can't be reached"
**Solution**: 
- Check hosts file has the entry
- Flush DNS: `ipconfig /flushdns`
- Restart browser
- Try incognito/private mode
- Check Apache is running (XAMPP Control Panel)

### Issue: Shows main site instead of tenant
**Solution**:
- Check Apache virtual host configuration
- Verify VirtualHost in `C:\xampp\apache\conf\extra\httpd-vhosts.conf`
- Restart Apache

### Issue: 404 Not Found
**Solution**:
- Check tenant directory exists: `C:\xampp\htdocs\epaper-saas\tenants\amrutha\`
- Verify index.php files exist in admin/ and public/ folders
- Check file permissions

---

## Quick Reference

### Add new tenant subdomain:
```powershell
# As Administrator
Add-Content C:\Windows\System32\drivers\etc\hosts "127.0.0.1    [subdomain].aumverse.local"
ipconfig /flushdns
```

### View current entries:
```powershell
Get-Content C:\Windows\System32\drivers\etc\hosts | Select-String "aumverse"
```

### Remove entry:
Open hosts file as admin and delete the line.

---

**Status**: Waiting for you to add subdomain to hosts file  
**Next Step**: Run the PowerShell script OR manually edit hosts file  
**Then**: Access `http://amrutha.aumverse.local/admin/`
