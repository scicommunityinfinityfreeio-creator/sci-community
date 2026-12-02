# SCI Community – BI metrics for evaluation (Prakash Jaisi, Database and BI Lead, Week 6)

Each metric comes from a view in `sql/05_bi_views.sql`, so the numbers can be read in phpMyAdmin at any time.
Sample accounts (`sample.%`) are left out, so only real pilot use is counted.

| Evaluation question | Metric | View | Target in the pilot (Weeks 10 to 12) |
|---|---|---|---|
| Do students use the app every week? (RQ3) | distinct users who signed in per week | `v_weekly_active_users` | at least 10 of the pilot group each week |
| Is the community active? (RQ2, RQ3) | posts, comments and reactions per week | `v_weekly_activity` | activity grows week on week |
| Can students find events? (RQ1, RQ2) | Interested and Going per event | `v_event_turnout` | every event gets at least 3 responses |
| Do interest circles work? (RQ2) | members and posts in the last 30 days per circle | `v_active_circles` | at least 3 circles with posts each month |
| Is the community safe? (RQ4) | reports by status, average hours to handle | `v_moderation` | every report handled within 24 hours |

These numbers sit alongside the usability survey (SUS) and pilot feedback described in the methodology,
so the evaluation combines what students say with what they actually do in the app.
