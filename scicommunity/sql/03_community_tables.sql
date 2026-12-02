-- SCI Community: community tables and sample data (Prakash Jaisi, Database and BI Lead, Week 6)
-- Feed (Madan's feed.php), events (events.php), circles, follows, campus alerts and the interest tags
-- used by Harjinder's recommender. is_hidden lets moderators hide posts and comments (Amit's moderation queue).
-- Runs after 01 and 02 (needs users). Safe to run again: tables are only created once and the
-- sample data is only added when the tables are empty. Sample accounts cannot sign in.

-- ---------- interests ----------
CREATE TABLE IF NOT EXISTS interests (
    interest_id  SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(40) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_interests (
    user_id      INT UNSIGNED NOT NULL,
    interest_id  SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, interest_id),
    CONSTRAINT fk_ui_user     FOREIGN KEY (user_id)     REFERENCES users(user_id)         ON DELETE CASCADE,
    CONSTRAINT fk_ui_interest FOREIGN KEY (interest_id) REFERENCES interests(interest_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- circles ----------
CREATE TABLE IF NOT EXISTS circles (
    circle_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(80) NOT NULL UNIQUE,
    category     VARCHAR(30) NOT NULL,
    description  VARCHAR(400) NULL,
    campus       ENUM('Fitzwilliam Street', 'George Street', 'Both') NOT NULL DEFAULT 'Both',
    created_by   INT UNSIGNED NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_circles_creator FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS circle_members (
    circle_id  INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NOT NULL,
    role       ENUM('organiser', 'member') NOT NULL DEFAULT 'member',
    joined_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (circle_id, user_id),
    INDEX idx_cm_user (user_id),
    CONSTRAINT fk_cm_circle FOREIGN KEY (circle_id) REFERENCES circles(circle_id) ON DELETE CASCADE,
    CONSTRAINT fk_cm_user   FOREIGN KEY (user_id)   REFERENCES users(user_id)     ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS circle_interests (
    circle_id    INT UNSIGNED NOT NULL,
    interest_id  SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (circle_id, interest_id),
    CONSTRAINT fk_ci_circle   FOREIGN KEY (circle_id)   REFERENCES circles(circle_id)     ON DELETE CASCADE,
    CONSTRAINT fk_ci_interest FOREIGN KEY (interest_id) REFERENCES interests(interest_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- feed ----------
CREATE TABLE IF NOT EXISTS posts (
    post_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    circle_id   INT UNSIGNED NULL,                   -- NULL = whole community feed
    body        TEXT NOT NULL,
    is_hidden   TINYINT(1) NOT NULL DEFAULT 0,       -- set by a moderator
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_posts_time (created_at),
    CONSTRAINT fk_posts_user   FOREIGN KEY (user_id)   REFERENCES users(user_id)     ON DELETE CASCADE,
    CONSTRAINT fk_posts_circle FOREIGN KEY (circle_id) REFERENCES circles(circle_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS comments (
    comment_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id     INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    body        VARCHAR(500) NOT NULL,
    is_hidden   TINYINT(1) NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_comments_post (post_id, created_at),
    CONSTRAINT fk_comments_post FOREIGN KEY (post_id) REFERENCES posts(post_id) ON DELETE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reactions (
    post_id     INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    type        ENUM('like', 'celebrate', 'helpful') NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (post_id, user_id),                  -- one reaction per person per post
    CONSTRAINT fk_reactions_post FOREIGN KEY (post_id) REFERENCES posts(post_id) ON DELETE CASCADE,
    CONSTRAINT fk_reactions_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS follows (
    follower_id  INT UNSIGNED NOT NULL,
    followed_id  INT UNSIGNED NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (follower_id, followed_id),
    INDEX idx_follows_followed (followed_id),
    CONSTRAINT fk_follows_follower FOREIGN KEY (follower_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_follows_followed FOREIGN KEY (followed_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- events ----------
CREATE TABLE IF NOT EXISTS events (
    event_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(120) NOT NULL,
    description  TEXT NULL,
    category     VARCHAR(30) NOT NULL,
    starts_at    DATETIME NOT NULL,
    campus       ENUM('Fitzwilliam Street', 'George Street') NOT NULL,
    room         VARCHAR(40) NULL,
    circle_id    INT UNSIGNED NULL,
    created_by   INT UNSIGNED NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_events_start (starts_at),
    CONSTRAINT fk_events_circle  FOREIGN KEY (circle_id)  REFERENCES circles(circle_id) ON DELETE SET NULL,
    CONSTRAINT fk_events_creator FOREIGN KEY (created_by) REFERENCES users(user_id)     ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS event_rsvps (
    event_id      INT UNSIGNED NOT NULL,
    user_id       INT UNSIGNED NOT NULL,
    status        ENUM('interested', 'going') NOT NULL,
    responded_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (event_id, user_id),
    INDEX idx_rsvps_user (user_id),
    CONSTRAINT fk_rsvps_event FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
    CONSTRAINT fk_rsvps_user  FOREIGN KEY (user_id)  REFERENCES users(user_id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- campus alerts ----------
CREATE TABLE IF NOT EXISTS alerts (
    alert_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    message    VARCHAR(300) NOT NULL,
    campus     ENUM('Fitzwilliam Street', 'George Street', 'Both') NOT NULL DEFAULT 'Both',
    posted_by  INT UNSIGNED NULL,
    starts_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ends_at    DATETIME NULL,
    INDEX idx_alerts_time (starts_at, ends_at),
    CONSTRAINT fk_alerts_user FOREIGN KEY (posted_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==================== sample data (only into empty tables) ====================
-- Sample accounts: the password hash '!' can never match, so nobody can sign in as them.
INSERT IGNORE INTO users (full_name, email, password_hash, role_id, campus) VALUES
    ('Mia Chen',      'sample.mia@mysci.edu.au',    '!', 2, 'Fitzwilliam Street'),
    ('Arjun Patel',   'sample.arjun@mysci.edu.au',  '!', 2, 'George Street'),
    ('Sofia Rossi',   'sample.sofia@mysci.edu.au',  '!', 2, 'George Street'),
    ('Daniel Okoro',  'sample.daniel@mysci.edu.au', '!', 2, 'Fitzwilliam Street'),
    ('Campus Team',   'sample.staff@mysci.edu.au',  '!', 3, 'Fitzwilliam Street');

SET @mia = (SELECT user_id FROM users WHERE email = 'sample.mia@mysci.edu.au');
SET @arj = (SELECT user_id FROM users WHERE email = 'sample.arjun@mysci.edu.au');
SET @sof = (SELECT user_id FROM users WHERE email = 'sample.sofia@mysci.edu.au');
SET @dan = (SELECT user_id FROM users WHERE email = 'sample.daniel@mysci.edu.au');
SET @stf = (SELECT user_id FROM users WHERE email = 'sample.staff@mysci.edu.au');

INSERT IGNORE INTO interests (name) VALUES
    ('coding'), ('ai'), ('chess'), ('games'), ('food'), ('social'), ('photography'),
    ('volunteering'), ('sport'), ('study'), ('career'), ('culture');

INSERT INTO circles (name, category, description, campus, created_by)
SELECT * FROM (
    SELECT 'Web Developers' AS name, 'Tech' AS category, 'PHP, JavaScript and web projects. Show what you are building.' AS description, 'Both' AS campus, @mia AS created_by UNION ALL
    SELECT 'Chess Club', 'Games', 'Casual games after class. Beginners welcome.', 'George Street', @sof UNION ALL
    SELECT 'Food from Home', 'Culture', 'Share recipes and find lunch buddies from your country.', 'Both', @arj UNION ALL
    SELECT 'ICT907 Study Group', 'Study', 'Weekly study sessions for the capstone unit.', 'Fitzwilliam Street', @mia UNION ALL
    SELECT 'Volunteers', 'Community', 'Volunteering and skill swap around Sydney.', 'Both', @dan
) s WHERE NOT EXISTS (SELECT 1 FROM circles);

INSERT IGNORE INTO circle_interests (circle_id, interest_id)
SELECT c.circle_id, i.interest_id FROM circles c JOIN interests i ON
    (c.name = 'Web Developers'     AND i.name IN ('coding', 'ai', 'career')) OR
    (c.name = 'Chess Club'         AND i.name IN ('chess', 'games')) OR
    (c.name = 'Food from Home'     AND i.name IN ('food', 'culture', 'social')) OR
    (c.name = 'ICT907 Study Group' AND i.name IN ('study', 'coding')) OR
    (c.name = 'Volunteers'         AND i.name IN ('volunteering', 'social'));

INSERT IGNORE INTO circle_members (circle_id, user_id, role)
SELECT c.circle_id, c.created_by, 'organiser' FROM circles c WHERE c.created_by IS NOT NULL;
INSERT IGNORE INTO circle_members (circle_id, user_id)
SELECT c.circle_id, u.user_id FROM circles c JOIN users u ON u.email LIKE 'sample.%' AND u.role_id = 2
WHERE (c.name, u.email) IN (('Web Developers', 'sample.arjun@mysci.edu.au'), ('Web Developers', 'sample.daniel@mysci.edu.au'),
                            ('Chess Club', 'sample.daniel@mysci.edu.au'), ('Food from Home', 'sample.mia@mysci.edu.au'),
                            ('Food from Home', 'sample.sofia@mysci.edu.au'), ('ICT907 Study Group', 'sample.arjun@mysci.edu.au'));

INSERT IGNORE INTO user_interests (user_id, interest_id)
SELECT u.user_id, i.interest_id FROM users u JOIN interests i ON
    (u.email = 'sample.mia@mysci.edu.au'    AND i.name IN ('coding', 'study', 'food')) OR
    (u.email = 'sample.arjun@mysci.edu.au'  AND i.name IN ('coding', 'ai', 'career')) OR
    (u.email = 'sample.sofia@mysci.edu.au'  AND i.name IN ('chess', 'games', 'photography')) OR
    (u.email = 'sample.daniel@mysci.edu.au' AND i.name IN ('volunteering', 'sport', 'chess'));

INSERT INTO posts (user_id, body, created_at)
SELECT * FROM (
    SELECT @sof AS user_id, 'Anyone up for a chess game at George Street after class on Thursday? Beginners welcome.' AS body, NOW() - INTERVAL 3 HOUR AS created_at UNION ALL
    SELECT @dan, 'The Level 2 lift at Fitzwilliam Street is working again. Thanks to the facilities team!', NOW() - INTERVAL 70 MINUTE UNION ALL
    SELECT @mia, 'Study group for ICT907 this Thursday, 5 pm, Room 2.04. Bring your laptop and your sprint questions.', NOW() - INTERVAL 25 MINUTE
) s WHERE NOT EXISTS (SELECT 1 FROM posts);

INSERT IGNORE INTO comments (post_id, user_id, body)
SELECT p.post_id, @dan, 'Count me in!' FROM posts p WHERE p.user_id = @sof AND NOT EXISTS (SELECT 1 FROM comments) LIMIT 1;
INSERT IGNORE INTO comments (post_id, user_id, body)
SELECT p.post_id, @arj, 'I will be there, thanks Mia' FROM posts p WHERE p.user_id = @mia AND (SELECT COUNT(*) FROM comments) < 2 LIMIT 1;

INSERT IGNORE INTO reactions (post_id, user_id, type)
SELECT p.post_id, r.uid, r.t FROM posts p
JOIN (SELECT @mia AS uid, 'like' AS t, @sof AS author UNION ALL SELECT @dan, 'like', @sof UNION ALL
      SELECT @sof, 'helpful', @mia UNION ALL SELECT @dan, 'like', @mia UNION ALL SELECT @arj, 'celebrate', @mia) r
  ON p.user_id = r.author;

INSERT IGNORE INTO follows (follower_id, followed_id) VALUES (@arj, @mia), (@sof, @mia), (@dan, @sof), (@mia, @arj);

INSERT INTO events (title, description, category, starts_at, campus, room, created_by)
SELECT * FROM (
    SELECT 'ICT907 study session' AS title, 'Bring your laptop and sprint questions.' AS description, 'Study' AS category,
           DATE(NOW() + INTERVAL 2 DAY) + INTERVAL 17 HOUR AS starts_at, 'Fitzwilliam Street' AS campus, 'Room 2.04' AS room, @stf AS created_by UNION ALL
    SELECT 'New students welcome lunch', 'Meet students from both campuses. Free lunch.', 'Social', DATE(NOW() + INTERVAL 3 DAY) + INTERVAL 12 HOUR + INTERVAL 30 MINUTE, 'George Street', 'Level 1', @stf UNION ALL
    SELECT 'Chess night', 'Casual games, boards provided.', 'Games', DATE(NOW() + INTERVAL 4 DAY) + INTERVAL 18 HOUR, 'George Street', 'Room 3.01', @sof UNION ALL
    SELECT 'Careers in cybersecurity (guest lecture)', 'Industry speaker on security careers.', 'Career', DATE(NOW() + INTERVAL 6 DAY) + INTERVAL 16 HOUR, 'Fitzwilliam Street', 'Lecture Theatre', @stf UNION ALL
    SELECT 'Volunteer day: Parramatta Park clean-up', 'Meet at the George Street entrance.', 'Community', DATE(NOW() + INTERVAL 9 DAY) + INTERVAL 9 HOUR, 'George Street', NULL, @dan
) s WHERE NOT EXISTS (SELECT 1 FROM events);

INSERT IGNORE INTO event_rsvps (event_id, user_id, status)
SELECT e.event_id, u.user_id, IF(u.email IN ('sample.mia@mysci.edu.au', 'sample.arjun@mysci.edu.au'), 'going', 'interested')
FROM events e JOIN users u ON u.email LIKE 'sample.%' AND u.role_id = 2
WHERE e.title IN ('ICT907 study session', 'New students welcome lunch');

INSERT INTO alerts (message, campus, posted_by, starts_at, ends_at)
SELECT 'Level 2 lift is under maintenance today. Use the stairs or the George Street entrance.', 'Fitzwilliam Street', @stf, NOW(), NOW() + INTERVAL 1 DAY
WHERE NOT EXISTS (SELECT 1 FROM alerts);
