# ePaper Digital Newspaper System - Project Structure

This document provides a complete overview of the ePaper project folder hierarchy and file organization.

## 📁 Root Directory Structure

```
ePaper/
├── 📄 .htaccess                    # Apache URL rewriting rules
├── 📄 config.php                  # Database configuration and connection
├── 📄 ePaper.sql                  # Database schema and sample data
├── 📄 index.php                   # Main application entry point
├── 📄 info.php                    # PHP configuration information
├── 📄 README.md                   # Project documentation
├── 📄 CMS_CONVERSION_PLAN.md      # Conversion planning document
└── 📄 project_structure.txt       # Raw tree output
```

---

## 🔧 Admin Panel Structure

```
admin/
├── 📄 create_test_user.php        # Test user creation utility
├── 📄 index.php                   # Admin dashboard homepage
├── 📄 logout.php                  # Admin logout functionality
│
├── 📂 assets/                     # AdminLTE and UI assets
│   ├── 📂 css/                    # AdminLTE stylesheets
│   │   ├── 📄 adminlte.min.css    # Main AdminLTE CSS
│   │   └── 📂 alt/                # Alternative CSS variants
│   │
│   ├── 📂 js/                     # AdminLTE JavaScript files
│   │   ├── 📄 adminlte.min.js     # Main AdminLTE JS
│   │   └── 📂 pages/              # Page-specific scripts
│   │
│   └── 📂 plugins/                # Third-party UI plugins
│       ├── 📂 bootstrap/          # Bootstrap framework
│       ├── 📂 chart.js/           # Chart visualization
│       ├── 📂 datatables/         # Data table functionality
│       ├── 📂 jquery/             # jQuery library
│       └── 📂 [30+ other plugins] # Various UI components
│
├── 📂 controllers/                # Business logic controllers
│   ├── 📄 AnalyticsController.php # Analytics and reporting
│   ├── 📄 CategoryController.php  # Category management
│   ├── 📄 ClipController.php      # User clip management
│   ├── 📄 ColorSchemaController.php # UI theme management
│   ├── 📄 EditionController.php   # Edition management
│   ├── 📄 HomepageSettingsController.php # Homepage configuration
│   └── 📄 PageController.php      # Page content management
│
├── 📂 includes/                   # Shared admin components
│   ├── 📄 header.php              # Admin header with mobile optimization
│   └── 📄 footer.php              # Admin footer
│
├── 📂 uploads/                    # Admin file uploads
│   └── 📂 editions/               # Edition-specific uploads
│
└── 📂 views/                      # Admin interface pages
    ├── 📄 login.php               # Admin login page
    │
    ├── 📂 analytics/              # Analytics dashboard
    │   └── 📄 index.php           # Analytics overview
    │
    ├── 📂 categories/             # Category management
    │   ├── 📄 index.php           # Category listing
    │   ├── 📄 add.php             # Add new category
    │   ├── 📄 edit.php            # Edit category
    │   └── 📄 delete.php          # Delete category
    │
    ├── 📂 editions/               # Edition management
    │   ├── 📄 index.php           # Edition listing
    │   ├── 📄 add.php             # Add new edition
    │   ├── 📄 edit.php            # Edit edition
    │   ├── 📄 delete.php          # Delete edition
    │   └── 📂 pages_upload/       # Page upload functionality
    │       └── 📄 upload.php      # Page upload interface
    │
    ├── 📂 menus/                  # Navigation menu management
    │   └── 📄 index.php           # Menu configuration
    │
    ├── 📂 page-settings/          # Page layout settings
    │   └── 📄 index.php           # Page settings interface
    │
    ├── 📂 pages/                  # Static page management
    │   ├── 📄 index.php           # Page listing
    │   ├── 📄 add.php             # Add new page
    │   ├── 📄 edit.php            # Edit page
    │   └── 📄 delete.php          # Delete page
    │
    ├── 📂 settings/               # System settings
    │   └── 📄 index.php           # Global settings interface
    │
    ├── 📂 user-clips/             # User clip management
    │   └── 📄 index.php           # Clip moderation interface
    │
    └── 📂 users/                  # User management
        ├── 📄 index.php           # User listing
        ├── 📄 add.php             # Add new user
        ├── 📄 edit.php            # Edit user
        └── 📄 delete.php          # Delete user
```

---

## 🌐 Public Interface Structure

```
public/
├── 📄 index.php                   # Public homepage
├── 📄 categories.php              # Category browsing
├── 📄 clips.php                   # User clip gallery
├── 📄 edition.php                 # Edition viewer with clip functionality
├── 📄 save_clip.php               # Clip processing with watermarks & borders
├── 📄 load_public_areas.php       # Dynamic area loading
├── 📄 area_popup_template.php     # Area popup template
├── 📄 popup_template.php          # General popup template
│
├── 📂 assets/                     # Frontend assets
│   ├── 📂 css/                    # Stylesheets
│   │   ├── 📄 style.css           # Main application styles
│   │   ├── 📄 bootstrap.min.css   # Bootstrap framework
│   │   └── 📄 responsive.css      # Mobile responsive styles
│   │
│   ├── 📂 js/                     # JavaScript files
│   │   ├── 📄 main.js             # Main application logic
│   │   ├── 📄 edition.js          # Edition viewer functionality
│   │   ├── 📄 cropper.min.js      # Image cropping library
│   │   └── 📄 bootstrap.min.js    # Bootstrap JavaScript
│   │
│   └── 📂 sounds/                 # Audio assets
│       └── 📄 notification.mp3    # Clip save notification
│
└── 📂 includes/                   # Shared public components
    ├── 📄 header.php              # Public site header
    ├── 📄 footer.php              # Public site footer
    ├── 📄 helpers.php             # Utility functions
    └── 📄 analytics.php           # Analytics tracking
```

---

## 📁 File Upload Structure

```
uploads/
├── 📂 areamaps/                   # Interactive area map images
│   ├── 📄 area_3049_1_*.jpg       # Area map files (timestamped)
│   ├── 📄 area_3087_*_*.jpg       # Multiple area maps per edition
│   └── 📄 area_3088_*_*.jpg       # Format: area_[edition]_[page]_[timestamp]
│
├── 📂 categories/                 # Category images and icons
│   ├── 📄 15231525-page-1.jpg     # Category thumbnails
│   ├── 📄 download.png            # Download icons
│   ├── 📄 page_7.jpg              # Sample page images
│   └── 📄 prayatnam1.png          # Brand-specific images
│
├── 📂 clips/                      # User-generated clip images
│   ├── 📄 clip_235_3049_*.jpg     # User clips with watermarks & borders
│   ├── 📄 clip_240_3129_*.jpg     # Format: clip_[user]_[edition]_[timestamp]
│   └── 📄 clip_*_*_*.jpg          # All clips include watermark & black border
│
├── 📂 editions/                   # Edition content and pages
│   └── 📂 the-indian-express-2025-09-15/ # Date-organized edition folders
│       ├── 📄 page-1.jpg          # High-resolution page images
│       ├── 📄 page-2.jpg          # Newspaper page scans
│       └── 📄 page-*.jpg          # Multiple pages per edition
│
└── 📂 settings/                   # System configuration files
    ├── 📄 logo.png                # Site logo for watermarks
    ├── 📄 favicon.png             # Site favicon
    ├── 📄 header_background.png   # Header background image
    ├── 📄 BT logo-main.png        # Brand logos
    ├── 📄 mini-BT logo 2.png      # Alternative logos
    └── 📄 *.png                   # Various branding assets
```

---

## 🗄️ Database Structure

```
MySQL Database (ePaper)
├── 📊 categories                  # Category definitions
├── 📊 editions                    # Edition metadata
├── 📊 pages                       # Page content and layout
├── 📊 clipped_images              # User-generated clips
├── 📊 users                       # User accounts
├── 📊 settings                    # System configuration
├── 📊 analytics                   # Usage tracking
└── 📊 [additional tables]         # Supporting tables
```

---

## 🔑 Key Features by Directory

### **Admin Panel (`/admin/`)**
- 📱 **Mobile-optimized interface** with responsive design
- 🎛️ **Complete CRUD operations** for all content types
- 📊 **Analytics dashboard** for usage tracking
- 👥 **User management** with role-based access
- ⚙️ **System settings** configuration
- 🖼️ **File upload management** for images and documents

### **Public Interface (`/public/`)**
- 📰 **Edition browsing** with interactive page viewer
- ✂️ **Clip creation** with image cropping functionality
- 🎨 **Watermark & border application** on all clips
- 📱 **Mobile-responsive design** for all devices
- 🔍 **Category-based navigation** for content discovery
- 📈 **Analytics integration** for user behavior tracking

### **File Management (`/uploads/`)**
- 🗂️ **Organized file structure** by content type
- 🏷️ **Timestamped file naming** for version control
- 🖼️ **Automatic image processing** for clips
- 💾 **Efficient storage** with proper file organization

---

## 🚀 Recent Enhancements

### **Clip Functionality**
- ✅ **Fixed clip preview** functionality with proper database queries
- ✅ **Added logo watermarks** to all clips (bottom-left positioning)
- ✅ **Implemented black borders** (2px lightweight frames)
- ✅ **Mobile-optimized clip interface** for touch devices

### **Admin Panel Improvements**
- ✅ **Mobile-responsive navigation** with hamburger menu
- ✅ **Touch-friendly tables** with horizontal scrolling
- ✅ **Optimized forms** for mobile data entry
- ✅ **Responsive breakpoints** for tablets and phones

---

## 📋 File Organization Standards

- **PHP Files**: Follow PSR-4 autoloading standards
- **CSS Files**: Minified versions for production
- **JavaScript**: Modular organization with specific functionality
- **Images**: Organized by type and timestamped for versions
- **Database**: Normalized structure with proper indexing

---

*This project structure supports a full-featured digital newspaper platform with comprehensive admin controls, user-friendly public interface, and professional clip creation capabilities.*