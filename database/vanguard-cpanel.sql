-- ============================================================
-- VANGUARD GROUP — cPanel Ready Import (Pure PHP Edition)
-- MariaDB 10.4+ / MySQL 5.7+  |  phpMyAdmin → Import → Go
-- Tables: 32 (Laravel tables removed — using native PHP sessions)
-- Admin: admin@vanguardgroup.in / Admin@123456  ← CHANGE AFTER LOGIN
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

-- ============================================================
-- USERS & AUTH
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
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
  `allowed_payouts` VARCHAR(60) NULL,
  `telegram_bind_code` VARCHAR(40) NULL,
  `crypto_wallet_address` VARCHAR(100) NULL,
  `crypto_wallet_type` ENUM('trust_wallet','metamask','other') NULL,
  `crypto_wallet_linked_at` TIMESTAMP NULL,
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
  KEY `users_kyc_status_idx` (`kyc_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `user_kyc_documents` (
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

CREATE TABLE IF NOT EXISTS `user_bank_accounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `account_holder_name` VARCHAR(150) NOT NULL,
  `account_number` VARCHAR(30) NULL,
  `ifsc_code` VARCHAR(15) NULL,
  `bank_name` VARCHAR(150) NULL,
  `upi_id` VARCHAR(100) NULL,
  `branch_name` VARCHAR(150) NULL,
  `account_type` ENUM('savings','current') DEFAULT 'savings',
  `is_primary` TINYINT(1) DEFAULT 0,
  `is_verified` TINYINT(1) DEFAULT 0,
  `verified_by` BIGINT UNSIGNED NULL,
  `verified_at` TIMESTAMP NULL,
  `deleted_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `bank_accounts_user_fk` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `user_nominees` (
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

CREATE TABLE IF NOT EXISTS `otp_verifications` (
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
-- RBAC
-- ============================================================
CREATE TABLE IF NOT EXISTS `roles` (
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

CREATE TABLE IF NOT EXISTS `permissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) NOT NULL,
  `module` VARCHAR(100) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id` BIGINT UNSIGNED NOT NULL,
  `permission_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `user_roles` (
  `user_id` BIGINT UNSIGNED NOT NULL,
  `role_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`user_id`,`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- INVESTMENT PLANS
-- ============================================================
CREATE TABLE IF NOT EXISTS `investment_plan_categories` (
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

CREATE TABLE IF NOT EXISTS `investment_plans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` BIGINT UNSIGNED NULL,
  `name` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(200) NOT NULL,
  `plan_type` ENUM('fixed_return','monthly_income','land_development','rental_income','lockin','flexible','government_project') NOT NULL DEFAULT 'fixed_return',
  `description` TEXT NULL,
  `short_description` VARCHAR(500) NULL,
  `roi_percentage` DECIMAL(10,4) NOT NULL,
  `payout_frequency` ENUM('monthly','quarterly','yearly','on_maturity','weekly') DEFAULT 'monthly',
  `min_amount` DECIMAL(15,2) NOT NULL,
  `max_amount` DECIMAL(15,2) NULL,
  `min_duration_months` INT DEFAULT 1,
  `max_duration_months` INT NULL,
  `early_exit_penalty_percentage` DECIMAL(5,2) DEFAULT 2.00,
  `banner_image` VARCHAR(500) NULL,
  `terms_conditions` LONGTEXT NULL,
  `risk_level` ENUM('low','medium','high') DEFAULT 'medium',
  `target_city` VARCHAR(100) NULL,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` TINYINT DEFAULT 0,
  `created_by` BIGINT UNSIGNED NULL,
  `updated_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `plans_type_idx` (`plan_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- FEATURED PROJECTS
-- ============================================================
CREATE TABLE IF NOT EXISTS `featured_projects` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(300) NOT NULL,
  `slug` VARCHAR(300) NOT NULL,
  `project_type` ENUM('sez','corridor','metro','smart_city','industrial_park','infrastructure','housing','agriculture','township','it_park','other') NOT NULL DEFAULT 'infrastructure',
  `announced_by` VARCHAR(200) NULL,
  `project_value_cr` DECIMAL(15,2) NULL,
  `location` VARCHAR(500) NULL,
  `city` VARCHAR(100) DEFAULT 'Nagpur',
  `description` LONGTEXT NULL,
  `investment_opportunity` LONGTEXT NULL,
  `expected_roi_min` DECIMAL(5,2) NULL,
  `expected_roi_max` DECIMAL(5,2) NULL,
  `project_status` ENUM('announced','approved','under_construction','completed','operational') DEFAULT 'announced',
  `start_date` DATE NULL,
  `expected_completion` DATE NULL,
  `banner_image` VARCHAR(500) NULL,
  `official_link` VARCHAR(500) NULL,
  `linked_plan_id` BIGINT UNSIGNED NULL,
  `is_featured` TINYINT(1) DEFAULT 1,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_by` BIGINT UNSIGNED NULL,
  `updated_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `fp_city_idx` (`city`),
  KEY `fp_featured_idx` (`is_featured`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- INVESTMENTS
-- ============================================================
CREATE TABLE IF NOT EXISTS `investments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `investment_id` VARCHAR(30) UNIQUE NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `plan_id` BIGINT UNSIGNED NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `duration_months` INT NOT NULL,
  `roi_percentage` DECIMAL(10,4) NOT NULL,
  `expected_return` DECIMAL(15,2) NOT NULL,
  `total_payout_expected` DECIMAL(15,2) NOT NULL,
  `payout_frequency` ENUM('monthly','quarterly','yearly','on_maturity','weekly') NOT NULL DEFAULT 'monthly',
  `start_date` DATE NOT NULL,
  `maturity_date` DATE NOT NULL,
  `next_payout_date` DATE NULL,
  `payment_method` ENUM('razorpay','bank_transfer','upi','crypto','wallet') NOT NULL DEFAULT 'bank_transfer',
  `payment_reference` VARCHAR(255) NULL,
  `payment_status` ENUM('pending','processing','confirmed','failed') DEFAULT 'pending',
  `payment_confirmed_at` TIMESTAMP NULL,
  `status` ENUM('pending','active','paused','matured','cancelled','foreclosed') DEFAULT 'pending',
  `total_earned` DECIMAL(15,2) DEFAULT 0,
  `payouts_count` INT DEFAULT 0,
  `auto_reinvest` TINYINT(1) DEFAULT 0,
  `approved_by` BIGINT UNSIGNED NULL,
  `approved_at` TIMESTAMP NULL,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `investments_user_fk` (`user_id`),
  KEY `investments_plan_fk` (`plan_id`),
  KEY `investments_status_idx` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `investment_payouts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `investment_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `payout_number` INT NOT NULL,
  `scheduled_date` DATE NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `net_amount` DECIMAL(15,2) NOT NULL,
  `status` ENUM('scheduled','processing','paid','failed','skipped') DEFAULT 'scheduled',
  `paid_at` TIMESTAMP NULL,
  `wallet_credited` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `payouts_investment_fk` (`investment_id`),
  KEY `payouts_user_fk` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- WALLET SYSTEM
-- ============================================================
CREATE TABLE IF NOT EXISTS `wallets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `wallet_type` ENUM('main','deposit','investment','referral','bonus') NOT NULL DEFAULT 'main',
  `balance` DECIMAL(15,2) DEFAULT 0.00,
  `locked_balance` DECIMAL(15,2) DEFAULT 0.00,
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

CREATE TABLE IF NOT EXISTS `wallet_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `txn_id` VARCHAR(40) UNIQUE NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `wallet_id` BIGINT UNSIGNED NOT NULL,
  `wallet_type` ENUM('main','deposit','investment','referral','bonus') NOT NULL DEFAULT 'main',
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
  KEY `wallet_txn_created_idx` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- DEPOSITS
-- ============================================================
CREATE TABLE IF NOT EXISTS `deposits` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `deposit_id` VARCHAR(30) UNIQUE NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `method` ENUM('razorpay','bank_transfer','upi','qr_code','crypto_usdt_trc20','crypto_usdt_erc20') NOT NULL DEFAULT 'bank_transfer',
  `razorpay_order_id` VARCHAR(100) NULL,
  `razorpay_payment_id` VARCHAR(100) NULL,
  `utr_number` VARCHAR(100) NULL,
  `bank_ref_number` VARCHAR(100) NULL,
  `payment_proof` VARCHAR(500) NULL,
  `status` ENUM('pending','processing','completed','failed','cancelled','expired') DEFAULT 'pending',
  `admin_note` TEXT NULL,
  `verified_by` BIGINT UNSIGNED NULL,
  `verified_at` TIMESTAMP NULL,
  `wallet_credited` TINYINT(1) DEFAULT 0,
  `wallet_credit_txn_id` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `deposits_user_fk` (`user_id`),
  KEY `deposits_status_idx` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- WITHDRAWALS
-- ============================================================
CREATE TABLE IF NOT EXISTS `withdrawals` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `withdrawal_id` VARCHAR(30) UNIQUE NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `bank_account_id` BIGINT UNSIGNED NOT NULL,
  `wallet_type` ENUM('main','referral','bonus') DEFAULT 'main',
  `amount` DECIMAL(15,2) NOT NULL,
  `tds_percentage` DECIMAL(5,2) DEFAULT 0,
  `tds_amount` DECIMAL(15,2) DEFAULT 0,
  `net_amount` DECIMAL(15,2) NOT NULL,
  `type` ENUM('earnings','referral_commission','principal') NOT NULL DEFAULT 'earnings',
  `payout_method` VARCHAR(10) NOT NULL DEFAULT 'bank',
  `status` ENUM('pending','approved','processing','completed','rejected','cancelled') DEFAULT 'pending',
  `utr_number` VARCHAR(100) NULL,
  `rejection_reason` TEXT NULL,
  `admin_note` TEXT NULL,
  `approved_by` BIGINT UNSIGNED NULL,
  `approved_at` TIMESTAMP NULL,
  `completed_at` TIMESTAMP NULL,
  `otp_verified` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `withdrawals_user_fk` (`user_id`),
  KEY `withdrawals_status_idx` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `withdrawal_settings` (
  `id` TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `is_enabled` TINYINT(1) DEFAULT 1,
  `min_amount` DECIMAL(15,2) DEFAULT 500.00,
  `max_amount_per_day` DECIMAL(15,2) DEFAULT 100000.00,
  `auto_approve` TINYINT(1) DEFAULT 0,
  `auto_approve_max_amount` DECIMAL(15,2) DEFAULT 5000.00,
  `tds_percentage` DECIMAL(5,2) DEFAULT 10.00,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- REFERRAL SYSTEM
-- ============================================================
CREATE TABLE IF NOT EXISTS `referral_settings` (
  `id` TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `max_levels` TINYINT DEFAULT 1,
  `is_active` TINYINT(1) DEFAULT 1,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `referral_level_configs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `level` TINYINT NOT NULL,
  `commission_percentage` DECIMAL(5,2) NOT NULL,
  `min_investment_amount` DECIMAL(15,2) DEFAULT 0,
  `bonus_amount` DECIMAL(15,2) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `referral_level_unique` (`level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `referrals` (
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
  `earned_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `referrals_referrer_fk` (`referrer_id`),
  KEY `referrals_referred_fk` (`referred_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- NOTIFICATIONS & SMS/EMAIL LOGS
-- ============================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `type` VARCHAR(100) NOT NULL,
  `title` VARCHAR(300) NOT NULL,
  `body` TEXT NOT NULL,
  `channel` ENUM('email','sms','telegram','in_app','push') NOT NULL DEFAULT 'in_app',
  `data` JSON NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `read_at` TIMESTAMP NULL,
  `sent_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `notifications_user_fk` (`user_id`),
  KEY `notifications_read_idx` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `sms_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `mobile` VARCHAR(15) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('otp','notification','marketing','alert') DEFAULT 'otp',
  `provider` VARCHAR(50) DEFAULT 'dvhosting',
  `status` ENUM('pending','sent','failed','delivered') DEFAULT 'pending',
  `provider_response` TEXT NULL,
  `sent_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `sms_logs_mobile_idx` (`mobile`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `email_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `to_email` VARCHAR(191) NOT NULL,
  `to_name` VARCHAR(150) NULL,
  `subject` VARCHAR(500) NOT NULL,
  `body` LONGTEXT NULL,
  `type` ENUM('otp','notification','invoice','kyc','marketing','alert') DEFAULT 'notification',
  `status` ENUM('pending','sent','failed','bounced') DEFAULT 'pending',
  `error_message` TEXT NULL,
  `sent_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `email_logs_email_idx` (`to_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- VIDEO MANAGEMENT
-- ============================================================
CREATE TABLE IF NOT EXISTS `video_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) UNIQUE NOT NULL,
  `description` TEXT NULL,
  `sort_order` TINYINT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `videos` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` BIGINT UNSIGNED NULL,
  `title` VARCHAR(400) NOT NULL,
  `slug` VARCHAR(400) UNIQUE NOT NULL,
  `description` TEXT NULL,
  `video_type` ENUM('youtube','vimeo','upload') NOT NULL DEFAULT 'youtube',
  `video_url` VARCHAR(1000) NULL,
  `video_id` VARCHAR(100) NULL,
  `file_path` VARCHAR(500) NULL,
  `thumbnail_url` VARCHAR(500) NULL,
  `duration_seconds` INT NULL,
  `requires_kyc` TINYINT(1) DEFAULT 0,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `view_count` INT DEFAULT 0,
  `sort_order` TINYINT DEFAULT 0,
  `uploaded_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `videos_category_fk` (`category_id`),
  KEY `videos_featured_idx` (`is_featured`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SUPPORT TICKETS
-- ============================================================
CREATE TABLE IF NOT EXISTS `support_tickets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` VARCHAR(20) UNIQUE NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `subject` VARCHAR(300) NOT NULL,
  `category` ENUM('deposit','withdrawal','investment','kyc','referral','technical','general') NOT NULL DEFAULT 'general',
  `priority` ENUM('low','medium','high','urgent') DEFAULT 'medium',
  `status` ENUM('open','in_progress','waiting_user','resolved','closed') DEFAULT 'open',
  `resolved_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tickets_user_fk` (`user_id`),
  KEY `tickets_status_idx` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `support_ticket_replies` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `is_staff` TINYINT(1) DEFAULT 0,
  `message` LONGTEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ticket_replies_ticket_fk` (`ticket_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- CONTENT MANAGEMENT
-- ============================================================
CREATE TABLE IF NOT EXISTS `blogs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(400) NOT NULL,
  `slug` VARCHAR(400) UNIQUE NOT NULL,
  `excerpt` TEXT NULL,
  `content` LONGTEXT NOT NULL,
  `featured_image` VARCHAR(500) NULL,
  `type` ENUM('blog','news','announcement') DEFAULT 'blog',
  `author_id` BIGINT UNSIGNED NULL,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_published` TINYINT(1) DEFAULT 0,
  `published_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `faqs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category` VARCHAR(100) NULL DEFAULT 'general',
  `question` TEXT NOT NULL,
  `answer` LONGTEXT NOT NULL,
  `sort_order` TINYINT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `testimonials` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `name` VARCHAR(150) NOT NULL,
  `city` VARCHAR(100) DEFAULT 'Nagpur',
  `designation` VARCHAR(200) NULL,
  `photo` VARCHAR(500) NULL,
  `rating` TINYINT DEFAULT 5,
  `review` TEXT NOT NULL,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_approved` TINYINT(1) DEFAULT 1,
  `sort_order` TINYINT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `leads` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(191) NULL,
  `mobile` VARCHAR(15) NOT NULL,
  `city` VARCHAR(100) DEFAULT 'Nagpur',
  `type` ENUM('inquiry','callback','newsletter') DEFAULT 'inquiry',
  `message` TEXT NULL,
  `plan_interest` VARCHAR(200) NULL,
  `status` ENUM('new','contacted','converted','not_interested','invalid') DEFAULT 'new',
  `notes` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `leads_status_idx` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SETTINGS (Admin Editable — all site & homepage content)
-- ============================================================
CREATE TABLE IF NOT EXISTS `settings` (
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
-- AUDIT LOG
-- ============================================================
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `action` VARCHAR(200) NOT NULL,
  `model_type` VARCHAR(150) NULL,
  `model_id` BIGINT UNSIGNED NULL,
  `old_values` JSON NULL,
  `new_values` JSON NULL,
  `ip_address` VARCHAR(45) NULL,
  `url` VARCHAR(1000) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_idx` (`user_id`),
  KEY `audit_logs_created_idx` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- CITIES
-- ============================================================
CREATE TABLE IF NOT EXISTS `cities` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `state` VARCHAR(100) DEFAULT 'Maharashtra',
  `map_query` VARCHAR(200) NULL,
  `map_description` VARCHAR(300) NULL,
  `is_primary` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` TINYINT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `reports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(300) NOT NULL,
  `description` TEXT NULL,
  `file_url` VARCHAR(500) NULL,
  `report_date` DATE NULL,
  `is_published` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- FOREIGN KEYS
-- ============================================================
ALTER TABLE `user_kyc_documents`
  ADD CONSTRAINT `fk_kyc_docs_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;
ALTER TABLE `user_bank_accounts`
  ADD CONSTRAINT `fk_bank_accounts_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;
ALTER TABLE `user_nominees`
  ADD CONSTRAINT `fk_nominees_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rp_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions`(`id`) ON DELETE CASCADE;
ALTER TABLE `user_roles`
  ADD CONSTRAINT `fk_ur_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ur_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE;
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
  ADD CONSTRAINT `fk_referrals_referred` FOREIGN KEY (`referred_id`) REFERENCES `users`(`id`);
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;
ALTER TABLE `support_tickets`
  ADD CONSTRAINT `fk_tickets_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`);
ALTER TABLE `videos`
  ADD CONSTRAINT `fk_videos_category` FOREIGN KEY (`category_id`) REFERENCES `video_categories`(`id`) ON DELETE SET NULL;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Roles
INSERT IGNORE INTO `roles` (`id`,`name`,`slug`,`is_system`) VALUES
(1,'Super Admin','super-admin',1),(2,'Admin','admin',1),(3,'Support Staff','support',1),(4,'Investor','investor',1);

-- Admin user (password: Admin@123456 — CHANGE IMMEDIATELY AFTER FIRST LOGIN)
INSERT IGNORE INTO `users` (`id`,`name`,`email`,`mobile`,`password`,`referral_code`,`kyc_status`,`status`,`email_verified_at`,`mobile_verified_at`) VALUES
(1,'Super Admin','admin@vanguardgroup.in','9999999999','$2y$12$tHz5PjC9WicgOY4tKycweeGti62hc7Guw25XusitYJW63a1Xsf3Xi','ADMIN001','approved','active',NOW(),NOW());

INSERT IGNORE INTO `user_roles` (`user_id`,`role_id`) VALUES (1,1);

-- Admin wallets (required so admin dashboard doesn't error)
INSERT IGNORE INTO `wallets` (`user_id`,`wallet_type`,`balance`,`created_at`,`updated_at`) VALUES
(1,'main',0,NOW(),NOW()),(1,'deposit',0,NOW(),NOW()),(1,'investment',0,NOW(),NOW()),(1,'referral',0,NOW(),NOW()),(1,'bonus',0,NOW(),NOW());

-- Cities
INSERT INTO `cities` (`name`,`state`,`map_query`,`is_primary`,`sort_order`)
SELECT * FROM (SELECT 'Nagpur' n,'Maharashtra' s,'Nagpur, Maharashtra, India' q,1 p,1 o UNION ALL SELECT 'Pune','Maharashtra','Pune, Maharashtra, India',0,2 UNION ALL SELECT 'Mumbai','Maharashtra','Mumbai, Maharashtra, India',0,3 UNION ALL SELECT 'Nashik','Maharashtra','Nashik, Maharashtra, India',0,4 UNION ALL SELECT 'Amravati','Maharashtra','Amravati, Maharashtra, India',0,5 UNION ALL SELECT 'Wardha','Maharashtra','Wardha, Maharashtra, India',0,6 UNION ALL SELECT 'Chhatrapati Sambhajinagar','Maharashtra','Aurangabad, Maharashtra, India',0,7 UNION ALL SELECT 'Navi Mumbai','Maharashtra','Navi Mumbai, Maharashtra, India',0,8) t
WHERE NOT EXISTS (SELECT 1 FROM `cities`);

-- Investment plan categories
INSERT IGNORE INTO `investment_plan_categories` (`name`,`slug`,`sort_order`) VALUES
('Fixed Return','fixed-return',1),('Monthly Income','monthly-income',2),
('Government Projects','government-projects',3),('Land Development','land-development',4);

-- Investment plans (5 default plans)
INSERT IGNORE INTO `investment_plans` (`name`,`slug`,`plan_type`,`roi_percentage`,`min_amount`,`max_amount`,`min_duration_months`,`payout_frequency`,`short_description`,`risk_level`,`is_featured`,`is_active`,`sort_order`) VALUES
('Starter Plan','starter','fixed_return',10.00,5000.00,49999.00,3,'monthly','Perfect for first-time investors. Start small, earn big.','low',0,1,1),
('Growth Plan','growth','monthly_income',12.00,50000.00,199999.00,6,'monthly','Build your portfolio steadily with consistent monthly income.','low',1,1,2),
('Premium Plan','premium','fixed_return',15.00,200000.00,499999.00,12,'monthly','Accelerate your wealth with higher returns and priority support.','medium',0,1,3),
('Elite 24M','elite-24m','government_project',17.00,500000.00,999999.00,24,'monthly','High-yield plan backed by government infrastructure projects.','medium',0,1,4),
('Ultra 36M','ultra-36m','government_project',18.00,1000000.00,5000000.00,36,'monthly','Maximum return. VIP status. Personal relationship manager.','medium',0,1,5);

-- Featured projects
INSERT IGNORE INTO `featured_projects` (`name`,`slug`,`project_type`,`announced_by`,`project_value_cr`,`city`,`description`,`investment_opportunity`,`expected_roi_min`,`expected_roi_max`,`project_status`,`is_featured`,`is_active`) VALUES
('MIHAN SEZ — Nagpur Multi-modal Hub','mihan-sez-nagpur','sez','MIHAN India Ltd / AAI',35000.00,'Nagpur','Asia\'s largest integrated airport city featuring SEZ zones for aerospace, IT, pharma, and logistics.','Invest in commercial and industrial plots adjacent to MIHAN SEZ. 18-22% annual appreciation expected.',14.00,22.00,'operational',1,1),
('Samruddhi Mahamarg Corridor','samruddhi-corridor','corridor','MSRDC',55000.00,'Nagpur','701 km expressway connecting Nagpur to Mumbai with 24 Smart City nodes.','Land parcels and commercial development along the Samruddhi corridor. High-growth zones near Nagpur.',12.00,18.00,'operational',1,1),
('Nagpur Metro Rail Phase 2','nagpur-metro-phase-2','metro','Maharashtra Metro Rail Corporation',8000.00,'Nagpur','43.8 km with 32 new stations connecting MIHAN, Airport, and IT hubs to city centre.','Transit-oriented development near upcoming metro stations. 15-20% appreciation expected.',15.00,20.00,'under_construction',1,1),
('Butibori MIDC Industrial Park','butibori-midc','industrial_park','MIDC',12000.00,'Nagpur','MIDC Butibori expansion — 2500 acres for manufacturing, logistics, and warehousing.','Industrial shed and plot investment in Butibori MIDC. 13-17% annual returns from industrial rental income.',13.00,17.00,'approved',1,1),
('Smart City Township — Hingna','smart-city-hingna','smart_city','Nagpur Smart City',2000.00,'Nagpur','300-acre integrated township under Smart City Mission. 4,500 residential units.','Residential and commercial plots in Hingna Smart City zone. High appreciation as infrastructure develops.',14.00,20.00,'under_construction',0,1),
('Pune IT Township — Hinjewadi Phase 4','pune-hinjewadi-phase-4','it_park','MIDC',9500.00,'Pune','Phase 4 of Hinjewadi IT Park — 400 acres for 2.5 lakh IT professionals.','Commercial and residential plot investment in Pune\'s largest IT hub. High rental demand.',14.00,18.00,'under_construction',0,1);

-- Withdrawal settings
INSERT IGNORE INTO `withdrawal_settings` (`id`,`is_enabled`,`min_amount`,`max_amount_per_day`,`auto_approve`,`tds_percentage`) VALUES
(1,1,500.00,100000.00,0,10.00);

-- Referral settings
INSERT IGNORE INTO `referral_settings` (`id`,`max_levels`) VALUES (1,1);
INSERT IGNORE INTO `referral_level_configs` (`level`,`commission_percentage`,`bonus_amount`) VALUES (1,5.00,500.00);

-- Video categories
INSERT IGNORE INTO `video_categories` (`name`,`slug`,`sort_order`) VALUES
('Investment Education','investment-education',1),('Project Updates','project-updates',2),
('Investor Testimonials','investor-testimonials',3),('KYC & Onboarding','kyc-onboarding',4);

-- Testimonials
INSERT IGNORE INTO `testimonials` (`id`,`name`,`city`,`designation`,`rating`,`review`,`is_featured`,`is_approved`,`sort_order`) VALUES
(1,'Rajesh Kulkarni','Nagpur','Retired Engineer',5,'I invested ₹5 Lakh in the MIHAN SEZ plan and have been receiving ₹7,500 every month without fail. The dashboard is very transparent and customer support is excellent.',1,1,1),
(2,'Dr. Priya Mahajan','Nagpur','Physician',5,'As a doctor I wanted something safer than stocks. Vanguard\'s monthly income plan gives me ₹18,000 monthly on ₹15 Lakh invested. KYC was done in one day — very smooth process.',1,1,2),
(3,'Amit Sharma','Pune','Business Owner',5,'I referred 12 friends and earn referral commission on top of my investment returns. My total monthly income from Vanguard is now over ₹40,000.',1,1,3);

-- FAQs
INSERT IGNORE INTO `faqs` (`id`,`category`,`question`,`answer`,`sort_order`,`is_active`) VALUES
(1,'general','Is my money safe with Vanguard Group?','Yes. Your funds are deployed into government-approved, real-asset backed projects — not stocks, derivatives or crypto. Every investment is documented with a signed agreement, and all projects have government approvals before we invest.',1,1),
(2,'investment','What is the minimum investment amount?','You can start with as little as ₹5,000 in the Starter Plan. There is no maximum limit — investors on our Elite Plan invest up to ₹50 Lakh. All plans pay monthly ROI.',2,1),
(3,'returns','How is my monthly ROI paid?','On the 1st of every month, your ROI is automatically credited to your Vanguard wallet. You can then transfer it to your bank account via NEFT/IMPS — typically arrives within 2–6 hours.',3,1),
(4,'kyc','What documents do I need for KYC?','PAN card and Aadhaar card. Optionally a cancelled cheque or bank passbook for withdrawal. Upload photos of these in your dashboard — our team approves within 24 hours.',4,1),
(5,'investment','Can I withdraw my principal early?','Monthly ROI can be withdrawn any time — no restriction. Principal withdrawal before the plan end date may incur a 2% early exit charge. After the plan matures, 100% principal is returned.',5,1),
(6,'referral','How does the referral program work?','You get a unique referral link. When someone registers using your link and invests, you earn commission instantly credited to your Referral Wallet. Transparent, real-time, 1 direct level.',6,1);

-- ============================================================
-- SETTINGS — Site + Homepage (all editable from Admin → Homepage)
-- ============================================================
INSERT INTO `settings` (`group`,`key`,`value`,`type`,`label`,`is_public`) VALUES
-- Site/company
('site','company_name','Vanguard Group','text','Company Name',1),
('site','phone','+91 98230 00000','text','Phone Number',1),
('site','whatsapp','919823000000','text','WhatsApp Number',1),
('site','email','invest@vanguardgroup.in','text','Email Address',1),
('site','address','Dharampeth, Nagpur, Maharashtra 440010','text','Office Address',1),
('site','cin','U74110MH2019PTC000000','text','CIN Number',0),
-- Homepage hero
('homepage','hero_badge','Nagpur''s #1 Investment Platform · Est. 2019','text','Hero Badge',1),
('homepage','hero_title_1','Your Money.','text','Hero Title Line 1',1),
('homepage','hero_title_2','Real Projects.','text','Hero Title Line 2',1),
('homepage','hero_title_3','Guaranteed Growth.','text','Hero Title Line 3 (gold)',1),
('homepage','hero_subtitle','Vanguard Group pools retail investment into government-backed infrastructure & real estate across India — starting with Nagpur. Earn <strong>up to 18% per annum</strong>, paid monthly, with zero hidden charges.','textarea','Hero Subtitle',1),
-- Key taglines
('homepage','tagline_patience','Genuine Investment Takes Time.','text','Patience Tagline Heading',1),
('homepage','tagline_patience_sub','Real wealth is built on patience, not promises. We invest in solid, government-approved assets that grow steadily — not overnight schemes that vanish. The investors who win are the ones who stay invested. Your money is working in projects that will still matter 20 years from now.','textarea','Patience Paragraph 1',1),
('homepage','tagline_patience_sub2','Consistency beats timing. ₹5,000 invested every month in a 15% plan grows to ₹1 lakh+ in just 12 months — without any market risk.','textarea','Patience Paragraph 2',1),
('homepage','tagline_city','Your City Is Growing. Now It''s Your Turn To Grow With It.','text','City Growth Tagline',1),
('homepage','tagline_city_sub','Nagpur is transforming into one of India''s fastest-growing cities. MIHAN, Metro Phase 2, Samruddhi Corridor, Smart City Mission — ₹1 lakh crore+ in infrastructure is being invested right here. Every rupee you invest today grows with the city you call home.','textarea','City Growth Paragraph',1),
-- KPIs
('homepage','kpi_investors','4,800+','text','KPI: Active Investors',1),
('homepage','kpi_aum','₹84Cr+','text','KPI: Assets Managed',1),
('homepage','kpi_return','18%','text','KPI: Max Annual Return',1),
('homepage','kpi_payout','99.8%','text','KPI: On-time Payouts',1),
('homepage','kpi_years','5yr+','text','KPI: Track Record',1),
-- About
('homepage','about_title','We Find. We Invest. You Earn.','text','About Section Heading',1),
('homepage','about_sub','Not stocks. Not crypto. Real projects with real returns.','text','About Sub-heading',1),
-- CTA
('homepage','cta_title','₹5,000 is All You Need to Start','text','CTA Heading',1),
('homepage','cta_sub','Join 4,800+ investors already earning monthly passive income with Vanguard Group. Registration takes 2 minutes.','textarea','CTA Sub-text',1),
-- Technical / payment
('razorpay','key_id','','text','Razorpay Key ID',0),
('razorpay','key_secret','','text','Razorpay Key Secret',0),
-- SMS (dvhosting)
('sms','provider','dvhosting','text','SMS Provider',0),
('sms','api_url','https://dvhosting.in/api/sms/send','text','SMS API URL',0),
('sms','username','','text','SMS Username',0),
('sms','password','','text','SMS Password',0),
('sms','sender_id','VNGRDG','text','Sender ID',0),
('sms','enabled','0','boolean','SMS Enabled',0),
-- SMTP
('smtp','host','','text','SMTP Host',0),
('smtp','port','587','text','SMTP Port',0),
('smtp','username','','text','SMTP Username',0),
('smtp','password','','text','SMTP Password',0),
('smtp','from_address','no-reply@vanguardgroup.in','text','From Email',0),
('smtp','from_name','Vanguard Group','text','From Name',0),
-- Telegram bot
('telegram','bot_token','','text','Telegram Bot Token',0),
('telegram','bot_username','VanguardGroupBot','text','Telegram Bot Username',1),
('telegram','enabled','0','boolean','Telegram Notifications Enabled',0),
-- WhatsApp API
('whatsapp','provider','manual','text','WhatsApp Provider (manual/360dialog/wati)',0),
('whatsapp','api_url','','text','WhatsApp API URL',0),
('whatsapp','api_token','','text','WhatsApp API Token',0),
('whatsapp','enabled','0','boolean','WhatsApp Notifications Enabled',0),
-- Crypto deposit addresses (admin editable)
('crypto','usdt_trc20_address','','text','USDT TRC20 Wallet Address',0),
('crypto','usdt_erc20_address','','text','USDT ERC20 Wallet Address',0),
('crypto','btc_address','','text','Bitcoin Wallet Address',0)
ON DUPLICATE KEY UPDATE `value`=VALUES(`value`),`label`=VALUES(`label`);

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- IMPORT COMPLETE
-- Tables created: 32
-- Admin login: admin@vanguardgroup.in / Admin@123456
-- ⚠ CHANGE ADMIN PASSWORD IMMEDIATELY AFTER FIRST LOGIN
-- ============================================================
