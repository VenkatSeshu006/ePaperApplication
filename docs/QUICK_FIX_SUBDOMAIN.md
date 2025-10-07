# 🚀 Quick Fix: Tenant Subdomain Not Working

## ❌ Problem
`http://amrutha.aumverse.local/` doesn't open because Windows doesn't recognize this domain.

## ✅ Solution (3 Easy Steps)

### Step 1: Run the Batch File as Administrator

1. **Navigate to**: `C:\xampp\htdocs\epaper-saas\tools\setup\`
2. **Find**: `add_amrutha_to_hosts.bat`
3. **Right-click** the file
4. **Select**: "Run as administrator"
5. Click **Yes** when prompted

The script will automatically:
- ✅ Add `amrutha.aumverse.local` to your hosts file
- ✅ Flush your DNS cache
- ✅ Show confirmation

### Step 2: Restart Your Browser
- Close all browser windows
- Open a fresh browser window
- OR use Incognito/Private mode

### Step 3: Access Your Tenant
Now these URLs should work:
- **Admin Panel**: http://amrutha.aumverse.local/admin/
- **Public Viewer**: http://amrutha.aumverse.local/

---

## 🔍 What This Does

**Windows Hosts File** (`C:\Windows\System32\drivers\etc\hosts`) tells your computer where to find domain names.

**Before Fix**:
```
127.0.0.1    aumverse.local          ← Only main domain works
127.0.0.1    *.aumverse.local        ← Wildcards DON'T work in Windows!
```

**After Fix**:
```
127.0.0.1    aumverse.local
127.0.0.1    amrutha.aumverse.local  ← Explicitly added ✅
```

---

## 🛠️ Alternative: Manual Method

If you prefer to do it manually:

1. **Open Notepad as Administrator**
   - Windows Key → Type "Notepad"
   - Right-click → "Run as administrator"

2. **Open Hosts File**
   - File → Open
   - Navigate to: `C:\Windows\System32\drivers\etc\`
   - Change filter to "All Files"
   - Open file named `hosts`

3. **Add This Line**:
   ```
   127.0.0.1    amrutha.aumverse.local
   ```

4. **Save** (Ctrl+S)

5. **Flush DNS**:
   ```cmd
   ipconfig /flushdns
   ```

6. **Restart browser**

---

## 🎯 For Future Tenants

**Every new tenant needs to be added!**

### Quick Add Command (Run PowerShell as Admin):
```powershell
Add-Content C:\Windows\System32\drivers\etc\hosts "127.0.0.1    [subdomain].aumverse.local"
ipconfig /flushdns
```

Example for tenant "dailynews":
```powershell
Add-Content C:\Windows\System32\drivers\etc\hosts "127.0.0.1    dailynews.aumverse.local"
ipconfig /flushdns
```

---

## ❓ Troubleshooting

### Still not working?

**1. Verify hosts file entry:**
```powershell
Get-Content C:\Windows\System32\drivers\etc\hosts | Select-String "amrutha"
```
Should show: `127.0.0.1    amrutha.aumverse.local`

**2. Test with ping:**
```cmd
ping amrutha.aumverse.local
```
Should reply from: `127.0.0.1`

**3. Check Apache is running:**
- Open XAMPP Control Panel
- Apache should show "Running" in green

**4. Restart Apache:**
- In XAMPP Control Panel, click "Stop" then "Start" for Apache

**5. Clear browser cache:**
- Chrome: Ctrl+Shift+Delete
- Firefox: Ctrl+Shift+Delete
- Edge: Ctrl+Shift+Delete

**6. Use Incognito/Private mode**
- This bypasses browser cache completely

---

## 💡 Pro Tip: Automate This!

### Option A: Use Acrylic DNS Proxy
Download from: http://mayakron.altervista.org/support/acrylic/Home.htm

After setup, add this wildcard rule:
```
*.aumverse.local=127.0.0.1
```

**Benefit**: All tenant subdomains work automatically without editing hosts file!

### Option B: Create a PowerShell Function
Add to your PowerShell profile:
```powershell
function Add-TenantDomain {
    param([string]$subdomain)
    $entry = "127.0.0.1    $subdomain.aumverse.local"
    Add-Content C:\Windows\System32\drivers\etc\hosts $entry
    ipconfig /flushdns
    Write-Host "✓ Added $subdomain.aumverse.local"
}
```

Usage:
```powershell
Add-TenantDomain "newscompany"  # Adds newscompany.aumverse.local
```

---

## 📋 Quick Reference Card

| Task | Command |
|------|---------|
| Add subdomain | `Add-Content C:\Windows\System32\drivers\etc\hosts "127.0.0.1    [name].aumverse.local"` |
| View entries | `Get-Content C:\Windows\System32\drivers\etc\hosts \| Select-String "aumverse"` |
| Flush DNS | `ipconfig /flushdns` |
| Test ping | `ping [subdomain].aumverse.local` |
| Edit hosts | Open `C:\Windows\System32\drivers\etc\hosts` as Admin |

---

## ✅ Success Checklist

- [ ] Ran `add_amrutha_to_hosts.bat` as Administrator
- [ ] Saw success message
- [ ] Flushed DNS cache
- [ ] Restarted browser
- [ ] Can ping `amrutha.aumverse.local` successfully
- [ ] Can access `http://amrutha.aumverse.local/admin/`
- [ ] Admin panel loads correctly

---

**Next Step**: After adding to hosts file, access:  
👉 **http://amrutha.aumverse.local/admin/**
