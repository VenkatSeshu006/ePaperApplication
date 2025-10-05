<?php
/**
 * Database Schema Template
 * Used by the one-click installer to create tenant-specific databases
 */

$dbName = $config['database_name'];
$customerData = $config['customer_data'];

return "
-- ePaper Database Schema
-- Auto-generated for: {$customerData['company_name']}
-- Generated on: " . date('Y-m-d H:i:s') . "
-- Database: {$dbName}

USE `{$dbName}`;

-- Users table for admin authentication
CREATE TABLE `users` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `username` varchar(50) NOT NULL UNIQUE,
    `email` varchar(100) NOT NULL UNIQUE,
    `password` varchar(255) NOT NULL,
    `first_name` varchar(50) NOT NULL,
    `last_name` varchar(50) NOT NULL,
    `role` enum('admin','editor','viewer') NOT NULL DEFAULT 'viewer',
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `last_login` datetime NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_username` (`username`),
    KEY `idx_email` (`email`),
    KEY `idx_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categories table for organizing content
CREATE TABLE `categories` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `name` varchar(100) NOT NULL,
    `description` text,
    `icon` varchar(100),
    `color` varchar(7) DEFAULT '#667eea',
    `sort_order` int(11) NOT NULL DEFAULT 0,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_sort_order` (`sort_order`),
    KEY `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Editions table for newspaper editions
CREATE TABLE `editions` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `title` varchar(200) NOT NULL,
    `edition_date` date NOT NULL,
    `description` text,
    `pdf_file` varchar(255),
    `cover_image` varchar(255),
    `page_count` int(11) DEFAULT 0,
    `file_size` bigint(20) DEFAULT 0,
    `download_count` int(11) DEFAULT 0,
    `is_published` tinyint(1) NOT NULL DEFAULT 0,
    `published_at` datetime NULL,
    `created_by` int(11) NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_edition_date` (`edition_date`),
    KEY `idx_is_published` (`is_published`),
    KEY `idx_created_by` (`created_by`),
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Clips table for article clips
CREATE TABLE `clips` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `title` varchar(200) NOT NULL,
    `category_id` int(11) NOT NULL,
    `edition_id` int(11) NOT NULL,
    `content` longtext,
    `excerpt` text,
    `image` varchar(255),
    `page_number` int(11),
    `coordinates` json,
    `tags` json,
    `view_count` int(11) DEFAULT 0,
    `is_featured` tinyint(1) NOT NULL DEFAULT 0,
    `is_published` tinyint(1) NOT NULL DEFAULT 0,
    `published_at` datetime NULL,
    `created_by` int(11) NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_category_id` (`category_id`),
    KEY `idx_edition_id` (`edition_id`),
    KEY `idx_is_published` (`is_published`),
    KEY `idx_is_featured` (`is_featured`),
    KEY `idx_created_by` (`created_by`),
    FULLTEXT KEY `idx_fulltext_search` (`title`, `content`, `excerpt`),
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`edition_id`) REFERENCES `editions` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Areas table for PDF coordinate mapping
CREATE TABLE `areas` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `edition_id` int(11) NOT NULL,
    `page_number` int(11) NOT NULL,
    `x` int(11) NOT NULL,
    `y` int(11) NOT NULL,
    `width` int(11) NOT NULL,
    `height` int(11) NOT NULL,
    `clip_id` int(11) NULL,
    `link_type` enum('clip','external','page') NOT NULL DEFAULT 'clip',
    `link_url` varchar(500),
    `tooltip` varchar(200),
    `created_by` int(11) NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_edition_page` (`edition_id`, `page_number`),
    KEY `idx_clip_id` (`clip_id`),
    KEY `idx_created_by` (`created_by`),
    FOREIGN KEY (`edition_id`) REFERENCES `editions` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`clip_id`) REFERENCES `clips` (`id`) ON DELETE SET NULL,
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Settings table for site configuration
CREATE TABLE `settings` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `setting_key` varchar(100) NOT NULL UNIQUE,
    `setting_value` longtext,
    `setting_type` enum('string','number','boolean','json','file') NOT NULL DEFAULT 'string',
    `description` text,
    `is_public` tinyint(1) NOT NULL DEFAULT 0,
    `updated_by` int(11) NULL,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_setting_key` (`setting_key`),
    KEY `idx_is_public` (`is_public`),
    FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Activity log for audit trail
CREATE TABLE `activity_log` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NULL,
    `action` varchar(100) NOT NULL,
    `table_name` varchar(50) NOT NULL,
    `record_id` int(11) NULL,
    `old_values` json NULL,
    `new_values` json NULL,
    `ip_address` varchar(45),
    `user_agent` text,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_action` (`action`),
    KEY `idx_table_record` (`table_name`, `record_id`),
    KEY `idx_created_at` (`created_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- File uploads tracking
CREATE TABLE `file_uploads` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `original_name` varchar(255) NOT NULL,
    `stored_name` varchar(255) NOT NULL,
    `file_path` varchar(500) NOT NULL,
    `mime_type` varchar(100) NOT NULL,
    `file_size` bigint(20) NOT NULL,
    `upload_type` enum('edition','clip','category','setting') NOT NULL,
    `related_id` int(11) NULL,
    `uploaded_by` int(11) NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_upload_type_related` (`upload_type`, `related_id`),
    KEY `idx_uploaded_by` (`uploaded_by`),
    KEY `idx_stored_name` (`stored_name`),
    FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings
INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_type`, `description`, `is_public`) VALUES
('site_name', '{$customerData['company_name']} ePaper', 'string', 'Site name displayed in header', 1),
('site_description', 'Digital newspaper platform', 'string', 'Site description for SEO', 1),
('logo', '', 'file', 'Site logo image', 1),
('favicon', '', 'file', 'Site favicon', 1),
('header_background', '', 'file', 'Header background image', 1),
('theme_color', '#667eea', 'string', 'Primary theme color', 1),
('items_per_page', '12', 'number', 'Number of items per page', 0),
('enable_search', '1', 'boolean', 'Enable search functionality', 0),
('enable_downloads', '1', 'boolean', 'Enable PDF downloads', 0),
('max_file_size', '10485760', 'number', 'Maximum file upload size in bytes', 0),
('allowed_extensions', '[\"jpg\",\"jpeg\",\"png\",\"gif\",\"pdf\"]', 'json', 'Allowed file extensions', 0),
('admin_notification_email', '{$customerData['admin_email']}', 'string', 'Admin notification email', 0);

-- Insert default admin user
INSERT INTO `users` (`username`, `email`, `password`, `first_name`, `last_name`, `role`) VALUES
('admin', '{$customerData['admin_email']}', '\$2y\$10\$placeholder_hash', '{$customerData['admin_first_name']}', '{$customerData['admin_last_name']}', 'admin');

COMMIT;
";
?>