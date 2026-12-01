<?php

namespace App\Support;

use App\Mail\BookingMail;
use App\Models\Appointment;
use App\Models\FeedbackRequest;
use App\Models\NotificationLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Sends the texts and emails for booking events and remembers what happened.
 *
 *   Notifier::send($appointment, 'received');   events: received, confirmed, cancelled, rescheduled, reminder, feedback, refunded
 *
 * It never throws an error: if a text or email fails, the booking still works and the failure is
 * written to the notification log (admin: Messages page).
 */
class Notifier
{
    public static function send(Appointment $a, string $event): void
    {
        try {
            $a->loadMissing(['client', 'service', 'staff']);
            $client = $a->client;
            if (!$client) {
                return;
            }
            $msg = self::compose($a, $event);

            if (config('clipshop.notify.sms') && !empty($client->contact)) {
                self::deliverSms($client->contact, $msg['sms'], $event, $a->id);
            }
            if (config('clipshop.notify.email') && !empty($client->email)) {
                self::deliverEmail($client->email, $msg, $event, $a->id);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    // Used by the admin "Send a test" form. Returns ['status' => ..., 'error' => ...]
    public static function test(string $channel, string $to): array
    {
        $shop = config('clipshop.name');
        if ($channel === 'sms') {
            $text = $shop . ': this is a test text from ClipTrack. If you can read this, SMS works.';
            try {
                $r = SmsSender::send($to, $text);
            } catch (\Throwable $e) {
                $r = ['status' => 'failed', 'error' => Str::limit($e->getMessage(), 240)];
            }
            self::log(null, 'sms', $to, 'test', $text, $r['status'], $r['error']);
            return $r;
        }

        $data = [
            'subject' => 'ClipTrack test email',
            'headline' => 'Test email',
            'intro' => 'If you can read this, email sending works.',
            'details' => [],
        ] + self::shopInfo();
        return self::deliverEmail($to, $data, 'test', null);
    }

    public static function mapsUrl(): string
    {
        $url = trim((string) config('clipshop.maps_url'));
        return $url !== '' ? $url : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode((string) config('clipshop.address'));
    }

    private static function shopInfo(): array
    {
        return [
            'shop' => config('clipshop.name'),
            'address' => config('clipshop.address'),
            'phone' => config('clipshop.phone'),
            'maps' => self::mapsUrl(),
        ];
    }

    // Writes the wording for each event. Keep the SMS short (about 160 characters = one text).
    private static function compose(Appointment $a, string $event): array
    {
        $shop = (string) config('clipshop.name');
        $first = explode(' ', trim((string) $a->client->name))[0];
        $when = Carbon::parse($a->appt_date . ' ' . $a->appt_time);
        $date = $when->format('D, M j');
        $time = $when->format('g:i A');
        $service = $a->service->name ?? 'your service';
        $barber = $a->staff->name ?? 'our barber';
        $ref = '#' . $a->id;

        switch ($event) {
            case 'confirmed':
                $subject = 'Your appointment is confirmed';
                $headline = 'You are booked in';
                $intro = 'Good news, ' . $first . '! Your appointment is confirmed. See you soon.';
                $sms = $shop . ': Confirmed! ' . $service . ' with ' . $barber . ' on ' . $date . ' at ' . $time . '. See you! Ref ' . $ref;
                break;
            case 'cancelled':
                $subject = 'Your appointment was cancelled';
                $headline = 'Appointment cancelled';
                $intro = 'Hi ' . $first . ', your appointment was cancelled. You are welcome to book another time anytime.';
                $sms = $shop . ': Your ' . $service . ' appointment on ' . $date . ' at ' . $time . ' was cancelled. Book again anytime. Ref ' . $ref;
                break;
            case 'refunded':
                $subject = 'Your downpayment was refunded';
                $headline = 'Refund sent';
                $intro = 'Hi ' . $first . ', we sent your downpayment back to your GCash. We are sorry about the cancelled appointment.';
                $sms = $shop . ': We refunded your PHP ' . number_format((float) $a->deposit_amount, 0) . ' downpayment to your GCash (ref ' . $a->deposit_refund_ref . '). Sorry for the cancellation. Ref ' . $ref;
                break;
            case 'rescheduled':
                $subject = 'Your appointment time changed';
                $headline = 'New time for your appointment';
                $intro = 'Hi ' . $first . ', your appointment was moved to a new time.';
                $sms = $shop . ': Your appointment moved to ' . $date . ' at ' . $time . ' (' . $service . ' with ' . $barber . '). Ref ' . $ref;
                break;
            case 'reminder':
                $subject = 'Reminder: your appointment is tomorrow';
                $headline = 'See you tomorrow';
                $intro = 'Hi ' . $first . ', a friendly reminder about your appointment tomorrow.';
                $sms = $shop . ': Reminder, ' . $service . ' with ' . $barber . ' tomorrow, ' . $date . ' at ' . $time . '. See you! Ref ' . $ref;
                break;
            case 'feedback':
                $token = FeedbackRequest::where('appointment_id', $a->id)->value('token');
                $link = $token ? url('/feedback/' . $token) : url('/');
                $subject = 'How was your visit?';
                $headline = 'How did we do?';
                $intro = 'Hi ' . $first . ', thanks for visiting us! We would love to hear how it went. It takes less than a minute.';
                $sms = $shop . ': Thanks for visiting, ' . $first . '! How did we do? Tell us here: ' . $link;
                $button = ['label' => 'Leave feedback', 'url' => $link];
                break;
            default: // received
                $subject = 'We got your request';
                $headline = 'Request received';
                $intro = 'Thanks, ' . $first . '! We have your request and the shop will confirm your slot soon.';
                $sms = $shop . ': Hi ' . $first . ', we got your request for ' . $service . ' on ' . $date . ' at ' . $time . '. We will confirm soon. Ref ' . $ref;
        }

        // Cancelled after the client paid: promise the refund. Refunded: confirm it.
        $notice = null;
        $paidTxt = 'PHP ' . number_format((float) $a->deposit_amount, 2);
        if ($event === 'cancelled' && $a->deposit_paid_at !== null && $a->deposit_refunded_at === null) {
            $intro = 'Hi ' . $first . ', we are sorry: your appointment was cancelled by the shop. You already paid the downpayment, and we will refund it in full.';
            $sms = $shop . ': Sorry, your ' . $service . ' appointment on ' . $date . ' at ' . $time . ' was cancelled. We will refund your PHP ' . number_format((float) $a->deposit_amount, 0) . ' downpayment to your GCash. Ref ' . $ref;
            $notice = ['title' => 'Your downpayment will be refunded', 'text' => 'We will send your ' . $paidTxt . ' downpayment back to the GCash account that paid. You will get another email as soon as it is sent. You do not need to do anything.'];
        } elseif ($event === 'refunded') {
            $notice = ['title' => 'Refund sent by GCash', 'text' => $paidTxt . ' was sent back to your GCash. GCash reference of the refund: ' . $a->deposit_refund_ref . '. It should show in your GCash right away.'];
        }

        // Unpaid online booking: tell the client how to pay the GCash downpayment (email shows number + QR).
        $payment = null;
        if (in_array($event, ['received', 'rescheduled'], true) && Deposit::isUnpaid($a) && ($pay = Deposit::instructions())) {
            $amt = 'PHP ' . number_format((float) $a->deposit_amount, 0);
            $payment = [
                'amount' => number_format((float) $a->deposit_amount, 2),
                'number' => $pay['number'],
                'name' => $pay['name'],
                'qr' => Deposit::qrPath(),
            ];
            if ($event === 'received') {
                $intro = 'Thanks, ' . $first . '! We have your request. To hold your slot, please send the ' . $amt . ' downpayment by GCash. We confirm your booking as soon as we receive it.';
                $sms = $shop . ': Hi ' . $first . ', pay the ' . $amt . ' downpayment via GCash ' . $pay['number'] . ' to confirm your ' . $date . ' ' . $time . ' booking. Ref ' . $ref;
            }
        }

        $details = [
            'Service' => $service,
            'Barber' => $barber,
            'Date' => $date,
            'Time' => $time,
            'Reference' => $ref,
        ];
        if ($payment) {
            $details['Downpayment due'] = 'PHP ' . $payment['amount'];
        } elseif ($event === 'refunded') {
            $details['Downpayment refunded'] = $paidTxt;
            $details['Refund reference'] = (string) $a->deposit_refund_ref;
        } elseif ($notice) {
            $details['Downpayment'] = $paidTxt . ' (refund coming)';
        } elseif ($a->deposit_paid_at !== null) {
            $details['Downpayment'] = 'Received';
        }

        return [
            'subject' => $subject . ' | ' . $shop,
            'headline' => $headline,
            'intro' => $intro,
            'sms' => $sms,
            'details' => $details,
            'payment' => $payment,
            'notice' => $notice,
            'button' => $button ?? null,
        ] + self::shopInfo();
    }

    private static function deliverSms(string $to, string $text, string $event, ?int $appointmentId): void
    {
        try {
            $r = SmsSender::send($to, $text);
            self::log($appointmentId, 'sms', $to, $event, $text, $r['status'], $r['error']);
        } catch (\Throwable $e) {
            self::log($appointmentId, 'sms', $to, $event, $text, 'failed', Str::limit($e->getMessage(), 240));
        }
    }

    private static function deliverEmail(string $to, array $data, string $event, ?int $appointmentId): array
    {
        $text = $data['subject'] . ' - ' . $data['intro'];
        try {
            Mail::to($to)->send(new BookingMail($data));
            // MAIL_MAILER=log only writes the email to storage/logs/laravel.log
            $status = in_array(config('mail.default'), ['log', 'array'], true) ? 'logged' : 'sent';
            self::log($appointmentId, 'email', $to, $event, $text, $status, null);
            return ['status' => $status, 'error' => null];
        } catch (\Throwable $e) {
            $error = Str::limit($e->getMessage(), 240);
            self::log($appointmentId, 'email', $to, $event, $text, 'failed', $error);
            return ['status' => 'failed', 'error' => $error];
        }
    }

    private static function log(?int $appointmentId, string $channel, string $to, string $event, string $message, string $status, ?string $error): void
    {
        try {
            NotificationLog::create([
                'appointment_id' => $appointmentId,
                'channel' => $channel,
                'recipient' => Str::limit($to, 120, ''),
                'event' => $event,
                'message' => $message,
                'status' => $status,
                'error' => $error,
            ]);
        } catch (\Throwable $e) {
            report($e); // for example, the table does not exist yet because "php artisan migrate" was not run
        }
    }
}
