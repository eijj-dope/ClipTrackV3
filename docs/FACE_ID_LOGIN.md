# Face and ID login (how it works)

Who: staff and admin. Where: the "Face and ID" page in the dashboard.

## Registering (once)
1. Consent. 2. Face scan (5 captures). 3. ID: type, number and a photo of the ID
(its face must match the scanned face). 4. Confirm with the password.

## Logging in (after registering)
1. Username + password (not logged in yet).
2. Face check: live camera, with a "turn your head to the left/right" test (a photo cannot do it).
3. ID check: show the same ID. Its face must match the registered ID, the last 4 characters
   of the ID number must match, and the face on it must match the person at the camera.
5 wrong tries = start again from the password. People who have not registered log in with just a password.

## What is stored
Only encrypted "face prints" (128 numbers per scan) and the encrypted ID photo, in the
`biometric_profiles` table, encrypted with APP_KEY. No selfies. Only the owner can view their ID photo.

## Settings and recovery
- `.env`: BIOMETRIC_LOGIN=false switches the check off.
- Admin: Face and ID page > Accounts > Reset.
- Emergency: `php artisan biometrics:reset admin`
- Thresholds: app/Support/FaceMatcher.php (smaller number = stricter).

## Install
Copy the files over the project, then run: php artisan migrate

## Limits
- The head-turn check runs in the browser, so it stops casual photo spoofing, not a determined attacker.
- The camera works only on https:// sites or localhost.
- Keep APP_KEY safe. Without it the stored data cannot be read.
- Face recognition: face-api.js (MIT licence, files in public/vendor/face-api).
