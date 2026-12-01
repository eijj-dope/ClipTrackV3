# ClipTrack changes (round 8 on top)

## Round 8: how to apply
Copy the files over your project (no migration), then Ctrl+F5.

- The header buttons are back to how they were (Home, About, Request appointment / Account, Log out). The About button stays.
- The three-line button is now for the **side menu** of the staff pages (Dashboard, Appointments, Schedule, ...). It sits at the left of the header.
  - Computer: the side menu is open; tap the button to hide it (the page uses the full width), tap again to show it. It remembers your choice.
  - Phone or narrow window: the side menu is hidden; tap the button and it slides in over the page. Tap a menu item, the dark area, Close, or press Esc to hide it again.

Changed: `public/js/app.js`, `public/css/style.css`

---

# ClipTrack changes (round 7 on top)

## Round 7: how to apply
Copy the files over your project (no migration), then Ctrl+F5.

### Three-line menu (replaced in round 8: it is now for the side menu, the header is back to normal)
- The top bar had a three-line button. Tap it and the whole menu appears; tap it again (or pick something, tap anywhere else, or press Esc) and it hides. The lines turn into an X while it is open.
- Works the same on the home page, the booking page, the login page and the staff pages (there it holds Account and Log out).

### About
- New **About** button in the menu, and a new About section on the home page (under the gallery). The button scrolls to it, also from the booking or login page.
- The section has a heading, the shop's story, and three facts taken from your own data: number of barbers, number of services, starting price.
- Admin can edit the heading and text: Website > **About us** (a blank line starts a new paragraph, up to 900 characters). A short starter text is already there.

Changed: `app/Models/SiteSetting.php`, `public/js/app.js`, `public/css/style.css`

---

# ClipTrack changes (round 6 on top)

## Round 6: how to apply
Copy the files over your project (no migration), then Ctrl+F5.

### Looks when the page is zoomed or small (phone, zoom in/out)
- Nothing can push the page wider than the screen any more (this is what makes a phone shrink the whole page).
- Dashboard cards, the number boxes and the appointment filters now wrap by themselves at in-between widths instead of squeezing.
- On phones, tables (Appointments, Clients, Services, Messages, Accounts) show every row as a small card with labels, instead of sliding sideways.
- On phones the Show and Download dropdowns open inside the page instead of hanging off the edge.
- Very wide screens, or a browser zoomed out (page 2100px wide or more): text and page width grow a little so the layout keeps its shape.

Changed: `public/css/style.css`, `public/js/app.js`

---

# ClipTrack changes (round 5 on top)

## Round 5: how to apply
1. Copy the files in this zip over your project (same paths). No new migration. Then Ctrl+F5 in the browser.

### Fixes
- **Modals could not be closed** (Close / Cancel opened the "Close the shop" window instead). Cause: the new shop-closure window used the same function name as the one that closes every window. Renamed, so Close and Cancel work again everywhere.
- "Close the shop" window: the two date fields are level now (labels "First date" and "Last date"), with a short hint for a single day.

### One open booking per client
- An online booking is refused while the same client (same name, mobile number OR email) still has a booking that is **pending** (not confirmed or not paid yet) or **confirmed** (not yet marked Completed or No-show). Cancelled, completed and no-show bookings do not block.
- The client sees a clear message and the shop phone number. Walk-ins added by staff and rescheduling are not blocked.
- Because a confirmed booking blocks the client until it is marked, the dashboard "Needs your attention" now also lists confirmed bookings from earlier days that were never marked Completed or No-show.

Changed: `app/Http/Controllers/AppointmentController.php`, `public/js/app.js`, `public/css/style.css`

---

# ClipTrack changes (round 4 on top)

## Round 4: how to apply
1. Copy the files in this zip over your project (same paths). It includes the files of rounds 1 to 3 again, so it is safe to overwrite.
2. Run `php artisan migrate` (two new migrations: shop closed dates, refund columns).
3. Hard refresh the browser (Ctrl+F5).

### Look fixes
- Analytics "Show" dropdown: the tick boxes are small again and sit next to their words.
- Busiest times: numbers 2 and up are readable on the bright cells.
- Dashboard cards: only as tall as their content, and the names (Wednesday, long service names) no longer break in the middle.

### Basic security (staff and admin)
- Lockout: 5 wrong passwords for the same username on the same device = login locked for 15 minutes (it is written in the Activity log). The login page warns when 1 or 2 tries are left.
- New passwords need 8+ characters with a letter and a number (change password and "Forgot password?").
- Accounts still using the starter password (admin123 / staff123) see a banner until they change it. A banner also asks for a recovery email if there is none.
- Security alert email to the recovery email when the password is changed or reset, and to the old email when the recovery email is changed.
- Automatic log out after 30 minutes without activity.
- Already there: the 10 tries per minute limit, optional Face and ID check, and the one-time "Forgot password?" link.

### Shop closed dates
- Admin > Staff and hours > **Shop closed dates** > "Close the shop on a date" (one date like Dec 25, or a range, with a reason).
- Closed dates cannot be booked: online, walk-in, or by rescheduling. The booking page shows "closed on" dates and the time list says the shop is closed.
- Existing bookings on that date are not cancelled; you are told how many to move or cancel.
- "Open again" removes a closed date.

### Downpayment refund when the shop cancels
- Cancelling a booking whose downpayment was already received: the client gets the cancellation email saying the downpayment will be refunded.
- The booking shows **Refund due** (also in "Needs your attention" on the dashboard). After you send the money back by GCash, press **Refund sent** and enter the GCash reference number of the refund. The client gets a "Refund sent" email. Everything is in the Activity log.
- The system cannot send the money itself; the refund is sent by hand in your GCash app.

New: `database/migrations/2026_12_03_*` (2), `app/Models/ShopClosure.php`, `app/Http/Controllers/ClosureController.php`, `app/Mail/SecurityAlertMail.php`, `resources/views/emails/security-alert.blade.php`
Changed: `AuthController`, `AppointmentController`, `app/Support/Availability.php`, `app/Support/Notifier.php`, `app/Models/Appointment.php`, `resources/views/emails/booking.blade.php`, `routes/web.php`, `public/js/app.js`, `public/css/style.css`

---

# ClipTrack changes (round 3 on top)

## Round 3: how to apply
1. Copy the files in this zip over your project (same paths). It includes the files of rounds 1 and 2 again, so it is safe to overwrite.
2. No new migration this time. (`php artisan migrate` is harmless if you want to run it.)
3. Hard refresh the browser (Ctrl+F5) so the new `app.js` and `style.css` load.

### Main dashboard = the overview
- **Sales** card: total of the last 30 days, change vs the 30 days before, and a bar graph. Tap it to open Analytics.
- **Feedback** card (admin): average rating in stars, how many feedback, response rate and the latest comments. Tap it to open Feedback.
- **Top services** and **Busiest days** cards (last 30 days). Tap to open Analytics.
- **Recent activity** card (admin): the last 5 actions. Tap to open the Activity log.
- The existing numbers, "Needs your attention" and "Today's bookings" stay. Staff see the same dashboard without the admin-only cards.

### Analytics
- Filters are now dropdowns: **Period**, **Barber** (admin) and **Show**.
- **Show** lets you tick only the parts you want: Summary numbers, Sales over time, Sales by service, Bookings by status, New and returning / cancellations, **Busiest days (new)**, Busiest times, Barbers, Top customers.
- **Download** (CSV, opens in Excel): "Only what I chose to show" gives a file with just the ticked parts. "Every sale, one row each" is the old sales list.

### Activity log (was "Audit log")
- Renamed everywhere. New filters: **When** (all time, today, 7 days, 30 days, this month, custom dates), **Person**, **Type**, and a **Search** box. "Clear filters" resets them.
- Shows the latest 300 matches (and how many were found in total).

New: none
Changed: `app/Http/Controllers/AnalyticsController.php`, `app/Http/Controllers/AuditController.php`, `app/Models/AuditLog.php`, `routes/web.php`, `public/js/app.js`, `public/css/style.css`

---

# ClipTrack changes (round 2 on top)

## Round 2: how to apply
1. Copy the files in this zip over your project (same paths). This zip includes the round 1 files again, so it is safe to overwrite.
2. Run `php artisan migrate` (only the new `2026_12_02_000001_add_downpayment_to_appointments_table` runs).
3. Put your GCash QR picture at `public/images/gcash-qr.png` (PNG). Without it, the email shows the number only.
4. Log in as admin > **Website** > **Downpayment (GCash)**: fill in the GCash number, account name and amount, then Save. (Or set GCASH_NUMBER, GCASH_NAME, DOWNPAYMENT_AMOUNT in `.env`.) No GCash number, or amount 0 = downpayment is off.
5. Hard refresh the browser (Ctrl+F5).

### GCash downpayment
- Online booking: the "Request received" email now has the downpayment box (amount, GCash number, account name, QR). The thank-you screen after booking shows the same.
- Staff/admin cannot Confirm an online booking until the downpayment is recorded. On a pending booking the button is **Downpayment received**: staff checks GCash, types the reference number (6 to 20 digits), then **Confirm** appears. The server enforces this too.
- **Not paid** undoes a wrong entry. Every step is in the Audit log.
- Walk-ins never need a downpayment. Bookings made before this update are not affected.

### Input limits
- Mobile number: numbers only, max 11 digits. Names: letters, spaces, apostrophe, dash, dot, max 50. Email: no spaces, max 100. Service name max 60, price numbers only. Passwords max 100.
- The server checks the same rules (name and email on both booking forms).

### Walk-in
- The word "optional" is removed from the mobile and email labels (the fields still do not have to be filled).

New: `database/migrations/2026_12_02_000001_...`, `app/Support/Deposit.php`
Changed: `app/Support/Notifier.php`, `AppointmentController`, `SiteController`, `ServiceController`, `app/Models/Appointment.php`, `app/Models/SiteSetting.php`, `routes/web.php`, `resources/views/emails/booking.blade.php`, `.env.example`, `public/js/app.js`

---

# Round 1 notes

## How to apply
1. Back up your database first (step 3 deletes extra login accounts).
2. Copy the files in this zip over your project (same paths). Delete `database/seeders/BarberStaffSeeder.php`.
3. Optional: add `ADMIN_EMAIL=` and `STAFF_EMAIL=` to your `.env` (recovery emails for the two accounts).
4. Run `php artisan migrate`
5. Hard refresh the browser (Ctrl+F5) so the new `app.js` loads.
6. Log in, open **Account** (top right) and set your recovery email if you did not use step 3.

## 1. Only two login accounts: admin and staff
- Migration `2026_12_01_000004_reduce_to_two_accounts` keeps the first admin and the first staff account and deletes every other login account (and their face/ID data).
- The remaining staff account is now a shared front-desk login (not tied to one barber).
- Barbers (Ramon, Migs, Jun) are NOT login accounts. They are still the people bookings are assigned to.
- The staff account sees shop-wide Analytics (before, each staff account saw only their own numbers).
- `php artisan migrate:fresh --seed` now creates `admin` / `admin123` and `staff` / `staff123`.

## 2. Forgot password
- Login page has a "Forgot password?" button.
- Enter username or recovery email, a one-time link (valid 60 minutes) is emailed using your existing SMTP settings. The page always gives the same answer, so nobody can check which accounts exist.
- Link opens `/reset-password/<token>` where the new password is set. Only a hash of the token is stored.
- New **Account** window (top right) to set the recovery email and change the password.

## 3. Booking form: no barber choice
Applies to the public form, the walk-in form and rescheduling. A barber is picked at random among barbers who:
1. are not marked absent on that date,
2. are not on their day off and the service fits inside their hours,
3. have no appointment at that time (and perform the service).
- A time shows as open when at least one barber can take it.
- Rescheduling keeps the same barber if they are free, otherwise another available barber is picked.
- Absence: Admin > Staff and hours > **Mark absent** (single date or range, optional reason). Existing bookings are not cancelled; you are told how many need rescheduling.
- Day off = a day not ticked under "Working days" (already existed).

## Files
New: 4 migrations (2026_12_01_*), `app/Models/StaffAbsence.php`, `app/Mail/PasswordResetMail.php`, `resources/views/emails/password-reset.blade.php`
Changed: `app/Support/Availability.php`, `AppointmentController`, `AuthController`, `StaffController`, `AnalyticsController`, `app/Models/User.php`, `app/Models/Staff.php`, `routes/web.php`, `database/seeders/DatabaseSeeder.php`, `.env.example`, `public/js/app.js`, `public/js/site-config.js`
Deleted: `database/seeders/BarberStaffSeeder.php` (old, created users with a "barber" role that no longer exists)
