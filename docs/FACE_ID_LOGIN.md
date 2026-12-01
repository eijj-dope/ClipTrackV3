# Face and ID login (how it works)

Who: staff and admin. Where: the "Face and ID" page in the dashboard.
The check is done by **ID Analyzer** (https://www.idanalyzer.com), an outside identity-verification service.

## One-time setup
1. Make an account at https://portal2.idanalyzer.com and copy your **API key** (free plan: 100 API credits a month).
2. In the portal, open **KYC Profiles** and use (or make) a profile that has these switched on:
   document authentication (fake / edited / screen / photocopy checks), face match between selfie and ID,
   and liveness / deepfake checks on the selfie. The ready-made `security_medium` profile is the default here;
   `security_high` is stricter (more real IDs refused). Set `IDANALYZER_PROFILE` to the one you want.
3. Put these in `.env` (never in `public/js`, the key must stay on the server):
   ```
   IDANALYZER_API_KEY=your-key-here
   IDANALYZER_REGION=us
   IDANALYZER_PROFILE=security_medium
   # only if you see "cURL error 60: SSL certificate problem" on XAMPP / Windows:
   # IDANALYZER_CA_BUNDLE=C:\xampp\php\extras\ssl\cacert.pem
   ```
4. Run `php artisan migrate` (adds the `provider` column), then `php artisan config:clear`.

## Registering (once)
1. Consent (says the pictures go to ID Analyzer). 2. Selfie (front camera, oval guide).
3. ID: type, number and a photo of the real ID (camera or upload). 4. Confirm with the password.
The server sends the selfie + ID photo to ID Analyzer. It must answer **accept**: the ID is a genuine document and
the selfie is a live person who is the one on the ID. The number you type must end the same as the number read on the ID.

## Logging in (after registering)
1. Username + password (not logged in yet).
2. Selfie (live camera).
3. ID: show the same real ID and type the last 4 characters of its number. The server asks ID Analyzer to check the ID
   and selfie, then checks the ID is the one registered (last 4 match, and the number read on the ID matches too).
5 wrong tries = start again from the password. "Retake selfie" is available on step 3.
If ID Analyzer cannot be reached (no key, no internet, no credits) the login is NOT let through and the wrong-try
counter does not move; the admin can use the emergency ways below.
People who have not registered log in with just a password. People registered with the OLD face system (before ID
Analyzer) also log in with just a password until they register again.

## The camera
- ID step: no face oval, never mirrored (text reads normally, also on a laptop), whole frame shown.
- Phones (more than one camera): a switch-camera button in the corner. The ID camera opens the back camera first.
- Selfie step: front camera, oval guide, preview mirrored like a mirror (the picture sent is never mirrored).

## What is stored
Here (database table `biometric_profiles`, encrypted with APP_KEY): ID type, ID number, and the ID photo. No selfie.
At ID Analyzer: whatever your account and KYC profile keep (see Transaction Vault / data retention in the portal).
Set retention there to what you are comfortable with. Only the owner can view their own ID photo on the page.

## Settings and recovery
- `.env`: BIOMETRIC_LOGIN=false switches the check off.
- Admin: Face and ID page > Accounts > Reset.
- Emergency: `php artisan biometrics:reset admin`

## Limits
- Every check costs ID Analyzer credits (a failed try too). Check the portal for how many credits one scan uses.
- Which IDs work: government-issued documents ID Analyzer supports (https://www.idanalyzer.com/en/supported-documents).
  School and company IDs are not accepted. Test your own Philippine IDs before relying on this.
- Only the front of the ID is sent. If your profile requires the back side, tell us and we add it.
- The camera works only on https:// sites or localhost.
- Keep APP_KEY safe. Without it the stored data cannot be read.
