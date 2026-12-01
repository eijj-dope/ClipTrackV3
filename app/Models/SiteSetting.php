<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Editable website text. FIELDS lists every setting the admin may change, with its maximum length.
// (The matching default wording lives in public/js/app.js.)
class SiteSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public const FIELDS = [
        // Shop
        'shopName' => 80, 'phone' => 40, 'address' => 160, 'mapQuery' => 200,
        // GCash downpayment (see App\Support\Deposit)
        'gcashNumber' => 11, 'gcashName' => 60, 'downpayment' => 6,
        // Top of the landing page
        'headline' => 120, 'intro' => 500, 'bookLabel' => 40, 'seeServicesLabel' => 40, 'finePrint' => 160,
        // Section headings
        'galleryTitle' => 80, 'gallerySub' => 200,
        'servicesTitle' => 80, 'servicesSub' => 200,
        'teamTitle' => 80, 'teamSub' => 200,
        'feedbackTitle' => 80, 'feedbackSub' => 200,
        'stepsTitle' => 80, 'stepsSub' => 200,
        'step1Title' => 40, 'step1Text' => 160,
        'step2Title' => 40, 'step2Text' => 160,
        'step3Title' => 40, 'step3Text' => 160,
        'visitTitle' => 80,
        'aboutTitle' => 80, 'aboutText' => 900,
        'ctaTitle' => 120, 'ctaText' => 200,
        // Booking form
        'bookTitle' => 80, 'bookIntro' => 300,
        'formDetailsTitle' => 60, 'formServiceTitle' => 60, 'formTimeTitle' => 60,
        'labelName' => 40, 'labelPhone' => 40, 'labelEmail' => 40, 'labelService' => 40,
        'labelBarber' => 40, 'labelDate' => 40, 'labelTimes' => 40,
        'placeholderName' => 60, 'placeholderPhone' => 60, 'placeholderEmail' => 60,
        'bookButton' => 40, 'bookNote' => 300,
        'doneTitle' => 60, 'doneText' => 300,
    ];

    // These can never be saved empty (the site would look broken without them).
    public const REQUIRED = ['shopName', 'headline', 'bookLabel', 'bookButton'];

    public static function overrides(): array
    {
        return static::query()->pluck('value', 'key')->map(fn ($v) => (string) $v)->all();
    }
}
