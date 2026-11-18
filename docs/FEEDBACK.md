# Client feedback

## How it works
1. Staff or admin marks a booking **Completed**.
2. The client gets an email "How was your visit?" with a **Leave feedback** button (one email per visit, even if the
   status is changed again). It also appears on the admin **Messages** page as "Feedback request".
3. The link opens a page (no login) where the client picks 1 to 5 stars, can write a comment, chooses the name to show
   (default "Juan D."), and agrees (or not) to show it on the website. The link works once and for 60 days.
4. Feedback with a written comment that the client agreed to show appears on the landing page ("What our clients say",
   6 per page) together with the average rating. The heading and description can be changed on the **Website** page.

## Admin: Feedback page (admin only)
- See all feedback with the real client name, service, barber and dates; filter: All / On the website / Removed / Private.
- **Remove from website**: hides it from the landing page and from the average. It can be shown again.
- **Delete forever**: removes it completely.
- There is NO edit: nobody can change what a client wrote.
- Every action is written to the audit log.

## Good to know
- The email is only sent if the client has an email address and NOTIFY_EMAIL is on (see .env). If not, the dashboard says
  "No email on file, so no feedback request was sent."
- The link in the email uses the website address you opened the dashboard on. In production, make sure APP_URL in .env is your real address.
- Only plain text is stored (HTML tags are removed) and everything is escaped when shown.
- Private feedback (client did not agree to show it) still counts in the average, but is never shown publicly.

## Install
Copy the files over the project, then run: php artisan migrate
