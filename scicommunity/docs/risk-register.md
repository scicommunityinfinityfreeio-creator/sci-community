# SCI Community – Risk register (Harjinder Singh, Project Manager, Week 6)

Likelihood (L) and impact (I): 1 low, 2 medium, 3 high. Score = L × I. Reviewed at every Tuesday stand-up.

| ID | Risk | Category | L | I | Score | Owner | Response | Status |
|---|---|---|:-:|:-:|:-:|---|---|---|
| R1 | A member cannot deliver their part between Weeks 8 and 12 (time, skills or tools) | People | 2 | 3 | 6 | Harjinder | Every part has a backup owner on Trello; weekly stand-up shows blockers early; promise only what we can build | Open |
| R2 | New code breaks the working app (e.g. a security change breaks the feed) | Technical | 2 | 3 | 6 | Harjinder | GitHub commits per member; a tagged working version each week (`week6-working`); test the main flow before merging | Open |
| R3 | Database connection fails on the demo laptop | Technical | 2 | 3 | 6 | Prakash | One setup file creates the database the same way on every laptop; status page checks the connection; rehearse on the demo laptop; online copy as backup | Mitigating |
| R4 | Low attendance at stand-ups, so Dr Howard cannot see each member's work | People | 3 | 2 | 6 | Harjinder | Trello card per member each week; members who miss class post their update on Trello the same day | Open |
| R5 | Security weakness in PHP pages (injection, XSS, CSRF, stolen sessions) | Security | 2 | 3 | 6 | Amit | Threat list and permission matrix; prepared statements, escaping, CSRF tokens, security headers | Mitigating |
| R6 | Scope creep: too many features for 12 weeks | Scope | 3 | 2 | 6 | Harjinder | MVP = sign-in, feed, events, circles, alerts, moderation; everything else in the Feature Backlog as future work | Open |
| R7 | Personal data exposed (real SCI emails, student details) | Privacy | 1 | 3 | 3 | Amit | Sample accounts only; no real student data; profile visibility settings; no search engine indexing | Mitigating |
| R8 | Laptop problems on presentation day (port 3306 blocked, Apache not starting) | Technical | 2 | 2 | 4 | Harjinder | Setup file moves MySQL to a free port automatically; a second laptop and the online copy ready | Mitigating |
| R9 | The AI recommender is not ready in time | Scope | 2 | 1 | 2 | Harjinder | Simple tag matching first; a trained model only as future work | Open |
| R10 | AI-written text in secure assessments (A1, A3) | Academic integrity | 1 | 3 | 3 | Everyone | Journals and the poster text are written by each member in their own words | Open |

**Highest risks this week:** R1, R2, R3, R4, R5 and R6 (score 6).
