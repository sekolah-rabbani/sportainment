<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Atur ulang password Sportainment</title>
<style>
  body, table, td, p, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
  body { margin: 0 !important; padding: 0 !important; width: 100% !important; }
  @media only screen and (max-width: 600px) {
    .sp-wrap { padding: 16px 10px !important; }
    .sp-pad { padding: 22px 18px !important; }
    .sp-h1 { font-size: 20px !important; line-height: 1.3 !important; }
    .sp-btn a { display: block !important; width: 100% !important; box-sizing: border-box !important; text-align: center !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background:#f3f6fb;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#101927;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f3f6fb;">
    <tr>
      <td align="center" class="sp-wrap" style="padding:28px 16px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
               style="max-width:560px;width:100%;background:#ffffff;border-radius:18px;overflow:hidden;box-shadow:0 2px 20px rgba(16,25,39,.08);">

          <tr>
            <td style="background:linear-gradient(135deg,#17263b,#314766);padding:24px 28px;">
              <div style="font-size:19px;font-weight:800;letter-spacing:-.02em;color:#ffffff;line-height:1.2;">
                SPORTAINMENT<span style="color:#d7ff55;">.</span>
              </div>
              <div style="margin-top:4px;font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:rgba(255,255,255,.55);">
                Rabbani &middot; Play Beyond Limits
              </div>
            </td>
          </tr>

          <tr>
            <td class="sp-pad" style="padding:28px;">
              <h1 class="sp-h1" style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.3;color:#17263b;">
                Halo, {{ $name }}
              </h1>

              <p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
                Kami menerima permintaan untuk mengatur ulang password akun Sportainment kamu.
                Klik tombol di bawah untuk membuat password baru.
              </p>

              <table role="presentation" cellpadding="0" cellspacing="0" border="0" class="sp-btn" style="margin:0 0 18px;width:100%;">
                <tr>
                  <td align="center" style="background:linear-gradient(135deg,#ff7658,#f34e43);border-radius:999px;">
                    <a href="{{ $url }}"
                       style="display:inline-block;padding:14px 30px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:999px;">
                      Atur ulang password
                    </a>
                  </td>
                </tr>
              </table>

              <p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#647184;">
                Kalau tombol tidak berfungsi, salin tautan berikut ke browser:
              </p>
              <p style="margin:0 0 20px;font-size:12px;line-height:1.6;word-break:break-all;color:#17263b;">
                {{ $url }}
              </p>

              <p style="margin:0 0 8px;font-size:13px;line-height:1.65;color:#647184;">
                Tautan berlaku 60 menit dan hanya bisa dipakai sekali.
              </p>

              <p style="margin:0;font-size:13px;line-height:1.65;color:#647184;">
                Kalau kamu tidak meminta pengaturan ulang password, abaikan email ini.
                Password kamu tidak akan berubah.
              </p>
            </td>
          </tr>

          <tr>
            <td style="padding:20px 28px 24px;border-top:1px solid #ececef;background:#fafafb;">
              <p style="margin:0 0 6px;font-size:12px;line-height:1.6;color:#647184;">
                Jl. A.H. Nasution No. 285, Pasanggrahan, Ujung Berung, Bandung 40614
              </p>
              <p style="margin:0;font-size:11px;line-height:1.6;color:#9a9a9f;">
                Email ini dikirim otomatis oleh sistem Sportainment Rabbani.
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
