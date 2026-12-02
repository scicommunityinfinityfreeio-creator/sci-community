-- SCI Community: Week 6 security tables (Amit Thakur, Cybersecurity and Research Lead)
-- Dr Howard, Week 6: separate moderator, IT and super admin roles, report and block with a
-- moderator review process, rate limiting by IP address, and profile privacy controls.
-- Safe to run more than once. Does not depend on the community tables (03_...).

-- 1. Roles. Admin (4) is the web admin. Guests have no account: the app is campus only.
INSERT IGNORE INTO roles (role_id, role_name) VALUES
    (5, 'moderator'),
    (6, 'it'),
    (7, 'super_admin');

-- 2. Profile privacy: who can see my profile and my event responses
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS profile_visibility ENUM('members', 'circles', 'only_me') NOT NULL DEFAULT 'members',
    ADD COLUMN IF NOT EXISTS show_event_responses TINYINT(1) NOT NULL DEFAULT 1;

-- 3. Every sign-in attempt, used to slow down guessing from one network address
CREATE TABLE IF NOT EXISTS login_attempts (
    attempt_id    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip_address    VARCHAR(45) NOT NULL,
    succeeded     TINYINT(1) NOT NULL DEFAULT 0,
    attempted_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_attempt_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB;

-- 4. Reports sent to the moderator queue, with a record of who handled each one and what they did
CREATE TABLE IF NOT EXISTS reports (
    report_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reporter_id   INT UNSIGNED NOT NULL,
    target_type   ENUM('post', 'comment', 'user', 'event') NOT NULL,
    target_id     INT UNSIGNED NOT NULL,
    reason        ENUM('spam', 'harassment', 'hate', 'false_information', 'privacy', 'other') NOT NULL,
    note          VARCHAR(300) NULL,
    status        ENUM('open', 'dismissed', 'content_hidden', 'user_warned') NOT NULL DEFAULT 'open',
    handled_by    INT UNSIGNED NULL,
    handled_note  VARCHAR(300) NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    handled_at    DATETIME NULL,
    UNIQUE KEY uq_one_report (reporter_id, target_type, target_id),
    INDEX idx_reports_status (status, created_at),
    CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_reports_handler  FOREIGN KEY (handled_by)  REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. Blocks: a blocked user's posts and comments are hidden from the person who blocked them
CREATE TABLE IF NOT EXISTS user_blocks (
    blocker_id  INT UNSIGNED NOT NULL,
    blocked_id  INT UNSIGNED NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (blocker_id, blocked_id),
    CONSTRAINT fk_blocks_blocker FOREIGN KEY (blocker_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_blocks_blocked FOREIGN KEY (blocked_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. One super admin. On an existing install, the earliest admin (or else the earliest account)
--    becomes super admin if there is none yet (sample accounts never). On a new install the first person to register does.
SET @has_super = (SELECT COUNT(*) FROM users WHERE role_id = 7);
SET @first_id  = (SELECT user_id FROM users WHERE email NOT LIKE 'sample.%' ORDER BY (role_id = 4) DESC, user_id LIMIT 1);
UPDATE users SET role_id = 7 WHERE @has_super = 0 AND user_id = @first_id;
