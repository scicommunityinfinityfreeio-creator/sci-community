-- SCI Community: BI views for evaluation (Prakash Jaisi, Database and BI Lead, Week 6)
-- Each view answers one evaluation question; sample accounts are left out so only real pilot use is counted.
-- Run after 03 and 04. Safe to run again (CREATE OR REPLACE).

-- How active is the community each week? (posts, comments, reactions per ISO week)
CREATE OR REPLACE VIEW v_weekly_activity AS
SELECT yw, SUM(posts) AS posts, SUM(comments) AS comments, SUM(reactions) AS reactions
FROM (
    SELECT YEARWEEK(p.created_at, 3) AS yw, COUNT(*) AS posts, 0 AS comments, 0 AS reactions
      FROM posts p JOIN users u ON u.user_id = p.user_id WHERE u.email NOT LIKE 'sample.%' GROUP BY yw
    UNION ALL
    SELECT YEARWEEK(c.created_at, 3), 0, COUNT(*), 0
      FROM comments c JOIN users u ON u.user_id = c.user_id WHERE u.email NOT LIKE 'sample.%' GROUP BY 1
    UNION ALL
    SELECT YEARWEEK(r.created_at, 3), 0, 0, COUNT(*)
      FROM reactions r JOIN users u ON u.user_id = r.user_id WHERE u.email NOT LIKE 'sample.%' GROUP BY 1
) t GROUP BY yw;

-- Do students find and respond to events? (interested and going per event)
CREATE OR REPLACE VIEW v_event_turnout AS
SELECT e.event_id, e.title, e.campus, e.starts_at,
       COALESCE(SUM(r.status = 'interested'), 0) AS interested,
       COALESCE(SUM(r.status = 'going'), 0)      AS going
FROM events e
LEFT JOIN event_rsvps r ON r.event_id = e.event_id
     AND r.user_id IN (SELECT user_id FROM users WHERE email NOT LIKE 'sample.%')
GROUP BY e.event_id, e.title, e.campus, e.starts_at;

-- Which circles are alive? (members and posts in the last 30 days)
CREATE OR REPLACE VIEW v_active_circles AS
SELECT c.circle_id, c.name, c.campus,
       (SELECT COUNT(*) FROM circle_members m WHERE m.circle_id = c.circle_id) AS members,
       (SELECT COUNT(*) FROM posts p WHERE p.circle_id = c.circle_id AND p.created_at > NOW() - INTERVAL 30 DAY) AS posts_30d
FROM circles c;

-- How many people use it? (distinct active users per ISO week, from successful sign-ins)
CREATE OR REPLACE VIEW v_weekly_active_users AS
SELECT YEARWEEK(a.created_at, 3) AS yw, COUNT(DISTINCT a.user_id) AS active_users
FROM audit_log a
WHERE a.action = 'LOGIN_OK'
GROUP BY yw;

-- Is moderation working? (reports by status and average hours to handle)
CREATE OR REPLACE VIEW v_moderation AS
SELECT status, COUNT(*) AS reports,
       ROUND(AVG(TIMESTAMPDIFF(MINUTE, created_at, handled_at)) / 60, 1) AS avg_hours_to_handle
FROM reports
GROUP BY status;
