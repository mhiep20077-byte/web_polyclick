-- Fpoly Click Database Schema (MySQL 8.x / MariaDB, 3NF)
CREATE DATABASE IF NOT EXISTS `fpoly_click`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `fpoly_click`;

-- Table: users
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `status` ENUM('active', 'locked') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: image_projects
CREATE TABLE IF NOT EXISTS `image_projects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'NULL cho khách vãng lai',
  `original_name` VARCHAR(255) NOT NULL,
  `original_path` VARCHAR(500) NOT NULL,
  `processed_path` VARCHAR(500) NOT NULL,
  `file_format` ENUM('jpg', 'png', 'webp') NOT NULL DEFAULT 'jpg',
  `file_size_kb` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `width` INT UNSIGNED NOT NULL DEFAULT 0,
  `height` INT UNSIGNED NOT NULL DEFAULT 0,
  `edit_params_json` JSON NULL DEFAULT NULL COMMENT 'Lưu thông số chỉnh sửa để mở lại',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_image_projects_user_id` (`user_id`),
  KEY `idx_image_projects_created_at` (`created_at`),
  CONSTRAINT `fk_image_projects_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tài khoản Admin mặc định: admin@fpolyclick.vn / Admin@123
INSERT INTO `users` (`full_name`, `email`, `password_hash`, `role`, `status`)
SELECT 'Quản trị viên Fpoly Click', 'admin@fpolyclick.vn', '$2y$10$DLdHB56I1tJeUMVjaordXONJ6ZbIt0dgpllrNyQIUHEO992CWGuAe', 'admin', 'active'
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'admin@fpolyclick.vn');
