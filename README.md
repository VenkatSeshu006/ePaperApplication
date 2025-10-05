# ePaper SaaS Platform

A comprehensive Software-as-a-Service (SaaS) platform for digital newspaper publishing with multi-tenancy, subscription billing, and advanced management features.

## 🚀 Features

### 🏢 Multi-Tenant Architecture
- **Tenant Isolation**: Complete database and file system isolation between tenants
- **Custom Domains**: Support for custom domains and subdomains
- **Automatic Provisioning**: Automated tenant setup with database creation and file structure
- **Scalable Design**: Supports thousands of tenants on a single platform

### 💳 Subscription & Billing Management
- **Multiple Plans**: Basic, Professional, and Enterprise subscription tiers
- **Stripe Integration**: Secure payment processing with Stripe
- **Automated Billing**: Recurring subscription management
- **Invoice Generation**: Automated invoice creation and delivery
- **Payment Tracking**: Comprehensive payment history and analytics

### 📊 Platform Administration
- **Super Admin Dashboard**: Comprehensive platform management interface
- **Tenant Management**: Create, monitor, and manage all tenants
- **Usage Analytics**: Real-time platform and tenant analytics
- **Storage Management**: Monitor and enforce storage quotas
- **Support System**: Built-in ticketing system for customer support

### 🎯 Core ePaper Features (Per Tenant)
- **Digital Edition Management**: Create and organize newspaper editions
- **Image Area Mapping**: Interactive hotspot creation on newspaper images
- **Clipping Tools**: Crop and share specific sections from newspapers
- **Social Sharing**: Share clips on multiple social platforms
- **Analytics Dashboard**: Track readership and engagement
- **Category Management**: Organize content by categories

## 📁 Project Structure

```
epaper-saas/
├── 📁 ePaper/                     # Original ePaper application (tenant template)
├── 📁 platform-admin/             # Platform administration interface
│   ├── 📁 assets/                 # Admin UI assets
│   ├── 📁 controllers/            # Platform admin controllers
│   ├── 📁 includes/               # Header, footer, navigation
│   ├── 📁 views/                  # Admin interface views
│   ├── 📄 index.php               # Admin dashboard
│   ├── 📄 login.php               # Admin authentication
│   └── 📄 logout.php              # Admin logout
├── 📁 tenants/                    # Individual tenant applications
│   └── 📁 [subdomain]/           # Each tenant gets their own folder
├── 📁 shared/                     # Shared platform components
│   ├── 📁 classes/                # Core platform classes
│   │   ├── 📄 DatabaseManager.php # Database management
│   │   └── 📄 TenantManager.php   # Tenant operations
│   ├── 📁 config/                 # Platform configuration
│   │   └── 📄 platform_config.php # Main platform config
│   └── 📁 utils/                  # Utility functions
├── 📄 platform_database.sql       # Platform database schema
├── 📄 index.php                   # Main entry point and routing
└── 📄 README.md                   # This file
```

## 🛠 Installation & Setup

### Prerequisites
- PHP 8.0 or higher
- MySQL 8.0 or higher
- Apache/Nginx web server
- Composer (for dependencies)

### 1. Database Setup

```sql
-- Import the platform database
mysql -u root -p < platform_database.sql

-- The platform database will be created: epaper_saas_platform
-- Individual tenant databases will be created automatically: epaper_tenant_[ID]
```

### 2. Configuration

Edit `shared/config/platform_config.php`:
```php
// Database settings
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'your_username');
define('DB_PASSWORD', 'your_password');

// Platform URLs
define('PLATFORM_BASE_URL', 'http://yourplatform.com/');

// Stripe API keys (for billing)
define('STRIPE_PUBLISHABLE_KEY', 'pk_live_...');
define('STRIPE_SECRET_KEY', 'sk_live_...');
```

### 3. Web Server Configuration

#### Apache (.htaccess)
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

#### Nginx
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

### 4. File Permissions
```bash
chmod 755 -R epaper-saas/
chmod 777 -R epaper-saas/tenants/
chmod 777 -R epaper-saas/ePaper/uploads/
```

## 🎯 Usage

### Platform Admin Access
1. Navigate to: `http://yourplatform.com/platform-admin/`
2. Default login: `admin@epaperplatform.com` / `admin123`
3. Change default password immediately after first login

### Creating Tenants
1. Login to Platform Admin
2. Go to Tenant Management → Create Tenant
3. Fill in tenant details and select subscription plan
4. System automatically:
   - Creates tenant database
   - Sets up file structure
   - Configures tenant application
   - Sends welcome email

### Tenant Access
- **URL Format**: `http://yourplatform.com/tenants/[subdomain]/`
- **Admin Access**: `http://yourplatform.com/tenants/[subdomain]/admin/`

## 📊 Subscription Plans

### Basic Plan - $29.99/month
- 5GB Storage
- 50 Editions
- 10 Categories
- 90 days Analytics
- Standard Support

### Professional Plan - $79.99/month
- 20GB Storage
- 200 Editions
- 50 Categories
- 365 days Analytics
- Priority Support
- Custom Branding
- API Access

### Enterprise Plan - $199.99/month
- 100GB Storage
- Unlimited Editions
- Unlimited Categories
- Unlimited Analytics
- Dedicated Support
- White Label
- Custom Domain
- SSO Integration

## 🔧 Key Components

### DatabaseManager
Handles platform and tenant database connections with automatic tenant database creation and management.

### TenantManager
Manages tenant lifecycle including creation, configuration, and context switching.

### Platform Admin Dashboard
- Tenant management and monitoring
- Billing and subscription management
- Usage analytics and reporting
- Storage management and quotas
- Support ticket system

### Routing System
Intelligent routing between platform admin, tenant applications, and the main landing page.

## 🔒 Security Features

- **Tenant Isolation**: Complete data separation between tenants
- **Secure Authentication**: Password hashing and session management
- **Storage Quotas**: Prevent abuse with enforced storage limits
- **Audit Logging**: Track all platform and tenant activities
- **Payment Security**: PCI-compliant payment processing with Stripe

## 📈 Analytics & Monitoring

- **Platform Analytics**: Overall platform usage and performance
- **Tenant Analytics**: Individual tenant metrics and usage
- **Revenue Analytics**: Subscription revenue and billing metrics
- **Storage Analytics**: Storage usage across all tenants
- **Performance Monitoring**: System health and performance metrics

## 🛡 Support & Maintenance

- **Automated Backups**: Regular database and file backups
- **Monitoring Alerts**: System alerts for critical issues
- **Update Management**: Centralized updates across all tenants
- **Support Ticketing**: Built-in support system for tenant issues

## 📞 Support

For platform support and customization:
- Email: support@epaperplatform.com
- Documentation: [Platform Docs](./docs/)
- Issues: [GitHub Issues](./issues/)

## 📄 License

Copyright © 2025 ePaper SaaS Platform. All rights reserved.

## 🗺 Roadmap

### Phase 1 (Current)
- [x] Multi-tenant architecture
- [x] Basic subscription management
- [x] Platform admin dashboard
- [x] Tenant provisioning

### Phase 2 (Next)
- [ ] Advanced billing features
- [ ] API development
- [ ] White-label options
- [ ] Advanced analytics

### Phase 3 (Future)
- [ ] Mobile app support
- [ ] Advanced integrations
- [ ] Enterprise features
- [ ] AI-powered features

---

**Built with ❤️ for digital newspaper publishers worldwide**