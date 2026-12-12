<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Surat Pernyataan Keanggotaan — {{ $user->name }}</title>
<style>
  /*
   * Ukuran diambil langsung dari dokumen acuan (A4 595.4 x 841.8 pt):
   *  - margin halaman 72pt (2.54 cm) semua sisi
   *  - font Cambria 12pt, line-height 16.2pt
   *  - judul 14pt bold, rata tengah
   *  - daftar huruf: teks mulai x=108pt (indent 36pt)
   *  - sub-daftar centang: teks mulai x=126pt (indent 54pt)
   *  - jarak antar paragraf 8.2pt (spacing after 160 twips)
   */

  @page {
    margin: 0;
    size: A4 portrait;
  }

  @font-face {
    font-family: "CambriaDoc";
    src: url("{{ $fontRegular }}") format("truetype");
    font-weight: normal;
    font-style: normal;
  }

  @font-face {
    font-family: "CambriaDoc";
    src: url("{{ $fontBold }}") format("truetype");
    font-weight: bold;
    font-style: normal;
  }

  @font-face {
    font-family: "CambriaDoc";
    src: url("{{ $fontItalic }}") format("truetype");
    font-weight: normal;
    font-style: italic;
  }

  * { box-sizing: border-box; }

  html, body {
    margin: 0;
    padding: 0;
  }

  body {
    font-family: "CambriaDoc", "Cambria", "DejaVu Serif", serif;
    font-size: 12pt;
    line-height: 12.5pt;
    color: #000;
  }

  /* Latar penuh halaman (dipasang per halaman surat pernyataan) */
  .page-bg {
    position: absolute;
    top: 0;
    left: 0;
    width: 595.4pt;
    height: 841.8pt;
    z-index: 0;
  }

  /* Pembungkus satu halaman surat pernyataan */
  .stmt-page {
    position: relative;
  }

  /* Latar khusus halaman lampiran (hanya di halaman terakhir) */
  .attach-page {
    position: relative;
  }

  .attach-bg {
    position: absolute;
    top: 0;
    left: 0;
    width: 595.4pt;
    height: 841.8pt;
    z-index: 0;
  }

  .content {
    padding: 0 72pt;
    position: relative;
    z-index: 2;
  }

  /* Jarak atas konten (di bawah kop surat) */
  .top-gap { height: 108pt; }

  /* Halaman 3 mulai lebih tinggi karena tidak ada judul bagian */
  .top-gap-sm { height: 108pt; }

  /* Lampiran: kop-nya lebih tinggi (ada pita INVOICE), jadi konten digeser */
  .top-gap-lampiran { height: 168pt; }

  /* ---------- Judul ---------- */
  .doc-title {
    text-align: center;
    font-size: 14pt;
    font-weight: bold;
    line-height: 18pt;
    margin: 0;
  }

  .doc-subtitle {
    text-align: center;
    font-size: 14pt;
    font-weight: bold;
    line-height: 18pt;
    margin: 0;
  }

  /* ---------- Paragraf ---------- */
  p {
    margin: 0 0 8.2pt 0;
    text-align: justify;
    font-size: 12pt;
    line-height: 12.5pt;
  }

  p.tight { margin-bottom: 0; }

  /* ---------- Identitas ---------- */
  table.identity {
    width: 100%;
    border-collapse: collapse;
    margin: 0 0 8.2pt 0;
  }

  table.identity td {
    padding: 0;
    vertical-align: top;
    font-size: 12pt;
    line-height: 12.5pt;
  }

  table.identity td.label { width: 216pt; padding-left: 36pt; }
  table.identity td.colon { width: 6pt; }

  /* ---------- Daftar huruf (a. b. c.) ---------- */
  table.list {
    width: 100%;
    border-collapse: collapse;
    margin: 0 0 8.2pt 0;
  }

  table.list td {
    padding: 0;
    vertical-align: top;
    font-size: 12pt;
    line-height: 12.5pt;
  }

  table.list td.num {
    width: 36pt;
    padding-left: 18pt;
  }

  /* ---------- Sub-daftar centang (✓) ---------- */
  table.check {
    width: 100%;
    border-collapse: collapse;
    margin: 0 0 8.2pt 0;
  }

  table.check td {
    padding: 0;
    vertical-align: top;
    font-size: 12pt;
    line-height: 12.5pt;
  }

  table.check td.mark {
    width: 18pt;
    padding-left: 36pt;
    font-family: "DejaVu Sans", sans-serif;
    font-size: 11pt;
  }

  /* ---------- Judul bagian ---------- */
  .section-title {
    font-size: 12pt;
    font-weight: bold;
    line-height: 12.5pt;
    margin: 0 0 8.2pt 0;
    text-align: justify;
  }

  .sub-head {
    font-weight: bold;
    font-size: 12pt;
    line-height: 12.5pt;
    margin: 0;
  }

  /* ---------- Tanda tangan ---------- */
  .sign-image {
    height: 90pt;
    margin: 0;
  }

  .sign-image img { height: 90pt; }

  .sign-name {
    font-size: 12pt;
    font-weight: bold;
    line-height: 12.5pt;
    margin: 0;
  }

  .sign-caption {
    font-size: 12pt;
    line-height: 12.5pt;
    margin: 0;
  }

  /* ---------- Lampiran ---------- */
  table.detail {
    width: 100%;
    border-collapse: collapse;
    margin: 0 0 12pt 0;
  }

  table.detail th,
  table.detail td {
    border: 1px solid #999;
    padding: 4pt 8pt;
    font-size: 11pt;
    line-height: 15pt;
    text-align: left;
    vertical-align: top;
  }

  table.detail th {
    width: 34%;
    font-weight: bold;
    background: #f2f2f2;
  }

  .attach-title {
    text-align: center;
    font-size: 14pt;
    font-weight: bold;
    line-height: 18pt;
    margin: 0 0 4pt 0;
  }

  .attach-sub {
    text-align: center;
    font-size: 11pt;
    line-height: 15pt;
    margin: 0 0 10pt 0;
  }

  .pb {
    page-break-before: always;
    height: 0;
    margin: 0;
    padding: 0;
    font-size: 0;
    line-height: 0;
  }
</style>
</head>
<body>

{{-- ==================== HALAMAN 1 ==================== --}}
<div class="stmt-page">
  @if ($letterhead)
    <img class="page-bg" src="{{ $letterhead }}" alt="">
  @endif
  <div class="content">
    <div class="top-gap"></div>

  <p class="doc-title">SURAT PERNYATAAN</p>
  <p class="doc-subtitle" style="margin-bottom:8.2pt">KEANGGOTAAN, TATA TERTIB, DAN KESADARAN RISIKO</p>

  <p>Saya yang bertanda tangan di bawah ini:</p>

  <table class="identity">
    <tr>
      <td class="label">Nama Lengkap</td>
      <td class="colon">:</td>
      <td class="value">{{ $user->name }}</td>
    </tr>
    <tr>
      <td class="label">Nomor Telepon / WhatsApp</td>
      <td class="colon">:</td>
      <td class="value">{{ $user->phone ?? '—' }}</td>
    </tr>
    <tr>
      <td class="label">Kontak Darurat (Nama &amp; Hubungan)</td>
      <td class="colon">:</td>
      <td class="value">{{ $emergencyLabel }}</td>
    </tr>
    <tr>
      <td class="label">Nomor Telepon Darurat</td>
      <td class="colon">:</td>
      <td class="value">{{ $user->emergency_phone ?? '—' }}</td>
    </tr>
    <tr>
      <td class="label">ID Member</td>
      <td class="colon">:</td>
      <td class="value">{{ $memberCode }}</td>
    </tr>
  </table>

  <p>
    Dengan ini menyatakan bahwa saya mendaftarkan diri sebagai anggota/pengunjung di
    Aqwa Gym dan menyetujui seluruh ketentuan berikut:
  </p>

  <p class="section-title">1. Kondisi Kesehatan &amp; Kesadaran Risiko</p>

  <table class="list">
    <tr>
      <td class="num">a.</td>
      <td class="body">
        Saya menyatakan berada dalam kondisi fisik dan mental yang sehat serta layak
        untuk melakukan aktivitas olahraga fisik.
      </td>
    </tr>
    <tr>
      <td class="num">b.</td>
      <td class="body">
        Saya menyadari bahwa aktivitas latihan beban, kardio, dan penggunaan peralatan
        kebugaran memiliki risiko cedera fisik yang tidak dapat dihindari sepenuhnya.
      </td>
    </tr>
    <tr>
      <td class="num">c.</td>
      <td class="body">
        Apabila saya memiliki riwayat penyakit tertentu (seperti gangguan jantung,
        tekanan darah tinggi, asma, atau cedera tulang/otot), saya telah berkonsultasi
        dengan dokter sebelum berlatih dan telah menginformasikannya kepada pihak
        pengelola.
      </td>
    </tr>
  </table>

  <p class="section-title">2. Pembebasan Tanggung Jawab (Liability Waiver)</p>

  <table class="list">
    <tr>
      <td class="num">a.</td>
      <td class="body">
        Saya bertanggung jawab penuh atas keselamatan diri saya sendiri selama berada
        di lingkungan Aqwa Gym.
      </td>
    </tr>
    <tr>
      <td class="num">b.</td>
      <td class="body">
        Saya membebaskan pihak pengelola, pemilik, dan seluruh staf Aqwa Gym dari
        segala bentuk tuntutan hukum maupun ganti rugi atas cedera fisik, masalah
        kesehatan, atau kecelakaan yang terjadi akibat kelalaian pribadi, ketidaksesuaian
        teknik latihan, maupun kondisi medis bawaan saya.
      </td>
    </tr>
  </table>
  </div>
</div>

{{-- ==================== HALAMAN 2 ==================== --}}
<div class="pb"></div>
<div class="stmt-page">
  @if ($letterhead)
    <img class="page-bg" src="{{ $letterhead }}" alt="">
  @endif
  <div class="content">
    <div class="top-gap"></div>

  <p class="section-title">3. Tata Tertib Keselamatan &amp; Penggunaan Fasilitas</p>

  <p>
    Saya bersedia mematuhi seluruh peraturan operasional yang berlaku, antara lain:
  </p>

  <table class="list">
    <tr>
      <td class="num">a.</td>
      <td class="body"><span class="sub-head">Pakaian &amp; Perlengkapan Pribadi :</span></td>
    </tr>
  </table>

  <table class="check">
    <tr>
      <td class="mark">&#10003;</td>
      <td class="body">
        <strong>Pakaian &amp; Alas Kaki :</strong> Wajib mengenakan pakaian olahraga yang
        layak dan sepatu olahraga tertutup yang bersih. Dilarang berlatih tanpa alas
        kaki, memakai sandal, atau memakai sepatu berhak/keras yang dapat merusak lantai.
      </td>
    </tr>
    <tr>
      <td class="mark">&#10003;</td>
      <td class="body">
        <strong>Handuk &amp; Botol Minum:</strong> Wajib membawa handuk kecil pribadi
        untuk menjaga kebersihan dan disarankan membawa botol minum tertutup
        (<em>tumbler</em>) agar tidak mudah tumpah di area latihan.
      </td>
    </tr>
    <tr>
      <td class="mark">&#10003;</td>
      <td class="body">
        <strong>Parfum :</strong> Gunakan wewangian secukupnya
      </td>
    </tr>
  </table>

  <table class="list">
    <tr>
      <td class="num">b.</td>
      <td class="body"><span class="sub-head">Penggunaan &amp; Keamanan Alat:</span></td>
    </tr>
  </table>

  <table class="check">
    <tr>
      <td class="mark">&#10003;</td>
      <td class="body">
        <strong>Cara Penggunaan:</strong> Gunakan seluruh alat sesuai fungsinya.
        Apabila ragu atau belum memahami cara kerja suatu alat, silakan meminta
        bantuan staf atau pelatih yang bertugas.
      </td>
    </tr>
    <tr>
      <td class="mark">&#10003;</td>
      <td class="body">
        <strong>Kontrol Beban:</strong> Dilarang membanting beban
        (<em>dropping weights</em>) secara berlebihan yang dapat merusak alat, lantai,
        maupun membahayakan pengunjung lain.
      </td>
    </tr>
    <tr>
      <td class="mark">&#10003;</td>
      <td class="body">
        <strong>Pengunci Beban (Collar):</strong> Wajib memasang pengunci beban
        (<em>barbell collar</em>) saat berlatih menggunakan <em>barbell</em> untuk
        keamanan bersama.
      </td>
    </tr>
  </table>

  <table class="list">
    <tr>
      <td class="num">c.</td>
      <td class="body"><span class="sub-head">Kebersihan &amp; Kerapian (Gym Etiquette):</span></td>
    </tr>
  </table>

  <table class="check">
    <tr>
      <td class="mark">&#10003;</td>
      <td class="body">
        <strong>Bersihkan Setelah Pakai:</strong> Wajib mengelap keringat pada bantalan
        kursi/alat menggunakan handuk atau cairan pembersih yang disediakan setelah
        selesai digunakan.
      </td>
    </tr>
    <tr>
      <td class="mark">&#10003;</td>
      <td class="body">
        <strong>Kembalikan Beban (Re-rack):</strong> Wajib mengembalikan seluruh beban
        (<em>weight plate, dumbbell, barbell, kettlebell,</em> dan aksesori lainnya) ke
        rak semula sesuai urutan beratnya setelah selesai digunakan.
      </td>
    </tr>
    <tr>
      <td class="mark">&#10003;</td>
      <td class="body">
        <strong>Sampah &amp; Makanan:</strong> Dilarang membawa makanan ke area latihan.
        Buang sampah dan tisu bekas pakai pada tempat sampah yang tersedia.
      </td>
    </tr>
  </table>

  <table class="list">
    <tr>
      <td class="num">d.</td>
      <td class="body">
        <strong>Barang Bawaan :</strong> Menjaga barang berharga pribadi secara mandiri.
        Pihak gym tidak bertanggung jawab atas kehilangan atau kerusakan barang pribadi
        di area latihan maupun loker.
      </td>
    </tr>
  </table>
  </div>
</div>

{{-- ==================== HALAMAN 3 ==================== --}}
<div class="pb"></div>
<div class="stmt-page">
  @if ($letterhead)
    <img class="page-bg" src="{{ $letterhead }}" alt="">
  @endif
  <div class="content">
    <div class="top-gap-sm"></div>


  <table class="list">
    <tr>
      <td class="num">e.</td>
      <td class="body">
        <span class="sub-head">Etika Bersama &amp; Jam Ramai (Peak Hours) :</span>
      </td>
    </tr>
  </table>

  <table class="check">
    <tr>
      <td class="mark">&#10003;</td>
      <td class="body">
        <strong>Berbagi Alat (Sharing Equipment):</strong> Pada jam ramai, hindari
        memonopoli alat terlalu lama (misalnya duduk bermain ponsel di atas alat saat
        jeda istirahat). Berikan kesempatan bergantian (<em>work-in</em>) kepada member
        lain yang ingin menggunakan alat yang sama.
      </td>
    </tr>
    <tr>
      <td class="mark">&#10003;</td>
      <td class="body">
        <strong>Rekam Video &amp; Tripod:</strong> Diperbolehkan merekam latihan untuk
        evaluasi pribadi atau konten selama tidak menghalangi jalur jalan, tidak
        mengganggu kenyamanan pengunjung lain, dan tidak merekam orang lain tanpa izin.
      </td>
    </tr>
    <tr>
      <td class="mark">&#10003;</td>
      <td class="body">
        <strong>Ketertiban &amp; Larangan Keras:</strong> Menjaga volume suara,
        menghormati sesama pengunjung dan staf, serta dilarang keras merokok/vape,
        membawa minuman keras, atau menggunakan obat-obatan terlarang di seluruh area gym.
      </td>
    </tr>
  </table>

  <table class="list">
    <tr>
      <td class="num">f.</td>
      <td class="body"><span class="sub-head">Ketentuan Keanggotaan (Membership) :</span></td>
    </tr>
  </table>

  <table class="check">
    <tr>
      <td class="mark">&#10003;</td>
      <td class="body">
        <strong>Check-in &amp; Akses:</strong> Wajib melakukan check-in sebelum mulai
        berlatih. Kartu atau akun <em>membership</em> bersifat pribadi dan tidak dapat
        dipindahtangankan kepada orang lain.
      </td>
    </tr>
  </table>

  <p class="section-title">4. Sanksi Pelanggaran</p>

  <table class="list">
    <tr>
      <td class="num">&#8226;</td>
      <td class="body">
        Saya memahami bahwa pelanggaran terhadap tata tertib keselamatan atau perusakan
        fasilitas secara disengaja dapat dikenakan teguran, kewajiban ganti rugi, hingga
        pencabutan hak keanggotaan tanpa pengembalian biaya (<em>non-refundable</em>).
      </td>
    </tr>
  </table>

  <p>
    Demikian surat pernyataan ini saya buat dan tandatangani dalam keadaan sadar, tanpa
    paksaan dari pihak mana pun, untuk dipergunakan sebagaimana mestinya.
  </p>

  <p class="tight" style="margin-top:10pt;font-weight:bold">
    Bandung, {{ ($user->created_at ?? $issuedDate)->locale('id')->translatedFormat('j F Y') }}
  </p>
  <p class="tight">Menyetujui,</p>

  <div style="margin-top:2pt">
    @if ($signature)
      <div class="sign-image" style="height:58pt"><img src="{{ $signature }}" alt="Tanda tangan" style="height:58pt"></div>
    @else
      <div class="sign-image" style="height:58pt"></div>
    @endif

    <p class="sign-name" style="margin-top:0">{{ $user->name }}</p>
    <p class="sign-caption">(Tanda Tangan &amp; Nama Jelas)</p>
  </div>
  </div>
</div>

{{-- ==================== LAMPIRAN ==================== --}}
<div class="pb"></div>
<div class="attach-page">
  @if ($letterheadLampiran)
    <img class="attach-bg" src="{{ $letterheadLampiran }}" alt="">
  @endif
  <div class="content">
  <div class="top-gap-lampiran"></div>

  <p class="attach-title">LAMPIRAN SURAT PERNYATAAN</p>
  <p class="attach-sub">
    Nomor Dokumen: {{ $documentNumber }}/AQW/{{ $issuedDate->format('m') }}/{{ $issuedDate->format('Y') }}
  </p>

  <table class="detail">
    <tr>
      <th>Nama Lengkap</th>
      <td>{{ $user->name }}</td>
    </tr>
    <tr>
      <th>ID Member</th>
      <td>{{ $memberCode }}</td>
    </tr>
    <tr>
      <th>Jenis Transaksi</th>
      <td>{{ $document->type_label }}</td>
    </tr>
    <tr>
      <th>Paket</th>
      <td>{{ $planName ?? '—' }}</td>
    </tr>
    <tr>
      <th>Masa Berlaku</th>
      <td>{{ $periodLabel }}</td>
    </tr>
    <tr>
      <th>Nominal Dibayar</th>
      <td>{{ $amountLabel }}</td>
    </tr>
    <tr>
      <th>Tanggal Pembayaran</th>
      <td>{{ $issuedDateLabel }}</td>
    </tr>
  </table>

  <p style="font-size:11pt;line-height:15pt;text-align:justify">
    Lampiran ini merupakan bagian tidak terpisahkan dari Surat Pernyataan Keanggotaan,
    Tata Tertib, dan Kesadaran Risiko yang telah ditandatangani oleh pemilik akun.
    Lampiran diterbitkan untuk setiap transaksi yang telah diverifikasi oleh admin
    AQWA Gym dan berlaku sesuai masa berlaku yang tercantum di atas.
  </p>

  <p class="tight" style="margin-top:20pt;font-weight:bold">Bandung, {{ $issuedDateLabel }}</p>
  <p class="tight">Menyetujui,</p>

  <div style="margin-top:8pt">
    @if ($signature)
      <div class="sign-image" style="height:58pt"><img src="{{ $signature }}" alt="Tanda tangan" style="height:58pt"></div>
    @else
      <div class="sign-image" style="height:58pt"></div>
    @endif

    <p class="sign-name" style="margin-top:4pt">{{ $user->name }}</p>
    <p class="sign-caption">(Tanda Tangan &amp; Nama Jelas)</p>
  </div>
  </div>
</div>

</body>
</html>
