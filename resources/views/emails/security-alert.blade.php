<!doctype html>
<html lang="en">
<body style="margin:0;padding:0;background:#FFF8F0;font-family:Arial,Helvetica,sans-serif;color:#3A2A20;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FFF8F0;padding:24px 12px;">
    <tr><td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#FFFDFA;border:1px solid #EBDDCD;border-radius:18px;overflow:hidden;">
        <tr><td style="background:#B8431A;padding:18px 24px;color:#FFFFFF;font-size:18px;font-weight:bold;">{{ $shop }}</td></tr>
        <tr><td style="padding:24px;">
          <h1 style="margin:0 0 8px;font-size:22px;">Account security alert</h1>
          <p style="margin:0 0 14px;font-size:15px;line-height:1.5;color:#725F52;">Hi {{ $name }}, {{ $what }}</p>
          <p style="margin:0 0 14px;font-size:14px;color:#3A2A20;">When: <strong>{{ $when }}</strong></p>
          <p style="margin:0;font-size:13px;color:#725F52;line-height:1.5;">If this was you, nothing else to do. If it was not you, use "Forgot password?" on the login page right away and tell the shop owner.</p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
