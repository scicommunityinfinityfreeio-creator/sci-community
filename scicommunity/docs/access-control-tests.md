# Access-control and privacy tests, Week 7 (Amit Thakur)

New pages this week (circles, profiles, alerts, new event) were checked against the permission matrix.
All tests ran on a local test copy with sample accounts only.

| # | Test | Expected | Result |
|---|---|---|---|
| A1 | Student opens another student's profile set to "only me" | first name only, no interests, circles or events | pass |
| A2 | Student opens a profile set to "my circles" without sharing a circle | first name only | pass |
| A3 | Same student after joining one of that person's circles | full profile | pass |
| A4 | Change the profile id in the address to a number that does not exist | same "not available" page (404) as a hidden profile, so ids cannot be probed | pass |
| A5 | Moderator or super admin opens any profile | full profile (needed for moderation) | pass |
| A6 | Student opens the New event page | 403, logged as ACCESS_DENIED | pass |
| A7 | Student sends a forged "post alert" form | 403, nothing saved | pass |
| A8 | Privacy setting changed | PRIVACY_CHANGED in the audit log | pass |
| A9 | More than 20 posts in one hour (FR-15) | further posts refused, RATE_LIMITED logged | pass |
| A10 | A post or circle post containing HTML | shown as plain text | pass |

Anas, Elgamal and Youssef (2024) describe broken access control as attackers getting round the permissions a user was given,
which is why every new page checks the permission matrix and the privacy setting on the server, not in the browser.

Anas, A., Elgamal, S., & Youssef, B. (2024). Survey on detecting and preventing web application broken access control attacks. *International Journal of Electrical and Computer Engineering*, *14*(1), 772–781. https://doi.org/10.11591/ijece.v14i1.pp772-781
