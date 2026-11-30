# Text messages (SMS) with TextBee

TextBee (https://textbee.dev) turns **your own Android phone** into the SMS sender. ClipTrack tells TextBee "send this text to this number", and TextBee makes your phone send it from your SIM card. There is no separate SMS company to pay, but your phone has to be working.

## What clients get a text
| When | Text (example) |
|---|---|
| Client books online | "ClipTop Barbers: Hi Carlo, we got your request for Classic haircut on Fri, Nov 20 at 9:00 AM. We will confirm soon. Ref #16" |
| Booking confirmed | "...Confirmed! Classic haircut with Ramon on Fri, Nov 20 at 9:00 AM. See you!" |
| Booking cancelled or rescheduled | A short notice with the new details |
| Day before (reminder) | A reminder (needs the scheduler, see below) |
| Visit completed | "...Thanks for visiting, Carlo! How did we do? Tell us here: https://yoursite/feedback/..." |

The client needs a mobile number on the booking. Texts go to that number.

## Step 1: Get TextBee ready (about 10 minutes)
1. On a computer, go to **textbee.dev** and create an account (sign up, confirm your email).
2. On the **Android phone** that will send the texts, install the **TextBee app** (download link on textbee.dev). iPhone is not supported.
3. Open the app, give it permission to send SMS, and connect it to your account (scan the QR code shown on the TextBee dashboard).
4. On the dashboard, make sure your phone shows as an **enabled device**. Copy its **Device ID** if you want to name the phone yourself (optional).
5. On the dashboard, create an **API key** and copy it. Treat it like a password.
6. Check the current plan limits on textbee.dev. At the time of writing, the free plan allowed **50 messages a day and 300 a month**.

## Step 2: Put the settings in `.env`
Open the `.env` file (on your computer, or on the server) and set these lines:

```
NOTIFY_SMS=true
SMS_DRIVER=textbee
TEXTBEE_API_KEY=paste-your-api-key-here
TEXTBEE_DEVICE_ID=
TEXTBEE_SIM_SLOT=
SMS_EVENTS=all
```
- `TEXTBEE_DEVICE_ID`: leave empty to use your default phone, or paste the Device ID.
- `TEXTBEE_SIM_SLOT`: only for a dual-SIM phone. `0` = SIM 1, `1` = SIM 2.
- On the server (InfinityFree), upload the changed `.env` and hard refresh. If you changed settings and nothing happens, the server may still remember the old ones, so wait a minute and try again.

## Step 3: Test it (no booking needed)
1. Log in as admin and open **Messages**.
2. The top card should say **Text messages (SMS)  TextBee**.
3. Type **your own mobile number** in the box and press **Send test text**.
4. Green message "Accepted..." means TextBee took the text and your phone is sending it. It should arrive in a few seconds.
5. If it shows a red message, read it. The common ones:

| Message | What to do |
|---|---|
| TEXTBEE_API_KEY is not set in .env | Add the key (Step 2) |
| TextBee rejected the API key | The key is wrong, missing or was revoked. Create a new one |
| TextBee refused the text: No enabled device found | The phone is not connected or not enabled in the TextBee app or dashboard |
| TextBee limit reached | You used the daily or monthly limit. Wait, or choose fewer events (below) |
| Could not reach TextBee: cURL error 60 SSL certificate problem | PHP has no list of trusted certificates (common on XAMPP for Windows). Download https://curl.se/ca/cacert.pem, then either set `curl.cainfo` and `openssl.cafile` in php.ini, or put the full path in `.env`: `TEXTBEE_CA_BUNDLE=C:/xampp/php/extras/ssl/cacert.pem` (use forward slashes, no quotes) |
| Could not reach TextBee (other) | The website cannot connect to TextBee. Check the internet. On free hosting, outside connections may be blocked |

## Save your messages: `SMS_EVENTS`
Each booking can use about 3 to 4 texts (request, confirmed, reminder, feedback). On the free plan (300 a month) that is roughly 70 to 100 bookings. To make it last, send texts only for some events:

```
SMS_EVENTS=confirmed,feedback
```
Events you can list: `received`, `confirmed`, `cancelled`, `rescheduled`, `reminder`, `feedback`. `all` sends everything. Emails are not affected. The Messages page shows which events send texts.

## Good to know
- **"Accepted" means queued, not delivered.** TextBee accepted the text. Your phone then sends it. The phone must be **on, online, with signal and SMS credit/load** (normal SMS rates of your SIM apply).
- Keep the TextBee app allowed to run in the background (turn off battery optimization for it) and keep the phone charged.
- The text comes from **your SIM's number**. Clients who reply will reply to that number.
- Messages pass through TextBee's servers. They contain the client's first name, service and time.
- A failed text never stops a booking. It is recorded on the Messages page with the reason.
- Reminders need a scheduler (cron). Free hosting such as InfinityFree does not have one, so the day-before reminder will not run by itself.
- Keep the API key secret. If it leaks, delete it on the TextBee dashboard and make a new one.
- Long texts or special characters (curly quotes, emoji) can use more than one SMS part. ClipTrack replaces curly quotes, long dashes and the peso sign with plain ones.

## For developers
- Code: `app/Support/SmsSender.php` (driver `textbee`), `app/Support/Phone.php` (`e164()` turns 0917... into +63917...), `app/Support/Notifier.php` (which events send), `config/clipshop.php`.
- Request: `POST https://api.textbee.dev/api/v1/gateway/send-sms`, header `x-api-key`, JSON `{"recipients":["+639171234567"],"message":"...","deviceId":"..."}`. Success is `{"data":{"success":true,...}}`. Timeouts: 5 s connect, 10 s total.
