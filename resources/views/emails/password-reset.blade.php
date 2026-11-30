<!doctype html>
<html lang="en">
<body style="margin:0;padding:0;background:#FFF8F0;font-family:Arial,Helvetica,sans-serif;color:#3A2A20;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FFF8F0;padding:24px 12px;">
    <tr><td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#FFFDFA;border:1px solid #EBDDCD;border-radius:18px;overflow:hidden;">
        <tr><td style="background:#B8431A;padding:18px 24px;color:#FFFFFF;font-size:18px;font-weight:bold;">{{ $shop }}</td></tr>
        <tr><td style="padding:24px;">
          <h1 style="margin:0 0 8px;font-size:22px;">Reset your password</h1>
          <p style="margin:0 0 18px;font-size:15px;line-height:1.5;color:#725F52;">Hi {{ $name }}, we got a request to reset the password of your ClipTrack account. Click the button to choose a new one. The link works once and expires in {{ $minutes }} minutes.</p>
          <p style="margin:22px 0 0;">
            <a href="{{ $url }}" style="display:inline-block;background:#B8431A;color:#FFFFFF;text-decoration:none;padding:14px 26px;border-radius:999px;font-weight:bold;font-size:15px;">Choose a new password</a>
          </p>
          <p style="margin:14px 0 0;font-size:12px;color:#725F52;word-break:break-all;">Or open this link: {{ $url }}</p>
          <p style="margin:22px 0 0;font-size:13px;color:#725F52;line-height:1.5;">If you did not ask for this, you can ignore this email. Your password stays the same.</p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
