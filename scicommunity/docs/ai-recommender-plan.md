# SCI Community – AI/ML plan: "Recommended for you" (Harjinder Singh, Week 6)

**Problem it solves:** the survey showed 14 of 20 students find events and groups hard to find.
A short list of circles and events picked for each student puts the right activity in front of them.

| Stage | What | When |
|---|---|---|
| 1. Content-based (now) | Match a student's interest tags with each circle's or event's tags (Jaccard similarity), plus same campus and popularity. Explains every pick ("You like chess"). Code: `includes/recommend.php` | Week 6–8 |
| 2. Cold start | New students with no tags see what is popular on their own campus, and pick interests when they sign up | Week 6–8 |
| 3. Evaluation | Log when a recommended item is opened or joined; compare join rate with the plain events list in the pilot test | Weeks 10–12 |
| 4. Learned model (future) | When enough joins exist, train a collaborative-filtering model (students who joined X also joined Y) and swap it in behind the same `recommend()` call | Future work |

**Data used:** only interest tags, campus and join history inside SCI Community. No messages, no location tracking,
nothing sent to an outside AI service. Students can clear their interest tags at any time (privacy, Amit's section).

**Tables needed from Prakash:** `interests (interest_id, name)`, `user_interests (user_id, interest_id)`,
`circle_interests (circle_id, interest_id)`, and `circle_members` / `event_rsvps` for join history.
