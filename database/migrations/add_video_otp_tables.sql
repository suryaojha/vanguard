-- ============================================================
-- VANGUARD GROUP — Additional Migrations
-- Video Gallery + OTP Settings + dvhosting SMS
-- ============================================================

-- ============================================================
-- VIDEO GALLERY (Admin uploads, User views)
-- ============================================================

CREATE TABLE `video_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) UNIQUE NOT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` TINYINT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `videos` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` BIGINT UNSIGNED NULL,
  `title` VARCHAR(300) NOT NULL,
  `slug` VARCHAR(300) UNIQUE NOT NULL,
  `description` TEXT NULL,
  `type` ENUM('youtube','vimeo','direct','embed') NOT NULL DEFAULT 'youtube',
  `video_url` VARCHAR(1000) NOT NULL COMMENT 'Full URL for direct/embed, or video ID for YT/Vimeo',
  `video_id` VARCHAR(200) NULL COMMENT 'YouTube/Vimeo video ID extracted from URL',
  `thumbnail_url` VARCHAR(1000) NULL COMMENT 'Custom thumbnail; fallback to YT auto-thumb',
  `duration` VARCHAR(20) NULL COMMENT 'e.g. 05:32',
  `tags` JSON NULL,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_public` TINYINT(1) DEFAULT 1 COMMENT '1=all users, 0=logged-in only',
  `requires_kyc` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `view_count` INT DEFAULT 0,
  `sort_order` INT DEFAULT 0,
  `uploaded_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `videos_category_fk` (`category_id`),
  KEY `videos_featured_idx` (`is_featured`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `videos`
  ADD CONSTRAINT `fk_videos_category` FOREIGN KEY (`category_id`) REFERENCES `video_categories`(`id`) ON DELETE SET NULL;

-- ============================================================
-- OTP CONFIGURATION (Admin-controlled)
-- ============================================================

-- Extend the settings table with OTP + SMS config
-- (Inserted via seed below)

-- ============================================================
-- SMS LOG
-- ============================================================

CREATE TABLE `sms_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `mobile` VARCHAR(15) NOT NULL,
  `message` TEXT NOT NULL,
  `provider` VARCHAR(50) DEFAULT 'dvhosting',
  `status` ENUM('sent','failed','pending') DEFAULT 'pending',
  `api_response` TEXT NULL,
  `reference_id` VARCHAR(100) NULL,
  `sent_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `sms_log_mobile_idx` (`mobile`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- EMAIL LOG
-- ============================================================

CREATE TABLE `email_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `to_email` VARCHAR(191) NOT NULL,
  `to_name` VARCHAR(150) NULL,
  `subject` VARCHAR(300) NOT NULL,
  `body` LONGTEXT NULL,
  `template` VARCHAR(100) NULL,
  `status` ENUM('sent','failed','pending','bounced') DEFAULT 'pending',
  `mailer` VARCHAR(50) NULL,
  `error_message` TEXT NULL,
  `sent_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `email_log_email_idx` (`to_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SEED — Video Categories
-- ============================================================

INSERT INTO `video_categories` (`name`, `slug`, `sort_order`) VALUES
('Investment Plans', 'investment-plans', 1),
('Project Updates', 'project-updates', 2),
('Testimonials', 'testimonials', 3),
('Company Videos', 'company-videos', 4),
('Nagpur Development', 'nagpur-development', 5),
('Maharashtra CM Projects', 'cm-projects', 6),
('How It Works', 'how-it-works', 7);

-- ============================================================
-- SEED — OTP + SMS + Video Settings (admin editable)
-- ============================================================

INSERT INTO `settings` (`group`, `key`, `value`, `type`, `label`, `description`, `is_public`) VALUES

-- OTP Configuration
('otp', 'signup_otp_required', '1', 'boolean', 'OTP Required for Signup', 'If enabled, users must verify OTP during registration', 0),
('otp', 'signup_otp_channel', 'sms', 'text', 'Signup OTP Channel', 'Which channel to send signup OTP: email, sms, or both', 0),
('otp', 'login_otp_required', '0', 'boolean', 'OTP Required for Login', 'Force OTP on every login (in addition to password)', 0),
('otp', 'login_otp_channel', 'sms', 'text', 'Login OTP Channel', 'email / sms / both', 0),
('otp', 'withdrawal_otp_required', '1', 'boolean', 'OTP Required for Withdrawal', 'Require OTP before processing withdrawal requests', 0),
('otp', 'withdrawal_otp_channel', 'sms', 'text', 'Withdrawal OTP Channel', 'email / sms / both', 0),
('otp', 'otp_expiry_minutes', '10', 'number', 'OTP Expiry (Minutes)', 'How long OTP is valid after sending', 0),
('otp', 'otp_max_attempts', '3', 'number', 'Max OTP Attempts', 'Max failed attempts before OTP is blocked', 0),
('otp', 'otp_resend_cooldown_seconds', '60', 'number', 'OTP Resend Cooldown (Seconds)', 'Wait time before user can request another OTP', 0),
('otp', 'otp_length', '6', 'number', 'OTP Length', '4, 6 or 8 digit OTP', 0),

-- dvhosting SMS API
('sms', 'provider', 'dvhosting', 'text', 'SMS Provider', 'Active SMS provider: dvhosting, msg91, textlocal, twilio', 0),
('sms', 'dvhosting_api_url', 'https://dvhosting.in/api/sms/send', 'text', 'dvhosting API URL', 'SMS API endpoint from dvhosting control panel', 0),
('sms', 'dvhosting_username', '', 'text', 'dvhosting Username', 'Your dvhosting account username/email', 0),
('sms', 'dvhosting_password', '', 'text', 'dvhosting Password / API Key', 'Password or API key from dvhosting SMS panel', 0),
('sms', 'dvhosting_sender_id', 'VANGRD', 'text', 'dvhosting Sender ID', 'DLT-approved 6-character sender ID (e.g. VANGRD)', 0),
('sms', 'dvhosting_sms_type', 'text', 'text', 'SMS Type', 'text or unicode (unicode for Hindi)', 0),
('sms', 'dvhosting_route', 'TA', 'text', 'SMS Route', 'TA=Transactional, PR=Promotional', 0),
('sms', 'is_enabled', '1', 'boolean', 'SMS Enabled', 'Master switch to enable/disable all SMS sending', 0),

-- Email OTP Template
('otp_template', 'email_subject', 'Your OTP for Vanguard Group', 'text', 'OTP Email Subject', '', 0),
('otp_template', 'email_body', 'Dear {name},\n\nYour OTP for Vanguard Group is: {otp}\n\nThis OTP is valid for {expiry} minutes. Do not share with anyone.\n\nVanguard Group | Nagpur', 'textarea', 'OTP Email Body', 'Variables: {name} {otp} {expiry} {mobile}', 0),
('otp_template', 'sms_body', 'Your OTP for Vanguard Group: {otp}. Valid {expiry} mins. Do not share. -Vanguard Group Nagpur', 'textarea', 'OTP SMS Body', 'Variables: {name} {otp} {expiry}. Keep under 160 chars.', 0);
