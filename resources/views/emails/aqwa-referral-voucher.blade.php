<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Voucher Referral AQWA</title>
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
                AQWA<span style="color:#fdcf0a;">.</span>
              </div>
              <div style="margin-top:4px;font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:rgba(255,255,255,.55);">
                Gym &amp; Fitness Center
              </div>
            </td>
          </tr>

          <tr>
            <td class="aq-pad" style="padding:28px;">
              <h1 class="aq-h1" style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.3;">
                Kamu dapat voucher, {{ $name }}!
              </h1>

              <p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
                @if ($refereeName)
                  Terima kasih sudah mengajak <strong>{{ $refereeName }}</strong> bergabung di AQWA Gym.
                @else
                  Terima kasih sudah mengajak teman bergabung di AQWA Gym.
                @endif
                Sebagai apresiasi, ini voucher khusus untukmu.
              </p>

              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                     style="margin:0 0 18px;background:#111030;border-radius:14px;">
                <tr>
                  <td style="padding:18px 20px;color:#ffffff;">
                    <p style="margin:0 0 4px;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.6);">
                      Kode voucher
                    </p>
                    <p style="margin:0 0 12px;font-size:20px;font-weight:700;letter-spacing:.06em;line-height:1.3;color:#fdcf0a;word-break:break-all;">
                      {{ $voucher->code }}
                    </p>
                    <p style="margin:0;font-size:12px;line-height:1.6;color:rgba(255,255,255,.75);">
                      Potongan {{ $voucher->label }}
                      @if ($voucher->max_discount)
                        &middot; maksimal Rp{{ number_format($voucher->max_discount, 0, ',', '.') }}
                      @endif
                    </p>
                  </td>
                </tr>
              </table>

              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                     style="margin:0 0 20px;background:#f5f5f7;border-radius:14px;">
                <tr>
                  <td style="padding:16px 20px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:13px;color:#3a3a38;">
                      <tr>
                        <td class="aq-row-label" style="padding:5px 0;color:#6e6e73;">Potongan</td>
                        <td class="aq-row-value" style="padding:5px 0;text-align:right;font-weight:600;">{{ $voucher->label }}</td>
                      </tr>
                      @if ($voucher->max_discount)
                        <tr>
                          <td class="aq-row-label" style="padding:5px 0;color:#6e6e73;">Maksimal potongan</td>
                          <td class="aq-row-value" style="padding:5px 0;text-align:right;font-weight:600;">Rp{{ number_format($voucher->max_discount, 0, ',', '.') }}</td>
                        </tr>
                      @endif
                      <tr>
                        <td class="aq-row-label" style="padding:5px 0;color:#6e6e73;">Berlaku sampai</td>
                        <td class="aq-row-value" style="padding:5px 0;text-align:right;font-weight:700;">{{ $voucher->ends_at?->translatedFormat('d F Y') ?? 'tanpa batas' }}</td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>

              <table role="presentation" cellpadding="0" cellspacing="0" border="0" class="aq-btn" style="margin:0 0 18px;width:100%;">
                <tr>
                  <td align="center" style="background:#fdcf0a;border-radius:999px;">
                    <a href="{{ rtrim((string) config('aqwa.public_url'), '/') }}/member/voucher"
                       style="display:inline-block;padding:14px 30px;font-size:14px;font-weight:700;color:#111030;text-decoration:none;border-radius:999px;">
                      Lihat voucher saya
                    </a>
                  </td>
                </tr>
              </table>

              <p style="margin:0 0 8px;font-size:13px;line-height:1.65;color:#6e6e73;">
                Voucher ini hanya bisa dipakai olehmu, saat membership masih aktif,
                dan tidak bisa digabung dengan kode voucher lain.
              </p>

              <p style="margin:0;font-size:13px;line-height:1.65;color:#6e6e73;">
                Masukkan kode di atas pada kolom kode voucher saat checkout perpanjangan.
              </p>
            </td>
          </tr>

          <tr>
            <td style="padding:20px 28px 24px;border-top:1px solid #ececef;background:#fafafb;">
              <p style="margin:0 0 6px;font-size:12px;line-height:1.6;color:#6e6e73;">
                Jl. AH. Nasution No. 285, Pasanggrahan, Ujung Berung, Bandung 40614
              </p>
              <p style="margin:0;font-size:11px;line-height:1.6;color:#9a9a9f;">
                Email ini dikirim otomatis oleh sistem AQWA Gym &amp; Fitness Center.
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
