<!doctype html>
<html lang="en">
<body style="margin:0;padding:0;background:#FFF8F0;font-family:Arial,Helvetica,sans-serif;color:#3A2A20;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FFF8F0;padding:24px 12px;">
    <tr><td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#FFFDFA;border:1px solid #EBDDCD;border-radius:18px;overflow:hidden;">
        <tr><td style="background:#B8431A;padding:18px 24px;color:#FFFFFF;font-size:18px;font-weight:bold;">{{ $d['shop'] }}</td></tr>
        <tr><td style="padding:24px;">
          <h1 style="margin:0 0 8px;font-size:22px;">{{ $d['headline'] }}</h1>
          <p style="margin:0 0 18px;font-size:15px;line-height:1.5;color:#725F52;">{{ $d['intro'] }}</p>

          @if (!empty($d['details']))
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #EBDDCD;">
            @foreach ($d['details'] as $label => $value)
            <tr>
              <td style="padding:10px 0;border-bottom:1px solid #EBDDCD;font-size:14px;color:#725F52;width:38%;">{{ $label }}</td>
              <td style="padding:10px 0;border-bottom:1px solid #EBDDCD;font-size:14px;font-weight:bold;">{{ $value }}</td>
            </tr>
            @endforeach
          </table>
          @endif

          @if (!empty($d['payment']))
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px;background:#E9F3FB;border:1px solid #BCD8EE;border-radius:14px;">
            <tr><td style="padding:16px 18px;">
              <p style="margin:0 0 6px;font-size:15px;font-weight:bold;color:#0B4F8A;">Pay your downpayment by GCash</p>
              <p style="margin:0 0 4px;font-size:14px;">Amount: <strong>PHP {{ $d['payment']['amount'] }}</strong></p>
              <p style="margin:0 0 4px;font-size:14px;">GCash number: <strong>{{ $d['payment']['number'] }}</strong></p>
              @if (!empty($d['payment']['name']))
              <p style="margin:0 0 4px;font-size:14px;">Account name: <strong>{{ $d['payment']['name'] }}</strong></p>
              @endif
              @if (!empty($d['payment']['qr']))
              <p style="margin:12px 0 4px;text-align:center;"><img src="{{ $message->embed($d['payment']['qr']) }}" alt="GCash QR code" width="200" style="max-width:100%;height:auto;border-radius:8px;border:1px solid #BCD8EE;background:#FFFFFF;"></p>
              <p style="margin:0;font-size:12px;text-align:center;color:#725F52;">Scan with GCash</p>
              @endif
              <p style="margin:12px 0 0;font-size:13px;color:#3A2A20;line-height:1.5;">After you pay, the shop checks the payment and confirms your slot. Keep your GCash reference number. Your booking is not confirmed until the downpayment is received. Put reference <strong>{{ $d['details']['Reference'] ?? '' }}</strong> in the GCash message if you can.</p>
            </td></tr>
          </table>
          @endif

          @if (!empty($d['notice']))
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px;background:#EAF6EE;border:1px solid #BFE0CB;border-radius:14px;">
            <tr><td style="padding:16px 18px;">
              <p style="margin:0 0 6px;font-size:15px;font-weight:bold;color:#1E6B3A;">{{ $d['notice']['title'] }}</p>
              <p style="margin:0;font-size:14px;color:#3A2A20;line-height:1.5;">{{ $d['notice']['text'] }}</p>
            </td></tr>
          </table>
          @endif

          @if (!empty($d['button']))
          <p style="margin:22px 0 0;">
            <a href="{{ $d['button']['url'] }}" style="display:inline-block;background:#B8431A;color:#FFFFFF;text-decoration:none;padding:14px 26px;border-radius:999px;font-weight:bold;font-size:15px;">{{ $d['button']['label'] }}</a>
          </p>
          <p style="margin:14px 0 0;font-size:12px;color:#725F52;word-break:break-all;">Or open this link: {{ $d['button']['url'] }}</p>
          @endif
          <p style="margin:22px 0 0;">
            <a href="{{ $d['maps'] }}" style="display:inline-block;background:#1B6F69;color:#FFFFFF;text-decoration:none;padding:12px 20px;border-radius:999px;font-weight:bold;font-size:14px;">Get directions</a>
          </p>
        </td></tr>
        <tr><td style="padding:16px 24px;background:#F6ECE0;font-size:13px;color:#725F52;line-height:1.5;">
          {{ $d['shop'] }}<br>{{ $d['address'] }}<br>{{ $d['phone'] }}<br>
          @if (!empty($d['payment']))
          The remaining balance is paid at the shop.
          @elseif (empty($d['notice']))
          You pay in cash at the shop.
          @endif
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
