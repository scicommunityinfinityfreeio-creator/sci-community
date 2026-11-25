-- SCI Community: two-step sign-in (Amit Thakur, Week 5)
-- Run after security_tables.sql. Safe to run again (MariaDB in XAMPP supports IF NOT EXISTS).

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS mfa_enabled   TINYINT(1)  NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS mfa_secret    VARCHAR(64) NULL,          -- Base32 TOTP secret, set when the user confirms setup
    ADD COLUMN IF NOT EXISTS mfa_last_step BIGINT      NULL;          -- last accepted 30-second step, stops a code being reused

CREATE TABLE IF NOT EXISTS mfa_recovery_codes (
    code_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    code_hash  VARCHAR(255) NOT NULL,                 -- password_hash() of the code, never the code itself
    used_at    DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_recovery_user (user_id),
    CONSTRAINT fk_recovery_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;
