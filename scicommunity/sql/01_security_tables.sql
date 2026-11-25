-- SCI Community: security tables (Amit Thakur, Week 4)
-- Roles for the pilot, user accounts with hashed passwords, and the audit log.
-- Run after creating the `scicommunity` database. Prakash's tables reference users.user_id.

CREATE TABLE IF NOT EXISTS roles (
    role_id     TINYINT UNSIGNED PRIMARY KEY,
    role_name   VARCHAR(20) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO roles (role_id, role_name) VALUES
    (1, 'guest'),
    (2, 'student'),
    (3, 'staff'),
    (4, 'admin');

CREATE TABLE IF NOT EXISTS users (
    user_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name      VARCHAR(100) NOT NULL,
    email          VARCHAR(150) NOT NULL UNIQUE,          -- SCI email address
    password_hash  VARCHAR(255) NOT NULL,                 -- output of password_hash(), never plain text
    role_id        TINYINT UNSIGNED NOT NULL DEFAULT 2,   -- new sign-ups are students
    campus         ENUM('Fitzwilliam Street', 'George Street') NULL,
    failed_logins  TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until   DATETIME NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at  DATETIME NULL,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(role_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_log (
    log_id      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NULL,                 -- NULL for failed logins with an unknown email
    action      VARCHAR(50) NOT NULL,              -- e.g. LOGIN_OK, LOGIN_FAIL, REGISTER, LOGOUT
    detail      VARCHAR(255) NULL,
    ip_address  VARCHAR(45) NULL,                  -- IPv4 or IPv6
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_user (user_id),
    INDEX idx_audit_time (created_at),
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;
