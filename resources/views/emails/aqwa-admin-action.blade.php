@php
  $toneColor = match ($tone) {
      'success' => '#1c6b3a',
      'danger' => '#8a1c1c',
      'warning' => '#8a5a00',
      default => '#5b68e8',
  };
  $toneBg = match ($tone) {
      'success' => '#e6f6ec',
      'danger' => '#fdecec',
      'warning' => '#fff4e0',
      default => '#eef0fd',
  };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
<style>
  body, table, td, p, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
  body { margin: 0 !important; padding: 0 !important; width: 100% !important; }
  @media only screen and (max-width: 600px) {
    .aq-wrap { padding: 16px 10px !important; }
    .aq-pad { padding: 22px 18px !important; }
    .aq-h1 { font-size: 20px !important; line-height: 1.3 !important; }
    .aq-btn a { display: block !important; width: 100% !important; box-sizing: border-box !important; text-align: center !important; }
    .aq-row-label, .aq-row-value { display: block !important; width: 100% !important; text-align: left !important; padding: 0 !important; }
    .aq-row-value { padding-bottom: 10px !important; }
    .aq-row-label { padding-top: 10px !important; font-size: 12px !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background:#f4f4f6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0a0a0a;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f4f4f6;">
    <tr>
      <td align="center" class="aq-wrap" style="padding:28px 16px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
               style="max-width:560px;width:100%;background:#ffffff;border-radius:18px;overflow:hidden;box-shadow:0 2px 20px rgba(10,10,10,.06);">

          <tr>
            <td style="background:#111030;padding:24px 28px;">
              <div style="font-size:20px;font-weight:800;letter-spacing:-.02em;color:#ffffff;line-height:1.2;">
                AQWA <span style="color:#fdcf0a;">GYM</span>
              </div>
              <div style="margin-top:4px;font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:rgba(255,255,255,.55);">
                Sportainment Rabbani
              </div>
            </td>
          </tr>

          <tr>
            <td class="aq-pad" style="padding:28px;">
              <div style="display:inline-block;padding:5px 11px;border-radius:99px;background:{{ $toneBg }};color:{{ $toneColor }};font-size:11px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;margin-bottom:14px;">
                {{ $kind === 'payment-verified' ? 'Pembayaran terverifikasi'
                   : ($kind === 'payment-cancelled' ? 'Pembayaran dibatalkan'
                   : ($kind === 'order-rejected' ? 'Pesanan ditolak'
                   : ($kind === 'membership-renewed' ? 'Perpanjangan'
                   : ($kind === 'membership-activated' ? 'Membership aktif'
                   : ($kind === 'membership-status' ? 'Perubahan status'
                   : ($kind === 'relation-approved' ? 'Relasi NIK disetujui'
                   : ($kind === 'relation-rejected' ? 'Relasi NIK ditolak'
                   : 'Informasi'))))))) }}
              </div>

              <h1 class="aq-h1" style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.3;color:#0a0a0a;">
                {{ $title }}
              </h1>

              <p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
                Halo <strong>{{ $user->name }}</strong>, {{ $intro }}
              </p>

              @if (count($rows))
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                       style="margin:0 0 20px;background:#f5f5f7;border-radius:14px;">
                  <tr>
                    <td style="padding:16px 20px;">
                      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:13px;color:#3a3a38;">
                        @foreach ($rows as $i => $row)
                          <tr>
                            <td class="aq-row-label" style="padding:{{ $i === 0 ? '0' : '10px' }} 0 5px;color:#6e6e73;font-size:13px;line-height:1.5;vertical-align:top;">
                              {{ $row['label'] }}
                            </td>
                            <td class="aq-row-value" style="padding:{{ $i === 0 ? '0' : '10px' }} 0 5px;text-align:right;font-size:13px;line-height:1.5;font-weight:600;color:#0a0a0a;vertical-align:top;">
                              {{ $row['value'] }}
                            </td>
                          </tr>
                        @endforeach
                      </table>
                    </td>
                  </tr>
                </table>
              @endif

              @if ($note)
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                       style="margin:0 0 20px;background:{{ $toneBg }};border-radius:12px;">
                  <tr>
                    <td style="padding:14px 18px;">
                      <div style="font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:{{ $toneColor }};margin-bottom:4px;">
                        Catatan dari admin
                      </div>
                      <div style="font-size:13.5px;line-height:1.6;color:#3a3a38;">
                        {{ $note }}
                      </div>
                    </td>
                  </tr>
                </table>
              @endif

              @if ($actionUrl && $actionLabel)
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="aq-btn" style="margin:0 0 20px;">
                  <tr>
                    <td align="center">
                      <a href="{{ $actionUrl }}"
                         style="display:inline-block;padding:14px 26px;border-radius:12px;background:#111030;color:#ffffff;font-size:13px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;text-decoration:none;">
                        {{ $actionLabel }}
                      </a>
                    </td>
                  </tr>
                </table>
              @endif

              <p style="margin:0;font-size:13px;line-height:1.7;color:#5a5a58;">
                Ada pertanyaan? Hubungi admin AQWA di
                <a href="https://wa.me/{{ $whatsapp }}" style="color:#5b68e8;font-weight:700;text-decoration:none;">WhatsApp {{ $whatsapp }}</a>.
              </p>
            </td>
          </tr>

          <tr>
            <td style="padding:18px 28px;background:#fafafa;border-top:1px solid #ececef;">
              <p style="margin:0;font-size:11px;line-height:1.6;color:#8a8a88;">
                Email ini dikirim otomatis karena ada tindakan admin pada akun AQWA kamu.
                Tidak perlu dibalas.
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
