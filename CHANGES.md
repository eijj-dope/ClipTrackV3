# ClipTrack changes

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
