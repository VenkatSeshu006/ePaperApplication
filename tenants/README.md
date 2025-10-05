# Tenants Directory

This directory contains individual tenant installations managed by the ePaper SaaS platform.

## Structure

Each tenant gets their own subdirectory named after their unique identifier:

```
tenants/
├── tenant_001_company_name/
│   ├── config/
│   ├── uploads/
│   ├── themes/
│   └── backups/
├── tenant_002_another_company/
│   ├── config/
│   ├── uploads/
│   ├── themes/
│   └── backups/
└── README.md (this file)
```

## Auto-Generated Tenants

Tenants are automatically created when:
1. A customer completes payment via the platform
2. The PlanActivationManager provisions their instance
3. The TenantManager creates their directory structure
4. The one-click installer deploys their ePaper installation

## Security

- Each tenant directory is isolated
- Access is controlled via the platform's multi-tenant architecture
- Individual tenant configurations are stored securely
- Automated backups are created in each tenant's backup directory

## Management

Tenant directories are managed through:
- Platform Admin Dashboard (`/platform-admin/`)
- TenantManager class (`/shared/classes/TenantManager.php`)
- Storage management system with automated expansion

## Directory Creation

Directories are created automatically by the system. Manual creation is not recommended.