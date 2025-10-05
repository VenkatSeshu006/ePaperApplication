# ePaper SaaS Structure Reorganization Plan

## Current Structure Analysis
```
/epaper-saas/                     # Current root
├── ePaper/                       # → Will become /core/
│   ├── admin/                    # → /core/admin/
│   ├── public/                   # → /core/public/
│   ├── uploads/                  # → /core/uploads/ (default assets)
│   ├── config.php                # → /core/config.sample.php
│   └── index.php                 # → /core/index.php
├── platform-admin/              # → Reorganize into subdirectories
├── tenants/                      # → Keep as /tenants/
├── shared/                       # → Keep as /shared/
└── [signup files, etc.]         # → Move to appropriate locations
```

## New Target Structure
```
/epaper-saas/                     # Clean SaaS root
│
├── /core/                        # Shared core ePaper codebase
│   ├── admin/                    # Admin functionality
│   ├── public/                   # Public newspaper interface
│   ├── uploads/                  # Default assets & templates
│   ├── includes/                 # Core includes
│   ├── config.sample.php         # Template config (no secrets)
│   └── index.php                 # Entry point
│
├── /tenants/                     # Tenant-specific instances
│   ├── [subdomain]/
│   │   ├── config.php            # DB creds, tenant ID, plan
│   │   ├── uploads/              # Their uploads (editions, clips)
│   │   └── storage.json          # Track storage usage
│   └── README.md                 # Tenant structure docs
│
├── /platform-admin/              # SaaS control panel
│   ├── customers/                # Tenant management
│   ├── subscriptions/            # Plans, upgrades, renewals
│   ├── billing/                  # Payment integration
│   ├── monitoring/               # Server + storage monitoring
│   ├── assets/                   # Admin panel assets
│   ├── includes/                 # Admin includes
│   ├── index.php                 # Admin dashboard
│   └── login.php                 # Admin authentication
│
├── /shared/                      # Shared libraries & utilities
│   ├── classes/                  # Core business logic
│   ├── config/                   # Platform configuration
│   ├── utils/                    # Utility functions
│   └── assets/                   # Global CSS/JS/images
│
├── /api/                         # API endpoints (new)
│   ├── tenant/                   # Tenant-specific APIs
│   ├── admin/                    # Admin APIs
│   └── webhooks/                 # Payment webhooks
│
├── /docs/                        # Documentation
├── /tools/                       # Development & maintenance tools
├── index.php                     # Platform landing page
├── signup.php                    # Signup process
└── README.md                     # Main documentation
```

## Migration Mapping

### 1. Core ePaper Application
- `ePaper/` → `core/`
- `ePaper/admin/` → `core/admin/`
- `ePaper/public/` → `core/public/`
- `ePaper/uploads/` → `core/uploads/`
- `ePaper/includes/` → `core/includes/`
- `ePaper/config.php` → `core/config.sample.php`
- `ePaper/index.php` → `core/index.php`

### 2. Platform Admin Reorganization
- `platform-admin/views/customer_management.php` → `platform-admin/customers/index.php`
- `platform-admin/views/tenant_*.php` → `platform-admin/customers/`
- `platform-admin/views/subscription_*.php` → `platform-admin/subscriptions/`
- `platform-admin/views/payment_*.php` → `platform-admin/billing/`
- `platform-admin/views/server_monitoring.php` → `platform-admin/monitoring/`
- `platform-admin/views/storage_*.php` → `platform-admin/monitoring/`

### 3. API Endpoints (New Organization)
- `webhooks/` → `api/webhooks/`
- Create new API structure for tenant and admin operations

### 4. Shared Resources
- `shared/` → Keep structure but organize better
- Move global assets to `shared/assets/`

### 5. Root Level Cleanup
- Keep: `index.php`, `signup.php`, `signup-success.php`
- Move: Development files to `tools/`
- Organize: Documentation in `docs/`

## Benefits of New Structure

1. **Clear Separation**: Core ePaper app separated from SaaS platform
2. **Logical Grouping**: Platform admin features organized by function
3. **Scalability**: Easy to add new modules and features
4. **Maintainability**: Clear ownership of files and responsibilities
5. **Security**: Better isolation between tenant data and platform code
6. **Professional**: Industry-standard SaaS application structure

## Implementation Steps

1. Create new directory structure
2. Copy files to new locations
3. Update all include paths and references
4. Update configuration files
5. Test functionality
6. Remove old directories
7. Update documentation

## Files Requiring Path Updates

- All config files
- Include statements in PHP files
- Asset references (CSS, JS, images)
- URL routing and redirects
- Database scripts and migrations
- Documentation and README files