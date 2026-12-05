-- ============================================================
-- VANGUARD GROUP — INVESTMENT PLATFORM
-- MySQL 8.0 | COMPLETE DATABASE SCHEMA (Single Import File)
-- Version: Dec 2026 | Nagpur-first | Pan-India
-- Import via phpMyAdmin → Import → Select this file → Go
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

-- ============================================================
-- USERS & AUTH
-- ============================================================

CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `mobile` VARCHAR(15) NOT NULL,
  `mobile_verified_at` TIMESTAMP NULL,
  `email_verified_at` TIMESTAMP NULL,
  `password` VARCHAR(255) NOT NULL,
  `pan_number` VARCHAR(10) NULL,
  `aadhaar_number` VARCHAR(12) NULL,
  `date_of_birth` DATE NULL,
  `gender` ENUM('male','female','other') NULL,
  `address` TEXT NULL,
  `city` VARCHAR(100) DEFAULT 'Nagpur',
  `state` VARCHAR(100) DEFAULT 'Maharashtra',
  `pincode` VARCHAR(10) NULL,
  `referral_code` VARCHAR(20) UNIQUE NOT NULL,
  `referred_by` BIGINT UNSIGNED NULL,
  `kyc_status` ENUM('pending','submitted','approved','rejected') DEFAULT 'pending',
  `kyc_approved_at` TIMESTAMP NULL,
  `kyc_approved_by` BIGINT UNSIGNED NULL,
  `status` ENUM('active','inactive','suspended','blocked') DEFAULT 'active',
  `two_factor_enabled` TINYINT(1) DEFAULT 0,
  `two_factor_secret` VARCHAR(255) NULL,
  `profile_photo` VARCHAR(255) NULL,
  `telegram_chat_id` VARCHAR(50) NULL,
  `remember_token` VARCHAR(100) NULL,
  `last_login_at` TIMESTAMP NULL,
  `last_login_ip` VARCHAR(45) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_mobile_unique` (`mobile`),
  KEY `users_referred_by_fk` (`referred_by`),
  KEY `users_kyc_status_idx` (`kyc_status`),
  KEY `users_city_idx` (`city`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_kyc_documents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `document_type` ENUM('pan_card','aadhaar_front','aadhaar_back','bank_passbook','cancelled_cheque','photo','signature') NOT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `original_name` VARCHAR(255) NULL,
  `file_size` INT UNSIGNED NULL,
  `mime_type` VARCHAR(100) NULL,
  `status` ENUM('pending','verified','rejected') DEFAULT 'pending',
  `rejection_reason` TEXT NULL,
  `verified_by` BIGINT UNSIGNED NULL,
  `verified_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `kyc_docs_user_id_fk` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `user_bank_accounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `account_holder_name` VARCHAR(150) NOT NULL,
  `account_number` VARCHAR(30) NOT NULL,
  `ifsc_code` VARCHAR(15) NOT NULL,
  `bank_name` VARCHAR(150) NOT NULL,
  `branch_name` VARCHAR(150) NULL,
  `account_type` ENUM('savings','current') DEFAULT 'savings',
  `is_primary` TINYINT(1) DEFAULT 0,
  `is_verified` TINYINT(1) DEFAULT 0,
  `verified_by` BIGINT UNSIGNED NULL,
  `verified_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `bank_accounts_user_fk` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `user_nominees` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `nominee_name` VARCHAR(150) NOT NULL,
  `relationship` VARCHAR(50) NOT NULL,
  `date_of_birth` DATE NULL,
  `mobile` VARCHAR(15) NULL,
  `email` VARCHAR(191) NULL,
  `address` TEXT NULL,
  `percentage` DECIMAL(5,2) DEFAULT 100.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `nominees_user_fk` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `user_devices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `device_id` VARCHAR(255) NOT NULL,
  `device_name` VARCHAR(150) NULL,
  `device_type` VARCHAR(50) NULL,
  `browser` VARCHAR(100) NULL,
  `os` VARCHAR(100) NULL,
  `ip_address` VARCHAR(45) NULL,
  `last_used_at` TIMESTAMP NULL,
  `is_trusted` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `devices_user_fk` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `otp_verifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `mobile` VARCHAR(15) NULL,
  `email` VARCHAR(191) NULL,
  `otp` VARCHAR(10) NOT NULL,
  `type` ENUM('mobile_verify','email_verify','login','password_reset','withdrawal') NOT NULL,
  `expires_at` TIMESTAMP NOT NULL,
  `used_at` TIMESTAMP NULL,
  `attempts` TINYINT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `otp_mobile_idx` (`mobile`),
  KEY `otp_email_idx` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- ROLES & PERMISSIONS (RBAC)
-- ============================================================

CREATE TABLE `roles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `is_system` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `permissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) NOT NULL,
  `module` VARCHAR(100) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `role_permissions` (
  `role_id` BIGINT UNSIGNED NOT NULL,
  `permission_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `user_roles` (
  `user_id` BIGINT UNSIGNED NOT NULL,
  `role_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`user_id`,`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- INVESTMENT PLANS (Admin Editable)
-- ============================================================

CREATE TABLE `investment_plan_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  `icon` VARCHAR(100) NULL,
  `sort_order` TINYINT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `investment_plans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` BIGINT UNSIGNED NULL,
  `name` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(200) NOT NULL,
  `plan_type` ENUM('fixed_return','monthly_income','land_development','rental_income','lockin','flexible','government_project') NOT NULL,
  `description` TEXT NULL,
  `short_description` VARCHAR(500) NULL,
  `roi_percentage` DECIMAL(10,4) NOT NULL COMMENT 'Annual ROI %',
  `roi_type` ENUM('fixed','variable','slab') DEFAULT 'fixed',
  `payout_frequency` ENUM('monthly','quarterly','yearly','on_maturity','weekly') DEFAULT 'monthly',
  `lock_duration_days` INT DEFAULT 0,
  `min_amount` DECIMAL(15,2) NOT NULL,
  `max_amount` DECIMAL(15,2) NULL,
  `min_duration_months` INT DEFAULT 1,
  `max_duration_months` INT NULL,
  `is_principal_withdrawable` TINYINT(1) DEFAULT 0,
  `early_exit_penalty_percentage` DECIMAL(5,2) DEFAULT 0,
  `auto_reinvest` TINYINT(1) DEFAULT 0,
  `banner_image` VARCHAR(500) NULL,
  `brochure_pdf` VARCHAR(500) NULL,
  `terms_conditions` LONGTEXT NULL,
  `risk_level` ENUM('low','medium','high') DEFAULT 'medium',
  `target_city` VARCHAR(100) NULL COMMENT 'Nagpur, Pune, Mumbai, etc.',
  `government_scheme_ref` VARCHAR(500) NULL,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `total_slots` INT NULL COMMENT 'NULL = unlimited',
  `filled_slots` INT DEFAULT 0,
  `sort_order` TINYINT DEFAULT 0,
  `created_by` BIGINT UNSIGNED NULL,
  `updated_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `plans_category_fk` (`category_id`),
  KEY `plans_type_idx` (`plan_type`),
  KEY `plans_city_idx` (`target_city`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `plan_roi_slabs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plan_id` BIGINT UNSIGNED NOT NULL,
  `min_amount` DECIMAL(15,2) NOT NULL,
  `max_amount` DECIMAL(15,2) NULL,
  `roi_percentage` DECIMAL(10,4) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `roi_slabs_plan_fk` (`plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- FEATURED PROJECTS (Admin Editable — Pan-India)
-- ============================================================

CREATE TABLE `featured_projects` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(300) NOT NULL,
  `slug` VARCHAR(300) NOT NULL,
  `project_type` ENUM('sez','corridor','metro','smart_city','industrial_park','infrastructure','housing','agriculture','township','it_park','other') NOT NULL,
  `announced_by` VARCHAR(200) NULL COMMENT 'Authority / body name (optional, admin-editable)',
  `announcement_date` DATE NULL,
  `project_value_cr` DECIMAL(15,2) NULL COMMENT 'Value in Crores INR',
  `location` VARCHAR(500) NULL,
  `city` VARCHAR(100) DEFAULT 'Nagpur',
  `districts_covered` JSON NULL,
  `expected_jobs` INT NULL,
  `description` LONGTEXT NULL,
  `investment_opportunity` LONGTEXT NULL COMMENT 'How Vanguard Group links to this project',
  `expected_roi_min` DECIMAL(5,2) NULL,
  `expected_roi_max` DECIMAL(5,2) NULL,
  `project_status` ENUM('announced','approved','under_construction','completed','operational') DEFAULT 'announced',
  `start_date` DATE NULL,
  `expected_completion` DATE NULL,
  `banner_image` VARCHAR(500) NULL,
  `documents` JSON NULL,
  `official_link` VARCHAR(500) NULL,
  `linked_plan_id` BIGINT UNSIGNED NULL,
  `is_featured` TINYINT(1) DEFAULT 1,
  `is_active` TINYINT(1) DEFAULT 1,
  `meta_title` VARCHAR(300) NULL,
  `meta_description` TEXT NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `updated_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- INVESTMENTS (User Investments)
-- ============================================================

CREATE TABLE `investments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `investment_id` VARCHAR(30) UNIQUE NOT NULL COMMENT 'VG-INV-XXXXXXXX',
  `user_id` BIGINT UNSIGNED NOT NULL,
  `plan_id` BIGINT UNSIGNED NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `duration_months` INT NOT NULL,
  `roi_percentage` DECIMAL(10,4) NOT NULL,
  `expected_return` DECIMAL(15,2) NOT NULL,
  `total_payout_expected` DECIMAL(15,2) NOT NULL,
  `payout_frequency` ENUM('monthly','quarterly','yearly','on_maturity','weekly') NOT NULL,
  `start_date` DATE NOT NULL,
  `maturity_date` DATE NOT NULL,
  `next_payout_date` DATE NULL,
  `payment_method` ENUM('razorpay','bank_transfer','upi','crypto','wallet') NOT NULL,
  `payment_reference` VARCHAR(255) NULL,
  `payment_status` ENUM('pending','processing','confirmed','failed') DEFAULT 'pending',
  `payment_confirmed_at` TIMESTAMP NULL,
  `status` ENUM('pending','active','paused','matured','cancelled','foreclosed') DEFAULT 'pending',
  `total_earned` DECIMAL(15,2) DEFAULT 0,
  `payouts_count` INT DEFAULT 0,
  `auto_reinvest` TINYINT(1) DEFAULT 0,
  `reinvest_to_plan_id` BIGINT UNSIGNED NULL,
  `cancelled_at` TIMESTAMP NULL,
  `cancellation_reason` TEXT NULL,
  `penalty_amount` DECIMAL(15,2) DEFAULT 0,
  `approved_by` BIGINT UNSIGNED NULL,
  `approved_at` TIMESTAMP NULL,
  `invoice_path` VARCHAR(500) NULL,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `investments_user_fk` (`user_id`),
  KEY `investments_plan_fk` (`plan_id`),
  KEY `investments_status_idx` (`status`),
  KEY `investments_payment_status_idx` (`payment_status`),
  KEY `investments_next_payout_idx` (`next_payout_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `investment_payouts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `investment_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `payout_number` INT NOT NULL,
  `scheduled_date` DATE NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `principal_component` DECIMAL(15,2) DEFAULT 0,
  `interest_component` DECIMAL(15,2) DEFAULT 0,
  `tds_deducted` DECIMAL(15,2) DEFAULT 0,
  `net_amount` DECIMAL(15,2) NOT NULL,
  `status` ENUM('scheduled','processing','paid','failed','skipped') DEFAULT 'scheduled',
  `paid_at` TIMESTAMP NULL,
  `wallet_credited` TINYINT(1) DEFAULT 0,
  `transaction_id` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `payouts_investment_fk` (`investment_id`),
  KEY `payouts_user_fk` (`user_id`),
  KEY `payouts_scheduled_idx` (`scheduled_date`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- WALLET SYSTEM
-- ============================================================

CREATE TABLE `wallets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `wallet_type` ENUM('main','deposit','investment','referral','bonus') NOT NULL,
  `balance` DECIMAL(15,2) DEFAULT 0.00,
  `locked_balance` DECIMAL(15,2) DEFAULT 0.00 COMMENT 'Funds locked/reserved',
  `total_credited` DECIMAL(15,2) DEFAULT 0.00,
  `total_debited` DECIMAL(15,2) DEFAULT 0.00,
  `currency` VARCHAR(5) DEFAULT 'INR',
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wallets_user_type_unique` (`user_id`, `wallet_type`),
  KEY `wallets_user_fk` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `wallet_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `txn_id` VARCHAR(40) UNIQUE NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `wallet_id` BIGINT UNSIGNED NOT NULL,
  `wallet_type` ENUM('main','deposit','investment','referral','bonus') NOT NULL,
  `type` ENUM('credit','debit') NOT NULL,
  `category` ENUM('deposit','withdrawal','investment','roi_payout','referral_commission','bonus','transfer_in','transfer_out','refund','penalty','admin_adjustment') NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `balance_before` DECIMAL(15,2) NOT NULL,
  `balance_after` DECIMAL(15,2) NOT NULL,
  `reference_type` VARCHAR(100) NULL,
  `reference_id` BIGINT UNSIGNED NULL,
  `description` TEXT NULL,
  `narration` VARCHAR(500) NULL,
  `status` ENUM('pending','completed','failed','reversed') DEFAULT 'completed',
  `performed_by` BIGINT UNSIGNED NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `wallet_txn_user_fk` (`user_id`),
  KEY `wallet_txn_wallet_fk` (`wallet_id`),
  KEY `wallet_txn_category_idx` (`category`),
  KEY `wallet_txn_created_idx` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- DEPOSITS / PAYMENTS
-- ============================================================

CREATE TABLE `deposits` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `deposit_id` VARCHAR(30) UNIQUE NOT NULL COMMENT 'VG-DEP-XXXXXXXX',
  `user_id` BIGINT UNSIGNED NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `method` ENUM('razorpay','bank_transfer','upi','qr_code','crypto_usdt_trc20','crypto_usdt_erc20') NOT NULL,
  `razorpay_order_id` VARCHAR(100) NULL,
  `razorpay_payment_id` VARCHAR(100) NULL,
  `razorpay_signature` VARCHAR(500) NULL,
  `bank_ref_number` VARCHAR(100) NULL,
  `utr_number` VARCHAR(100) NULL,
  `crypto_wallet_address` VARCHAR(255) NULL,
  `crypto_txn_hash` VARCHAR(255) NULL,
  `crypto_network` ENUM('TRC20','ERC20') NULL,
  `crypto_amount` DECIMAL(20,8) NULL,
  `crypto_rate_inr` DECIMAL(15,4) NULL,
  `payment_proof` VARCHAR(500) NULL,
  `status` ENUM('pending','processing','completed','failed','cancelled','expired') DEFAULT 'pending',
  `admin_note` TEXT NULL,
  `verified_by` BIGINT UNSIGNED NULL,
  `verified_at` TIMESTAMP NULL,
  `wallet_credited` TINYINT(1) DEFAULT 0,
  `wallet_credit_txn_id` BIGINT UNSIGNED NULL,
  `expires_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `deposits_user_fk` (`user_id`),
  KEY `deposits_status_idx` (`status`),
  KEY `deposits_method_idx` (`method`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- WITHDRAWALS
-- ============================================================

CREATE TABLE `withdrawals` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `withdrawal_id` VARCHAR(30) UNIQUE NOT NULL COMMENT 'VG-WDR-XXXXXXXX',
  `user_id` BIGINT UNSIGNED NOT NULL,
  `bank_account_id` BIGINT UNSIGNED NOT NULL,
  `wallet_type` ENUM('main','referral','bonus') DEFAULT 'main',
  `amount` DECIMAL(15,2) NOT NULL,
  `tds_percentage` DECIMAL(5,2) DEFAULT 0,
  `tds_amount` DECIMAL(15,2) DEFAULT 0,
  `net_amount` DECIMAL(15,2) NOT NULL,
  `type` ENUM('earnings','referral_commission','principal') NOT NULL,
  `status` ENUM('pending','approved','processing','completed','rejected','cancelled') DEFAULT 'pending',
  `utr_number` VARCHAR(100) NULL,
  `payment_reference` VARCHAR(255) NULL,
  `rejection_reason` TEXT NULL,
  `admin_note` TEXT NULL,
  `approved_by` BIGINT UNSIGNED NULL,
  `approved_at` TIMESTAMP NULL,
  `processed_at` TIMESTAMP NULL,
  `completed_at` TIMESTAMP NULL,
  `otp_verified` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `withdrawals_user_fk` (`user_id`),
  KEY `withdrawals_status_idx` (`status`),
  KEY `withdrawals_bank_fk` (`bank_account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `withdrawal_settings` (
  `id` TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `is_enabled` TINYINT(1) DEFAULT 1,
  `min_amount` DECIMAL(15,2) DEFAULT 500.00,
  `max_amount_per_day` DECIMAL(15,2) DEFAULT 100000.00,
  `auto_approve` TINYINT(1) DEFAULT 0,
  `auto_approve_max_amount` DECIMAL(15,2) DEFAULT 5000.00,
  `processing_days` VARCHAR(100) DEFAULT 'Mon,Tue,Wed,Thu,Fri',
  `processing_time_from` TIME DEFAULT '10:00:00',
  `processing_time_to` TIME DEFAULT '17:00:00',
  `tds_percentage` DECIMAL(5,2) DEFAULT 10.00,
  `tds_threshold_yearly` DECIMAL(15,2) DEFAULT 40000.00,
  `withdrawal_cooldown_hours` INT DEFAULT 24,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- REFERRAL SYSTEM (Multi-level)
-- ============================================================

CREATE TABLE `referral_settings` (
  `id` TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `max_levels` TINYINT DEFAULT 1,
  `is_active` TINYINT(1) DEFAULT 1,
  `updated_by` BIGINT UNSIGNED NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `referral_level_configs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `level` TINYINT NOT NULL,
  `commission_percentage` DECIMAL(5,2) NOT NULL,
  `min_investment_amount` DECIMAL(15,2) DEFAULT 0,
  `bonus_amount` DECIMAL(15,2) DEFAULT 0 COMMENT 'Flat bonus on first investment',
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `referral_level_unique` (`level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `referrals` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `referrer_id` BIGINT UNSIGNED NOT NULL,
  `referred_id` BIGINT UNSIGNED NOT NULL,
  `level` TINYINT NOT NULL DEFAULT 1,
  `investment_id` BIGINT UNSIGNED NULL,
  `commission_rate` DECIMAL(5,2) NOT NULL,
  `commission_amount` DECIMAL(15,2) DEFAULT 0,
  `investment_amount` DECIMAL(15,2) DEFAULT 0,
  `status` ENUM('pending','earned','paid','cancelled') DEFAULT 'pending',
  `wallet_credited` TINYINT(1) DEFAULT 0,
  `credit_txn_id` BIGINT UNSIGNED NULL,
  `earned_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `referrals_referrer_fk` (`referrer_id`),
  KEY `referrals_referred_fk` (`referred_id`),
  KEY `referrals_investment_fk` (`investment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- NOTIFICATIONS
-- ============================================================

CREATE TABLE `notification_templates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) UNIQUE NOT NULL,
  `channels` JSON NULL COMMENT '["email","sms","telegram","in_app"]',
  `email_subject` VARCHAR(300) NULL,
  `email_body` LONGTEXT NULL,
  `sms_body` TEXT NULL,
  `telegram_body` TEXT NULL,
  `in_app_title` VARCHAR(300) NULL,
  `in_app_body` TEXT NULL,
  `variables` JSON NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `template_id` BIGINT UNSIGNED NULL,
  `type` VARCHAR(100) NOT NULL,
  `title` VARCHAR(300) NOT NULL,
  `body` TEXT NOT NULL,
  `channel` ENUM('email','sms','telegram','in_app','push') NOT NULL,
  `data` JSON NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `read_at` TIMESTAMP NULL,
  `sent_at` TIMESTAMP NULL,
  `failed_at` TIMESTAMP NULL,
  `error_message` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `notifications_user_fk` (`user_id`),
  KEY `notifications_read_idx` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SMS & EMAIL LOGS (dvhosting OTP / notification tracking)
-- ============================================================

CREATE TABLE `sms_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `mobile` VARCHAR(15) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('otp','notification','marketing','alert') DEFAULT 'otp',
  `provider` VARCHAR(50) DEFAULT 'dvhosting',
  `status` ENUM('pending','sent','failed','delivered') DEFAULT 'pending',
  `provider_response` TEXT NULL,
  `provider_message_id` VARCHAR(100) NULL,
  `cost` DECIMAL(8,4) NULL,
  `sent_at` TIMESTAMP NULL,
  `delivered_at` TIMESTAMP NULL,
  `failed_at` TIMESTAMP NULL,
  `error_message` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `sms_logs_user_idx` (`user_id`),
  KEY `sms_logs_mobile_idx` (`mobile`),
  KEY `sms_logs_status_idx` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `email_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `to_email` VARCHAR(191) NOT NULL,
  `to_name` VARCHAR(150) NULL,
  `subject` VARCHAR(500) NOT NULL,
  `body` LONGTEXT NULL,
  `type` ENUM('otp','notification','invoice','kyc','marketing','alert') DEFAULT 'notification',
  `status` ENUM('pending','sent','failed','bounced') DEFAULT 'pending',
  `mailer` VARCHAR(50) DEFAULT 'smtp',
  `message_id` VARCHAR(255) NULL,
  `error_message` TEXT NULL,
  `sent_at` TIMESTAMP NULL,
  `failed_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `email_logs_user_idx` (`user_id`),
  KEY `email_logs_email_idx` (`to_email`),
  KEY `email_logs_status_idx` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- VIDEO MANAGEMENT (Admin CRUD — User Gallery with KYC gate)
-- ============================================================

CREATE TABLE `video_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) UNIQUE NOT NULL,
  `description` TEXT NULL,
  `icon` VARCHAR(100) NULL,
  `sort_order` TINYINT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `videos` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` BIGINT UNSIGNED NULL,
  `title` VARCHAR(400) NOT NULL,
  `slug` VARCHAR(400) UNIQUE NOT NULL,
  `description` TEXT NULL,
  `video_type` ENUM('youtube','vimeo','upload') NOT NULL DEFAULT 'youtube',
  `video_url` VARCHAR(1000) NULL COMMENT 'Full URL for YouTube/Vimeo',
  `video_id` VARCHAR(100) NULL COMMENT 'Extracted YouTube/Vimeo ID',
  `file_path` VARCHAR(500) NULL COMMENT 'For uploaded videos',
  `thumbnail_url` VARCHAR(500) NULL COMMENT 'Auto-generated or admin uploaded',
  `duration_seconds` INT NULL,
  `requires_kyc` TINYINT(1) DEFAULT 0 COMMENT '1 = only KYC-approved users can view',
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `view_count` INT DEFAULT 0,
  `sort_order` TINYINT DEFAULT 0,
  `tags` JSON NULL,
  `uploaded_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `videos_category_fk` (`category_id`),
  KEY `videos_featured_idx` (`is_featured`, `is_active`),
  KEY `videos_kyc_idx` (`requires_kyc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SUPPORT TICKETS
-- ============================================================

CREATE TABLE `support_tickets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` VARCHAR(20) UNIQUE NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `subject` VARCHAR(300) NOT NULL,
  `category` ENUM('deposit','withdrawal','investment','kyc','referral','technical','general') NOT NULL,
  `priority` ENUM('low','medium','high','urgent') DEFAULT 'medium',
  `status` ENUM('open','in_progress','waiting_user','resolved','closed') DEFAULT 'open',
  `assigned_to` BIGINT UNSIGNED NULL,
  `resolved_at` TIMESTAMP NULL,
  `closed_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tickets_user_fk` (`user_id`),
  KEY `tickets_status_idx` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `support_ticket_replies` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `is_staff` TINYINT(1) DEFAULT 0,
  `message` LONGTEXT NOT NULL,
  `attachments` JSON NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ticket_replies_ticket_fk` (`ticket_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- DOCUMENTS
-- ============================================================

CREATE TABLE `documents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(300) NOT NULL,
  `slug` VARCHAR(300) NOT NULL,
  `category` ENUM('investment_report','company_report','brochure','land_document','newsletter','compliance','government_project','other') NOT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `file_size` INT UNSIGNED NULL,
  `thumbnail` VARCHAR(500) NULL,
  `description` TEXT NULL,
  `linked_project_id` BIGINT UNSIGNED NULL,
  `is_public` TINYINT(1) DEFAULT 0,
  `requires_login` TINYINT(1) DEFAULT 1,
  `download_count` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `uploaded_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- BLOGS & NEWS
-- ============================================================

CREATE TABLE `blog_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) UNIQUE NOT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `blogs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` BIGINT UNSIGNED NULL,
  `title` VARCHAR(400) NOT NULL,
  `slug` VARCHAR(400) UNIQUE NOT NULL,
  `excerpt` TEXT NULL,
  `content` LONGTEXT NOT NULL,
  `featured_image` VARCHAR(500) NULL,
  `type` ENUM('blog','news','announcement') DEFAULT 'blog',
  `tags` JSON NULL,
  `author_id` BIGINT UNSIGNED NULL,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_published` TINYINT(1) DEFAULT 0,
  `published_at` TIMESTAMP NULL,
  `views` INT DEFAULT 0,
  `meta_title` VARCHAR(300) NULL,
  `meta_description` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SETTINGS & CONFIGURATIONS (Admin Editable)
-- ============================================================

CREATE TABLE `settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group` VARCHAR(100) NOT NULL,
  `key` VARCHAR(200) NOT NULL,
  `value` LONGTEXT NULL,
  `type` ENUM('text','textarea','boolean','json','number','file','color') DEFAULT 'text',
  `label` VARCHAR(300) NULL,
  `description` TEXT NULL,
  `is_public` TINYINT(1) DEFAULT 0,
  `updated_by` BIGINT UNSIGNED NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_group_key_unique` (`group`, `key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- CITY / LOCATION MANAGEMENT
-- ============================================================

CREATE TABLE `cities` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `state` VARCHAR(100) DEFAULT 'Maharashtra',
  `is_primary` TINYINT(1) DEFAULT 0 COMMENT '1 = Nagpur (primary target)',
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` TINYINT DEFAULT 0,
  `latitude` DECIMAL(10,7) NULL,
  `longitude` DECIMAL(10,7) NULL,
  `description` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- AUDIT LOGS
-- ============================================================

CREATE TABLE `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `action` VARCHAR(200) NOT NULL,
  `model_type` VARCHAR(150) NULL,
  `model_id` BIGINT UNSIGNED NULL,
  `old_values` JSON NULL,
  `new_values` JSON NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` TEXT NULL,
  `url` VARCHAR(1000) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_idx` (`user_id`),
  KEY `audit_logs_action_idx` (`action`),
  KEY `audit_logs_created_idx` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `type` ENUM('login','logout','deposit','withdrawal','investment','kyc','profile_update','password_change','2fa','admin_action') NOT NULL,
  `description` TEXT NULL,
  `ip_address` VARCHAR(45) NULL,
  `device` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `activity_logs_user_idx` (`user_id`),
  KEY `activity_logs_type_idx` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TESTIMONIALS & REVIEWS
-- ============================================================

CREATE TABLE `testimonials` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `name` VARCHAR(150) NOT NULL,
  `city` VARCHAR(100) DEFAULT 'Nagpur',
  `designation` VARCHAR(200) NULL,
  `photo` VARCHAR(500) NULL,
  `rating` TINYINT DEFAULT 5,
  `review` TEXT NOT NULL,
  `video_url` VARCHAR(500) NULL,
  `type` ENUM('text','video') DEFAULT 'text',
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_approved` TINYINT(1) DEFAULT 0,
  `sort_order` TINYINT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- FAQS
-- ============================================================

CREATE TABLE `faqs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category` VARCHAR(100) NULL,
  `question` TEXT NOT NULL,
  `answer` LONGTEXT NOT NULL,
  `sort_order` TINYINT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- LEADS / INQUIRIES
-- ============================================================

CREATE TABLE `leads` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(191) NULL,
  `mobile` VARCHAR(15) NOT NULL,
  `city` VARCHAR(100) DEFAULT 'Nagpur',
  `type` ENUM('inquiry','callback','newsletter') DEFAULT 'inquiry',
  `message` TEXT NULL,
  `investment_interest` DECIMAL(15,2) NULL,
  `plan_interest` VARCHAR(200) NULL,
  `utm_source` VARCHAR(100) NULL,
  `utm_medium` VARCHAR(100) NULL,
  `utm_campaign` VARCHAR(100) NULL,
  `status` ENUM('new','contacted','converted','not_interested','invalid') DEFAULT 'new',
  `assigned_to` BIGINT UNSIGNED NULL,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `leads_status_idx` (`status`),
  KEY `leads_city_idx` (`city`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- CRYPTO WALLET ADDRESSES (System managed)
-- ============================================================

CREATE TABLE `crypto_wallet_addresses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `network` ENUM('TRC20','ERC20') NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `label` VARCHAR(100) NULL,
  `qr_code_path` VARCHAR(500) NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- PDF INVOICES
-- ============================================================

CREATE TABLE `invoices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_number` VARCHAR(30) UNIQUE NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `investment_id` BIGINT UNSIGNED NULL,
  `type` ENUM('investment','payout','withdrawal') NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `pdf_path` VARCHAR(500) NULL,
  `emailed_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `invoices_user_fk` (`user_id`),
  KEY `invoices_investment_fk` (`investment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- LARAVEL REQUIRED TABLES (sessions, jobs, cache)
-- SESSION_DRIVER=database | QUEUE_CONNECTION=database | CACHE_DRIVER=file
-- ============================================================

CREATE TABLE `sessions` (
  `id` VARCHAR(255) NOT NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` TEXT NULL,
  `payload` LONGTEXT NOT NULL,
  `last_activity` INT NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_idx` (`user_id`),
  KEY `sessions_last_activity_idx` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `queue` VARCHAR(255) NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `attempts` TINYINT UNSIGNED NOT NULL,
  `reserved_at` INT UNSIGNED NULL,
  `available_at` INT UNSIGNED NOT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_idx` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `job_batches` (
  `id` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `total_jobs` INT NOT NULL,
  `pending_jobs` INT NOT NULL,
  `failed_jobs` INT NOT NULL,
  `failed_job_ids` LONGTEXT NOT NULL,
  `options` MEDIUMTEXT NULL,
  `cancelled_at` INT NULL,
  `created_at` INT NOT NULL,
  `finished_at` INT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `failed_jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` VARCHAR(255) NOT NULL,
  `connection` TEXT NOT NULL,
  `queue` TEXT NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `exception` LONGTEXT NOT NULL,
  `failed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cache` (
  `key` VARCHAR(255) NOT NULL,
  `value` MEDIUMTEXT NOT NULL,
  `expiration` INT NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cache_locks` (
  `key` VARCHAR(255) NOT NULL,
  `owner` VARCHAR(255) NOT NULL,
  `expiration` INT NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- FOREIGN KEYS
-- ============================================================

ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_referred_by` FOREIGN KEY (`referred_by`) REFERENCES `users`(`id`) ON DELETE SET NULL;

ALTER TABLE `user_kyc_documents`
  ADD CONSTRAINT `fk_kyc_docs_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;

ALTER TABLE `user_bank_accounts`
  ADD CONSTRAINT `fk_bank_accounts_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;

ALTER TABLE `user_nominees`
  ADD CONSTRAINT `fk_nominees_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;

ALTER TABLE `user_devices`
  ADD CONSTRAINT `fk_devices_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;

ALTER TABLE `role_permissions`
  ADD CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rp_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions`(`id`) ON DELETE CASCADE;

ALTER TABLE `user_roles`
  ADD CONSTRAINT `fk_ur_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ur_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE;

ALTER TABLE `investment_plans`
  ADD CONSTRAINT `fk_plans_category` FOREIGN KEY (`category_id`) REFERENCES `investment_plan_categories`(`id`) ON DELETE SET NULL;

ALTER TABLE `plan_roi_slabs`
  ADD CONSTRAINT `fk_roi_slabs_plan` FOREIGN KEY (`plan_id`) REFERENCES `investment_plans`(`id`) ON DELETE CASCADE;

ALTER TABLE `investments`
  ADD CONSTRAINT `fk_investments_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`),
  ADD CONSTRAINT `fk_investments_plan` FOREIGN KEY (`plan_id`) REFERENCES `investment_plans`(`id`);

ALTER TABLE `investment_payouts`
  ADD CONSTRAINT `fk_payouts_investment` FOREIGN KEY (`investment_id`) REFERENCES `investments`(`id`),
  ADD CONSTRAINT `fk_payouts_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`);

ALTER TABLE `wallets`
  ADD CONSTRAINT `fk_wallets_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;

ALTER TABLE `wallet_transactions`
  ADD CONSTRAINT `fk_wallet_txn_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`),
  ADD CONSTRAINT `fk_wallet_txn_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallets`(`id`);

ALTER TABLE `deposits`
  ADD CONSTRAINT `fk_deposits_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`);

ALTER TABLE `withdrawals`
  ADD CONSTRAINT `fk_withdrawals_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`),
  ADD CONSTRAINT `fk_withdrawals_bank` FOREIGN KEY (`bank_account_id`) REFERENCES `user_bank_accounts`(`id`);

ALTER TABLE `referrals`
  ADD CONSTRAINT `fk_referrals_referrer` FOREIGN KEY (`referrer_id`) REFERENCES `users`(`id`),
  ADD CONSTRAINT `fk_referrals_referred` FOREIGN KEY (`referred_id`) REFERENCES `users`(`id`),
  ADD CONSTRAINT `fk_referrals_investment` FOREIGN KEY (`investment_id`) REFERENCES `investments`(`id`) ON DELETE SET NULL;

ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;

ALTER TABLE `support_tickets`
  ADD CONSTRAINT `fk_tickets_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`);

ALTER TABLE `support_ticket_replies`
  ADD CONSTRAINT `fk_ticket_replies_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets`(`id`) ON DELETE CASCADE;

ALTER TABLE `featured_projects`
  ADD CONSTRAINT `fk_featured_projects_plan` FOREIGN KEY (`linked_plan_id`) REFERENCES `investment_plans`(`id`) ON DELETE SET NULL;

ALTER TABLE `invoices`
  ADD CONSTRAINT `fk_invoices_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`),
  ADD CONSTRAINT `fk_invoices_investment` FOREIGN KEY (`investment_id`) REFERENCES `investments`(`id`) ON DELETE SET NULL;

ALTER TABLE `videos`
  ADD CONSTRAINT `fk_videos_category` FOREIGN KEY (`category_id`) REFERENCES `video_categories`(`id`) ON DELETE SET NULL;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Roles
INSERT INTO `roles` (`name`, `slug`, `is_system`) VALUES
('Super Admin', 'super-admin', 1),
('Admin', 'admin', 1),
('Support Staff', 'support', 1),
('Finance Manager', 'finance', 1),
('Investor', 'investor', 1);

-- Default Admin User (password: Admin@123456 — CHANGE THIS BEFORE LAUNCH)
INSERT INTO `users` (`name`, `email`, `mobile`, `password`, `referral_code`, `kyc_status`, `status`, `email_verified_at`, `mobile_verified_at`) VALUES
('Super Admin', 'admin@vanguardgroup.in', '9999999999', '$2y$12$G0h7EXpXH3Ke4Z2cIE8r2.RVfumk5sI1QLVDpKvWoVKaM5kZfCKJi', 'ADMIN001', 'approved', 'active', NOW(), NOW());

-- Assign super-admin role to admin user
INSERT INTO `user_roles` (`user_id`, `role_id`) SELECT 1, id FROM `roles` WHERE `slug` = 'super-admin';

-- Cities (Nagpur first, then expand)
INSERT INTO `cities` (`name`, `state`, `is_primary`, `sort_order`) VALUES
('Nagpur', 'Maharashtra', 1, 1),
('Pune', 'Maharashtra', 0, 2),
('Mumbai', 'Maharashtra', 0, 3),
('Nashik', 'Maharashtra', 0, 4),
('Aurangabad', 'Maharashtra', 0, 5),
('Amravati', 'Maharashtra', 0, 6),
('Nanded', 'Maharashtra', 0, 7),
('Kolhapur', 'Maharashtra', 0, 8);

-- Investment Plan Categories
INSERT INTO `investment_plan_categories` (`name`, `slug`, `sort_order`) VALUES
('Fixed Return', 'fixed-return', 1),
('Monthly Income', 'monthly-income', 2),
('Land Development', 'land-development', 3),
('Rental Income', 'rental-income', 4),
('Lock-in Plans', 'lock-in', 5),
('Government Projects', 'government-projects', 6),
('Flexible Plans', 'flexible', 7);

-- Featured Investment Projects (Pan-India, Nagpur primary)
INSERT INTO `featured_projects` (`name`, `slug`, `project_type`, `announced_by`, `project_value_cr`, `location`, `city`, `description`, `investment_opportunity`, `expected_roi_min`, `expected_roi_max`, `project_status`, `is_featured`) VALUES
('MIHAN SEZ — Nagpur Multi-modal International Hub', 'mihan-sez-nagpur', 'sez', 'MIHAN India Ltd / AAI', 35000.00, 'Nagpur Airport Zone, Nagpur', 'Nagpur', 'Asia\'s largest integrated airport city featuring SEZ zones for aerospace, IT, pharma, and logistics. Operational with 100+ companies already set up.', 'Invest in commercial and industrial plots adjacent to MIHAN SEZ. 18-22% annual appreciation expected as MIHAN scales up. Vanguard channels investor capital into MIHAN-linked industrial development.', 14.00, 22.00, 'operational', 1),
('Samruddhi Mahamarg Corridor Investment Zone', 'samruddhi-mahamarg-corridor', 'corridor', 'MSRDC', 55000.00, 'Nagpur–Mumbai Expressway Corridor', 'Nagpur', '701 km expressway connecting Nagpur to Mumbai with 24 Smart City nodes being developed along the corridor.', 'Land parcels and commercial development along the Samruddhi corridor. High-growth agricultural-to-commercial conversion zones near Nagpur. 12–18% annual returns projected.', 12.00, 18.00, 'operational', 1),
('Nagpur Metro Rail Phase 2 Expansion', 'nagpur-metro-phase-2', 'metro', 'Maharashtra Metro Rail Corporation', 8000.00, 'Nagpur City Metro Network', 'Nagpur', 'Nagpur Metro Phase 2 — 43.8 km with 32 new stations connecting MIHAN, Airport, and IT hubs to city centre.', 'Transit-oriented development (TOD) investments near upcoming metro stations. Commercial property near Hingna, Butibori, and Wardha Road corridors. 15-20% appreciation expected.', 15.00, 20.00, 'under_construction', 1),
('Butibori MIDC Industrial Park Expansion', 'butibori-midc-expansion', 'industrial_park', 'MIDC', 12000.00, 'Butibori, Nagpur', 'Nagpur', 'MIDC Butibori expansion — 2500 acres of industrial plots for manufacturing, logistics, and warehousing.', 'Industrial shed and plot investment in Butibori MIDC. Leasing income from manufacturing units. 13-17% annual returns from industrial rental income.', 13.00, 17.00, 'approved', 1),
('Pune IT Township — Hinjewadi Phase 4', 'pune-hinjewadi-phase-4', 'it_park', 'MIDC / Rajiv Gandhi IT Park', 9500.00, 'Hinjewadi, Pune', 'Pune', 'Phase 4 of Hinjewadi IT Park — 400 acres of commercial office, residential, and retail development serving 2.5 lakh IT professionals.', 'Commercial and residential plot investment in Pune\'s largest IT hub. High rental demand from IT sector. 14-18% returns.', 14.00, 18.00, 'under_construction', 1);

-- Withdrawal Settings (default)
INSERT INTO `withdrawal_settings` (`is_enabled`, `min_amount`, `max_amount_per_day`, `auto_approve`, `auto_approve_max_amount`, `tds_percentage`) VALUES
(1, 500.00, 100000.00, 0, 5000.00, 10.00);

-- Referral Settings (1-level only — direct referral commission)
INSERT INTO `referral_settings` (`max_levels`) VALUES (1);
INSERT INTO `referral_level_configs` (`level`, `commission_percentage`, `bonus_amount`) VALUES
(1, 5.00, 500.00);

-- Video Categories
INSERT INTO `video_categories` (`name`, `slug`, `sort_order`) VALUES
('Investment Education', 'investment-education', 1),
('Project Updates', 'project-updates', 2),
('Investor Testimonials', 'investor-testimonials', 3),
('Company News', 'company-news', 4),
('KYC & Onboarding', 'kyc-onboarding', 5);

-- Core Company Settings
INSERT INTO `settings` (`group`, `key`, `value`, `type`, `label`, `is_public`) VALUES
('company', 'name', 'Vanguard Group', 'text', 'Company Name', 1),
('company', 'tagline', 'Invest Smart. Grow Together. Nagpur First.', 'text', 'Tagline', 1),
('company', 'email', 'info@vanguardgroup.in', 'text', 'Company Email', 1),
('company', 'phone', '+91-712-1234567', 'text', 'Company Phone', 1),
('company', 'whatsapp', '+91-712-1234567', 'text', 'WhatsApp Number', 1),
('company', 'address', 'Vanguard Group, MIHAN Road, Nagpur - 440025, Maharashtra, India', 'textarea', 'Address', 1),
('company', 'city', 'Nagpur', 'text', 'Primary City', 1),
('company', 'cin', 'U65990MH2024PLC123456', 'text', 'CIN Number', 1),
('company', 'gstin', '27AAAAA0000A1Z5', 'text', 'GSTIN', 1),
('company', 'logo', '', 'file', 'Company Logo', 1),
('company', 'favicon', '', 'file', 'Favicon', 0),
('company', 'facebook', '', 'text', 'Facebook URL', 1),
('company', 'instagram', '', 'text', 'Instagram URL', 1),
('company', 'youtube', '', 'text', 'YouTube URL', 1);

-- OTP Settings (admin-controlled)
INSERT INTO `settings` (`group`, `key`, `value`, `type`, `label`) VALUES
('otp', 'enabled', '1', 'boolean', 'OTP Required for Signup'),
('otp', 'channel', 'sms', 'text', 'OTP Channel (sms / email / both)'),
('otp', 'length', '6', 'number', 'OTP Length'),
('otp', 'expiry_minutes', '10', 'number', 'OTP Expiry (minutes)'),
('otp', 'max_attempts', '3', 'number', 'Max Attempts Before Lockout'),
('otp', 'resend_cooldown_seconds', '60', 'number', 'Resend Cooldown (seconds)'),
('otp', 'login_otp_enabled', '0', 'boolean', 'OTP Required for Login'),
('otp', 'withdrawal_otp_enabled', '1', 'boolean', 'OTP Required for Withdrawal');

-- SMS Settings (dvhosting SMS API)
INSERT INTO `settings` (`group`, `key`, `value`, `type`, `label`) VALUES
('sms', 'provider', 'dvhosting', 'text', 'SMS Provider'),
('sms', 'api_url', 'https://dvhosting.in/api/sms/send', 'text', 'SMS API URL'),
('sms', 'username', '', 'text', 'dvhosting SMS Username'),
('sms', 'password', '', 'text', 'dvhosting SMS Password'),
('sms', 'sender_id', 'VNGRDG', 'text', 'SMS Sender ID (6 chars)'),
('sms', 'route', '4', 'text', 'SMS Route (4 = transactional)'),
('sms', 'enabled', '1', 'boolean', 'SMS Sending Enabled');

-- OTP SMS / Email Templates
INSERT INTO `settings` (`group`, `key`, `value`, `type`, `label`) VALUES
('otp_template', 'sms_body', 'Your Vanguard Group OTP is {otp}. Valid for {expiry} minutes. Do not share with anyone. -VanguardGroup', 'textarea', 'OTP SMS Template'),
('otp_template', 'email_subject', 'Your OTP for Vanguard Group — {otp}', 'text', 'OTP Email Subject'),
('otp_template', 'email_body', '<p>Dear {name},</p><p>Your One-Time Password (OTP) for Vanguard Group is:</p><h2>{otp}</h2><p>This OTP is valid for {expiry} minutes. Do not share it with anyone.</p><p>Regards,<br>Vanguard Group Team</p>', 'textarea', 'OTP Email Body (HTML)');

-- Razorpay Settings
INSERT INTO `settings` (`group`, `key`, `value`, `type`, `label`) VALUES
('razorpay', 'key_id', '', 'text', 'Razorpay Key ID'),
('razorpay', 'key_secret', '', 'text', 'Razorpay Key Secret'),
('razorpay', 'webhook_secret', '', 'text', 'Razorpay Webhook Secret');

-- Telegram Settings
INSERT INTO `settings` (`group`, `key`, `value`, `type`, `label`) VALUES
('telegram', 'bot_token', '', 'text', 'Telegram Bot Token'),
('telegram', 'admin_chat_id', '', 'text', 'Admin Telegram Chat ID'),
('telegram', 'enabled', '0', 'boolean', 'Telegram Alerts Enabled');

-- SMTP Settings
INSERT INTO `settings` (`group`, `key`, `value`, `type`, `label`) VALUES
('smtp', 'host', '', 'text', 'SMTP Host'),
('smtp', 'port', '587', 'text', 'SMTP Port'),
('smtp', 'username', '', 'text', 'SMTP Username'),
('smtp', 'password', '', 'text', 'SMTP Password'),
('smtp', 'from_address', 'no-reply@vanguardgroup.in', 'text', 'From Email Address'),
('smtp', 'from_name', 'Vanguard Group', 'text', 'From Name');

-- KYC Settings
INSERT INTO `settings` (`group`, `key`, `value`, `type`, `label`) VALUES
('kyc', 'auto_approve', '0', 'boolean', 'Auto Approve KYC'),
('kyc', 'pan_required', '1', 'boolean', 'PAN Card Required'),
('kyc', 'aadhaar_optional', '1', 'boolean', 'Aadhaar Optional');

-- Investment Settings
INSERT INTO `settings` (`group`, `key`, `value`, `type`, `label`) VALUES
('investment', 'min_deposit', '1000', 'number', 'Minimum Deposit Amount (INR)'),
('investment', 'admin_approval_required', '1', 'boolean', 'Admin Approval for Deposits');

-- Seed Testimonials
INSERT INTO `testimonials` (`name`, `city`, `designation`, `rating`, `review`, `is_featured`, `is_approved`, `sort_order`) VALUES
('Rajesh Kulkarni', 'Nagpur', 'Retired Engineer', 5, 'I invested ₹5 Lakh in the MIHAN SEZ plan and have been receiving ₹7,500 every month without fail. The dashboard is very transparent and customer support is excellent.', 1, 1, 1),
('Dr. Priya Mahajan', 'Nagpur', 'Physician', 5, 'As a doctor, I wanted something safer than stocks. Vanguard\'s monthly income plan gives me ₹18,000 monthly on ₹15 Lakh invested. KYC was done in one day — very smooth process.', 1, 1, 2),
('Amit Sharma', 'Pune', 'Business Owner', 5, 'I referred 12 friends and earn referral commission on top of my investment returns. My total monthly income from Vanguard is now over ₹40,000. The direct referral income is instant and transparent.', 1, 1, 3);

-- Seed FAQs
INSERT INTO `faqs` (`category`, `question`, `answer`, `sort_order`, `is_active`) VALUES
('general', 'How is Vanguard Group different from other investment platforms?', 'Vanguard Group invests your capital in real, government-approved infrastructure projects — MIHAN SEZ, Samruddhi Corridor, MIDC — that have physical assets backing every rupee. Unlike stock-based platforms, your investment is secured against tangible property with predictable returns.', 1, 1),
('investment', 'What is the minimum amount I can invest?', 'The minimum investment starts from ₹10,000 for the Fixed Return Plan. Monthly Income Plan starts at ₹25,000, while MIHAN SEZ Premium starts at ₹50,000.', 2, 1),
('returns', 'When do I receive my returns?', 'Returns are credited to your Vanguard Wallet on the scheduled payout date — monthly or quarterly depending on your plan. Withdrawals are processed within 24–48 hours via IMPS/NEFT.', 3, 1),
('safety', 'Is my investment safe? What if I want to exit early?', 'All investments are backed by physical assets and contracts. Early exit is possible after the minimum lock-in period with a nominal penalty (varies by plan, typically 2–5%). Your principal is always secured through the asset-backing mechanism.', 4, 1),
('referral', 'How does the referral program work?', 'When you invite a friend using your referral code and they invest, you earn 5% commission — instantly credited to your Referral Wallet. Simple, transparent, 1 direct level only. No complex chains, no waiting.', 5, 1),
('kyc', 'What documents are needed for KYC?', 'KYC requires a PAN Card (mandatory) and a bank account passbook or cancelled cheque. Aadhaar is optional. The entire KYC process is digital — just upload photos/scans. Approval is typically within 24 hours on business days.', 6, 1);

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- IMPORT COMPLETE
-- Tables: 40 | Admin user: admin@vanguardgroup.in / Admin@123456
-- IMPORTANT: Change admin password immediately after first login!
-- ============================================================
