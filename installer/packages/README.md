# Installation Packages

This directory contains generated installation packages for customer deployments.

## Package Structure

Each package is automatically generated when a customer completes their purchase and contains:

```
package_[customer_id]_[timestamp].zip
├── application/           # Complete ePaper application files
│   ├── admin/            # Admin panel
│   ├── public/           # Public interface
│   ├── config/           # Configuration files
│   └── uploads/          # Upload directories
├── database/             # Database schema and setup
│   ├── schema.sql        # Database structure
│   └── initial_data.sql  # Default data
├── server_configs/       # Web server configurations
│   ├── apache_vhost.conf # Apache virtual host
│   └── nginx_server.conf # Nginx server block
├── ssl/                  # SSL certificate files (if applicable)
├── installer.php         # One-click installation script
├── README.md            # Installation instructions
└── package_info.json    # Package metadata
```

## Package Generation

Packages are created by:
1. `PackageCreator` class when customer completes payment
2. Personalized with customer-specific configuration
3. Includes all necessary files for complete deployment
4. Secured with temporary download links

## Package Lifecycle

1. **Generation**: Created when payment is processed
2. **Delivery**: Secure download link sent to customer
3. **Installation**: Customer runs one-click installer
4. **Cleanup**: Package removed after successful installation or expiry

## Security

- Packages contain unique installation keys
- Download links expire after 24 hours
- Packages are removed after installation
- All sensitive data is encrypted within packages

## Automation

The package creation process is fully automated:
- No manual intervention required
- Consistent structure across all packages
- Automatic cleanup and maintenance
- Integration with payment processing system

## Package Contents

Each package is customized with:
- Customer company name and branding
- Personalized domain configuration
- Unique admin credentials
- Custom database name and settings
- SSL certificate integration
- Email configuration templates