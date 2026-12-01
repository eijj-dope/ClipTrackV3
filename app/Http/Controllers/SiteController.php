<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Editable landing page and booking form text. Reading is public (the landing page needs it); changes are admin only.
class SiteController extends Controller
{
    public function show()
    {
        return response()->json(['settings' => (object) SiteSetting::overrides()]);
    }

    public function update(Request $request)
    {
        $in = $request->input('settings');
        if (!is_array($in)) {
            return response()->json(['error' => 'Nothing to save.'], 422);
        }

        $clean = [];
        foreach (SiteSetting::FIELDS as $key => $max) {
            if (!array_key_exists($key, $in)) {
                continue;
            }
            if (!is_string($in[$key]) && !is_null($in[$key])) {
                return response()->json(['error' => 'Invalid value for ' . $key . '.'], 422);
            }
            $val = trim((string) $in[$key]);
            if ($val === '' && in_array($key, SiteSetting::REQUIRED, true)) {
                return response()->json(['error' => 'Please fill in the required fields (shop name, headline and the booking button text).'], 422);
            }
            if (mb_strlen($val) > $max) {
                return response()->json(['error' => 'One of the texts is too long (limit ' . $max . ' characters).'], 422);
            }
            if ($val !== '' && $key === 'gcashNumber' && !preg_match('/^09\d{9}$/', $val)) {
                return response()->json(['error' => 'The GCash number must be 11 digits and start with 09.'], 422);
            }
            if ($val !== '' && $key === 'downpayment' && !preg_match('/^\d{1,6}$/', $val)) {
                return response()->json(['error' => 'The downpayment amount must be a whole number in pesos.'], 422);
            }
            if ($val !== '' && $key === 'gcashName' && !preg_match('/^[\pL\s\'.\-]+$/u', $val)) {
                return response()->json(['error' => 'The GCash account name can only have letters and spaces.'], 422);
            }
            $clean[$key] = $val;
        }

        foreach ($clean as $key => $val) {
            SiteSetting::updateOrCreate(['key' => $key], ['value' => $val]);
        }

        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' edited the website text');
        return response()->json(['settings' => (object) SiteSetting::overrides()]);
    }

    // Puts all wording back to the built-in defaults.
    public function reset()
    {
        // The GCash downpayment is a payment setting, not wording: keep it when the text is reset.
        SiteSetting::query()->whereNotIn('key', ['gcashNumber', 'gcashName', 'downpayment'])->delete();
        $who = Auth::user()->full_name;
        AuditLog::record($who, $who . ' reset the website text to the defaults');
        return response()->json(['settings' => (object) SiteSetting::overrides()]);
    }
}
