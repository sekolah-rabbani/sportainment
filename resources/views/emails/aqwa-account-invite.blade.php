<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Akun AQWA Kamu Sudah Dibuat</title>
<style>
  body, table, td, p, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
  body { margin: 0 !important; padding: 0 !important; width: 100% !important; }
  @media only screen and (max-width: 600px) {
    .aq-wrap { padding: 16px 10px !important; }
    .aq-pad { padding: 22px 18px !important; }
    .aq-h1 { font-size: 20px !important; line-height: 1.3 !important; }
    .aq-btn a { display: block !important; width: 100% !important; box-sizing: border-box !important; text-align: center !important; }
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
              <h1 class="aq-h1" style="margin:0 0 12px;font-size:23px;line-height:1.25;font-weight:800;letter-spacing:-.02em;color:#111030;">
                Akun kamu sudah dibuat
              </h1>

              <p style="margin:0 0 16px;font-size:15px;line-height:1.65;color:#3a3a44;">
                Halo <strong>{{ $name }}</strong>,
              </p>

              <p style="margin:0 0 16px;font-size:15px;line-height:1.65;color:#3a3a44;">
                @if ($createdBy)
                  Admin <strong>{{ $createdBy }}</strong> sudah membuatkan akun AQWA untuk kamu.
                @else
                  Admin AQWA sudah membuatkan akun untuk kamu.
                @endif
                Untuk mulai memakai akun ini, tentukan password sendiri lewat tombol di bawah.
              </p>

              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                     style="margin:0 0 20px;background:#f7f7fa;border-radius:12px;">
                <tr>
                  <td style="padding:14px 16px;">
                    <div style="font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#8a8a92;margin-bottom:4px;">
                      Email akun kamu
                    </div>
                    <div style="font-size:15px;font-weight:700;color:#111030;word-break:break-all;">
                      {{ $email }}
                    </div>
                  </td>
                </tr>
              </table>

              <table role="presentation" cellpadding="0" cellspacing="0" border="0" class="aq-btn" style="margin:0 0 20px;">
                <tr>
                  <td style="border-radius:12px;background:#fdcf0a;">
                    <a href="{{ $url }}"
                       style="display:inline-block;padding:14px 26px;font-size:15px;font-weight:800;color:#111030;text-decoration:none;border-radius:12px;">
                      Atur Password Sekarang
                    </a>
                  </td>
                </tr>
              </table>

              <p style="margin:0 0 12px;font-size:13px;line-height:1.65;color:#6a6a74;">
                Tautan ini berlaku <strong>60 menit</strong>. Kalau sudah kedaluwarsa, buka halaman
                <em>Lupa Password</em> di situs AQWA untuk meminta tautan baru.
              </p>

              <p style="margin:0 0 20px;font-size:13px;line-height:1.65;color:#6a6a74;">
                Kalau tombol di atas tidak bisa diklik, salin tautan berikut ke browser:
              </p>

              <p style="margin:0 0 20px;padding:12px 14px;background:#f7f7fa;border-radius:10px;font-size:12px;line-height:1.6;color:#3a3a44;word-break:break-all;">
                {{ $url }}
              </p>

              <p style="margin:0;font-size:13px;line-height:1.65;color:#6a6a74;">
                Kalau kamu tidak merasa meminta akun ini, abaikan saja email ini —
                tanpa mengatur password, akun tidak bisa dipakai.
              </p>
            </td>
          </tr>

          <tr>
            <td style="padding:18px 28px;background:#f7f7fa;border-top:1px solid #ececf0;">
              <p style="margin:0;font-size:11.5px;line-height:1.6;color:#8a8a92;">
                AQWA Gym &amp; Fitness Center &middot; Sportainment Rabbani<br>
                Jl. AH. Nasution No. 285, Ujung Berung, Bandung
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
