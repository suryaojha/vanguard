-- Vanguard PHP migration: KYC and withdrawal payout details
-- Back up the database before running this once in phpMyAdmin.
ALTER TABLE user_bank_accounts
  MODIFY account_number VARCHAR(30) NULL,
  MODIFY ifsc_code VARCHAR(15) NULL,
  MODIFY bank_name VARCHAR(150) NULL,
  ADD COLUMN upi_id VARCHAR(100) NULL AFTER bank_name;

ALTER TABLE withdrawals
  ADD COLUMN payout_method ENUM('bank','upi') NOT NULL DEFAULT 'bank' AFTER type;
