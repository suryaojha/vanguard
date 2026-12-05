-- ============================================================
-- VANGUARD GROUP — INVESTMENT PLATFORM
-- MySQL 8.0 | Full Database Schema
-- Nagpur-first | Maharashtra CM Projects Integrated
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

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
  `government_scheme_ref` VARCHAR(500) NULL COMMENT 'Ref to Maharashtra CM schemes',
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
-- MAHARASHTRA CM / GOVERNMENT PROJECTS (Admin Editable)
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
  `reference_type` VARCHAR(100) NULL COMMENT 'investment, withdrawal, referral etc',
  `reference_id` BIGINT UNSIGNED NULL,
  `description` TEXT NULL,
  `narration` VARCHAR(500) NULL,
  `status` ENUM('pending','completed','failed','reversed') DEFAULT 'completed',
  `performed_by` BIGINT UNSIGNED NULL COMMENT 'admin if manual',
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
  `payment_proof` VARCHAR(500) NULL COMMENT 'Screenshot path',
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
  `max_levels` TINYINT DEFAULT 5,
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
  `variables` JSON NULL COMMENT 'Available template vars',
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

-- ============================================================
-- SEED: DEFAULT DATA
-- ============================================================

-- Roles
INSERT INTO `roles` (`name`, `slug`, `is_system`) VALUES
('Super Admin', 'super-admin', 1),
('Admin', 'admin', 1),
('Support Staff', 'support', 1),
('Finance Manager', 'finance', 1),
('Investor', 'investor', 1);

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

-- Featured Investment Projects (India-wide, Nagpur primary focus — all admin-editable)
INSERT INTO `featured_projects` (`name`, `slug`, `project_type`, `announced_by`, `project_value_cr`, `location`, `city`, `description`, `investment_opportunity`, `expected_roi_min`, `expected_roi_max`, `project_status`, `is_featured`) VALUES
('MIHAN SEZ — Nagpur Multi-modal International Hub', 'mihan-sez-nagpur', 'sez', 'MIHAN India Ltd / AAI', 35000.00, 'Nagpur Airport Zone, Nagpur', 'Nagpur', 'Asia\'s largest integrated airport city featuring SEZ zones for aerospace, IT, pharma, and logistics. Operational with 100+ companies already set up.', 'Invest in commercial and industrial plots adjacent to MIHAN SEZ. 18-22% annual appreciation expected as MIHAN scales up. Vanguard channels investor capital into MIHAN-linked industrial development.', 14.00, 22.00, 'operational', 1),
('Samruddhi Mahamarg Corridor Investment Zone', 'samruddhi-mahamarg-corridor', 'corridor', 'MSRDC', 55000.00, 'Nagpur–Mumbai Expressway Corridor', 'Nagpur', '701 km expressway connecting Nagpur to Mumbai with 24 Smart City nodes being developed along the corridor.', 'Land parcels and commercial development along the Samruddhi corridor. High-growth agricultural-to-commercial conversion zones near Nagpur. 12–18% annual returns projected.', 12.00, 18.00, 'operational', 1),
('Nagpur Metro Rail Phase 2 Expansion', 'nagpur-metro-phase-2', 'metro', 'Maharashtra Metro Rail Corporation', 8000.00, 'Nagpur City Metro Network', 'Nagpur', 'Nagpur Metro Phase 2 — 43.8 km with 32 new stations connecting MIHAN, Airport, and IT hubs to city centre.', 'Transit-oriented development (TOD) investments near upcoming metro stations. Commercial property near Hingna, Butibori, and Wardha Road corridors. 15-20% appreciation expected.', 15.00, 20.00, 'under_construction', 1),
('Butibori MIDC Industrial Park Expansion', 'butibori-midc-expansion', 'industrial_park', 'MIDC', 12000.00, 'Butibori, Nagpur', 'Nagpur', 'MIDC Butibori expansion — 2500 acres of industrial plots for manufacturing, logistics, and warehousing.', 'Industrial shed and plot investment in Butibori MIDC. Leasing income from manufacturing units. 13-17% annual returns from industrial rental income.', 13.00, 17.00, 'approved', 1),
('Pune IT Township — Hinjewadi Phase 4', 'pune-hinjewadi-phase-4', 'it_park', 'MIDC / Rajiv Gandhi IT Park', 9500.00, 'Hinjewadi, Pune', 'Pune', 'Phase 4 of Hinjewadi IT Park — 400 acres of commercial office, residential, and retail development serving 2.5 lakh IT professionals.', 'Commercial and residential plot investment in Pune\'s largest IT hub. High rental demand from IT sector. 14-18% returns.', 14.00, 18.00, 'under_construction', 1);

-- Withdrawal Settings (default)
INSERT INTO `withdrawal_settings` (`is_enabled`, `min_amount`, `max_amount_per_day`, `auto_approve`, `auto_approve_max_amount`, `tds_percentage`) VALUES
(1, 500.00, 100000.00, 0, 5000.00, 10.00);

-- Referral Settings
INSERT INTO `referral_settings` (`max_levels`) VALUES (5);
INSERT INTO `referral_level_configs` (`level`, `commission_percentage`, `bonus_amount`) VALUES
(1, 5.00, 500.00),
(2, 3.00, 200.00),
(3, 2.00, 100.00),
(4, 1.00, 50.00),
(5, 0.50, 25.00);

-- Core Settings
INSERT INTO `settings` (`group`, `key`, `value`, `type`, `label`) VALUES
('company', 'name', 'Vanguard Group', 'text', 'Company Name'),
('company', 'tagline', 'Invest Smart. Grow Together. Nagpur First.', 'text', 'Tagline'),
('company', 'email', 'info@vanguardgroup.in', 'text', 'Company Email'),
('company', 'phone', '+91-712-1234567', 'text', 'Company Phone'),
('company', 'address', 'Vanguard Group, MIHAN Road, Nagpur - 440025, Maharashtra, India', 'textarea', 'Address'),
('company', 'city', 'Nagpur', 'text', 'Primary City'),
('company', 'cin', 'U65990MH2024PLC123456', 'text', 'CIN Number'),
('company', 'gstin', '27AAAAA0000A1Z5', 'text', 'GSTIN'),
('razorpay', 'key_id', '', 'text', 'Razorpay Key ID'),
('razorpay', 'key_secret', '', 'text', 'Razorpay Key Secret'),
('razorpay', 'webhook_secret', '', 'text', 'Razorpay Webhook Secret'),
('telegram', 'bot_token', '', 'text', 'Telegram Bot Token'),
('telegram', 'admin_chat_id', '', 'text', 'Admin Telegram Chat ID'),
('smtp', 'host', '', 'text', 'SMTP Host'),
('smtp', 'port', '587', 'text', 'SMTP Port'),
('smtp', 'username', '', 'text', 'SMTP Username'),
('smtp', 'password', '', 'text', 'SMTP Password'),
('kyc', 'auto_approve', '0', 'boolean', 'Auto Approve KYC'),
('kyc', 'pan_required', '1', 'boolean', 'PAN Card Required'),
('kyc', 'aadhaar_optional', '1', 'boolean', 'Aadhaar Optional'),
('investment', 'min_deposit', '1000', 'number', 'Minimum Deposit Amount (INR)'),
('investment', 'admin_approval_required', '1', 'boolean', 'Admin Approval for Deposits');

SET FOREIGN_KEY_CHECKS = 1;
