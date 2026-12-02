# SCI Community – Permission matrix (Amit Thakur, Week 6)

Applied in PHP on every request (`auth/includes/permissions.php`): pages and actions call
`require_permission('<action>')`, so changing a URL, a hidden form field or a JavaScript call never gives extra access.
There is no guest or public access: SCI Community is for SCI students and staff only (Dr Howard, Week 6).

✔ = allowed · ✘ = not allowed · ✔* = only if the other person's privacy setting allows it

| Action | Student | Staff | IT support | Moderator | Web admin | Super admin |
|---|:-:|:-:|:-:|:-:|:-:|:-:|
| View feed and events | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| Create, edit own, delete own posts | ✔ | ✔ | ✘ | ✔ | ✔ | ✔ |
| Comment, react, follow, join circles | ✔ | ✔ | ✘ | ✔ | ✔ | ✔ |
| Respond Interested / Going | ✔ | ✔ | ✘ | ✔ | ✔ | ✔ |
| View another person's profile | ✔* | ✔* | ✘ | ✔* | ✔* | ✔* |
| Block a user, report content | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| Create events, post campus alerts | ✘ | ✔ | ✘ | ✘ | ✔ | ✔ |
| Handle reports, hide content | ✘ | ✘ | ✘ | ✔ | ✘ | ✔ |
| View the user list | ✘ | ✘ | ✔ | ✘ | ✔ | ✔ |
| Change roles | ✘ | ✘ | ✘ | ✘ | ✘ | ✔ |
| View the audit log | ✘ | ✘ | ✘ | ✘ | ✘ | ✔ |

## Account rules

| Rule | Student / staff | Web admin, moderator, IT, super admin |
|---|---|---|
| Two-step sign-in | offered | required before any admin page opens |
| Idle sign-out | 30 minutes | 15 minutes |
| Wrong password lockout | 5 tries → 15 minutes | same |
| Failed sign-ins from one IP address | 10 in 15 minutes → paused | same |

The first account on a new install becomes the super admin; everyone else signs up as a student.
Only the super admin can change roles (`admin/roles.php`), and every change is logged as `ROLE_CHANGED`.
