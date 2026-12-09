# Assessment 2 proposal checklist, Week 7 (Harjinder Singh, Project Manager)

Dr Howard's Week 7 notice: check the proposal against the Assessment 2 requirements and leave Week 7 with a
substantially complete proposal and a clear allocation of the remaining work. Proposal due Fri 18 Dec 2026 (Week 8).

| Part of the proposal | Owner | Status | Where it is |
|---|---|---|---|
| Title, aim, objectives | Harjinder | done | Week 5 group summary |
| Problem statement and scope | Harjinder | done | Week 4 proposal paragraphs |
| Stakeholders and team responsibility table | Harjinder | done | Week 5 group summary, Trello Team list |
| Research questions (main + RQ1 to RQ5) | Amit | done, RQ5 added this week | research-questions-week7.md |
| Literature review and gap analysis | Komal | done | Week 4 proposal paragraphs |
| Competitive analysis and innovation | Komal | done, innovation added this week | what-we-add.md, innovation.md |
| Functional requirements (FR-01 to FR-15) | Madan | done, all 15 built | page-notes-week7.txt |
| Non-functional requirements (NFR-01 to NFR-12) | Amit | done, updated for six roles | Week 5 group summary + Week 6 threat list |
| Tools and technologies | Madan | done | Week 5 group summary |
| System architecture diagram | Harjinder | done | system-architecture.png |
| User flow | Komal | done, updated this week | user-flow-v2.png |
| Database design (ER diagram) | Prakash | done | er-diagram.png |
| Security, privacy and ethics | Amit | done | threat list, permission matrix, privacy section |
| Methodology and research design | Prakash | to finish | Week 7 Prakash tasks |
| Evaluation and success measures | Prakash | to finish (BI views and SUS ready) | bi-metrics.md |
| Expected outcomes | Prakash | to finish | Week 7 Prakash tasks |
| Feasibility | Harjinder | done this week | below |
| Risk register | Harjinder | done | risk register diagram |
| Schedule | Harjinder | done this week | project-schedule.png |
| Recommendations and future work | Harjinder, everyone | draft this week | below |
| References (APA 7) | everyone | to combine | each member's sources |

## Feasibility (draft)
**Technical:** the MVP is already built and tested: sign-in with two-step, roles and permission matrix, feed, events, circles,
profiles with privacy settings, campus alerts, moderation and audit log. It runs on XAMPP and online at https://sciconnect.free.nf
with the same code. **People:** five members with fixed roles, weekly stand-ups and a backup owner for every part (risk R1).
**Time:** Weeks 9 and 10 are for polish and the MVP freeze, Weeks 10 and 11 for the pilot test, Week 12 for the presentation.
**Cost:** no cost: open-source stack, free hosting, free tools (Trello, GitHub). **Limits:** free hosting blocks database views and
slows some requests; the local copy is the demo backup (risk R8).

## Recommendations and future work (draft)
1. Run the pilot with SCI students from both campuses and report SUS and BI-view results.
2. Replace tag matching with a learned recommender once there is enough join history.
3. If SCI adopts the app: SCI single sign-on, a Moodle plugin and SCI-managed hosting with backups.
4. Add study-buddy requests, polls and an ideas board, which stay in the Feature Backlog for now.
