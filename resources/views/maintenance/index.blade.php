<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Under Maintenance — Sportainment Rabbani</title>

<link rel="icon" href="{{ asset('assets/img/logo-sportainment.png') }}">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
  /* Tema mengikuti app.css: sporty glassmorphism, ink + violet + lime + orange */
  :root {
    --ink: #101927;
    --ink-soft: #17263b;
    --orange: #ff684d;
    --lime: #d7ff55;
    --violet: #5b68e8;
    --mint: #5de0bd;
    --muted: #647184;

    --glass-shadow: 0 18px 55px rgba(24, 43, 72, .13), inset 0 1px 0 rgba(255, 255, 255, .7);
    --shadow-sm: 0 6px 18px rgba(24, 43, 72, .08), inset 0 1px 0 rgba(255, 255, 255, .8);

    --font-display: 'Archivo Black', 'Arial Black', sans-serif;
    --font-body: 'DM Sans', system-ui, -apple-system, sans-serif;

    --pad-x: 7%;
  }

  *, *::before, *::after { box-sizing: border-box; }

  html { -webkit-text-size-adjust: 100%; }

  body {
    margin: 0;
    min-height: 100dvh;
    display: flex;
    flex-direction: column;
    color: var(--ink);
    font-family: var(--font-body);
    font-size: 15px;
    line-height: 1.6;
    -webkit-font-smoothing: antialiased;
    background:
      radial-gradient(ellipse at 8% 7%, rgba(91, 104, 232, .14), transparent 32rem),
      radial-gradient(ellipse at 92% 38%, rgba(93, 224, 189, .14), transparent 30rem),
      linear-gradient(135deg, #f3f6fb 0%, #e9eff7 48%, #f6f8fb 100%);
    background-attachment: fixed;
  }

  img { max-width: 100%; display: block; }
  a { color: inherit; text-decoration: none; }
  h1, h2, h3, p { margin: 0; }

  :focus-visible { outline: 3px solid var(--violet); outline-offset: 2px; border-radius: 4px; }

  /* ---------- HEADER (sama seperti situs utama) ---------- */
  .topbar {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 20px var(--pad-x);
  }

  .topbar img { height: 30px; width: auto; }

  .topbar .status {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 8px 15px;
    border-radius: 999px;
    border: 1px solid rgba(39, 58, 87, .16);
    background: rgba(255, 255, 255, .62);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    box-shadow: var(--shadow-sm);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.6px;
    text-transform: uppercase;
    color: var(--ink-soft);
  }

  .topbar .status i {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: var(--orange);
    box-shadow: 0 0 0 4px rgba(255, 104, 77, .16);
    animation: blink 2.2s ease-in-out infinite;
  }

  @keyframes blink {
    0%, 100% { opacity: 1; }
    50% { opacity: .35; }
  }

  /* ---------- ISI ---------- */
  .shell {
    position: relative;
    z-index: 1;
    flex: 1 1 auto;
    display: flex;
    align-items: center;
    padding: 24px var(--pad-x) 48px;
  }

  .grid {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, .85fr);
    gap: clamp(28px, 5vw, 64px);
    align-items: center;
    width: 100%;
    max-width: 1180px;
    margin: 0 auto;
  }

  .eyebrow {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 18px;
  }

  .eyebrow i {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: var(--mint);
    box-shadow: 0 0 0 4px rgba(93, 224, 189, .15);
    display: inline-block;
    flex: 0 0 auto;
  }

  h1 {
    font-family: var(--font-display);
    text-transform: uppercase;
    letter-spacing: -.085em;
    line-height: .86;
    font-size: clamp(44px, 7.4vw, 104px);
    color: var(--ink-soft);
  }

  h1 em { font-style: normal; color: var(--violet); }
  h1 span { color: var(--orange); }

  .lead {
    margin: 22px 0 0;
    max-width: 46ch;
    font-size: clamp(.95rem, 1.6vw, 1.05rem);
    line-height: 1.75;
    color: var(--muted);
  }

  .lead strong { color: var(--ink-soft); font-weight: 700; }

  .actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 30px;
  }

  .btn {
    display: inline-flex;
    align-items: center;
    justify-content: space-between;
    gap: 22px;
    padding: 16px 21px;
    border: 1px solid rgba(255, 255, 255, .28);
    border-radius: 13px;
    box-shadow: 0 10px 22px rgba(15, 28, 48, .16), inset 0 1px 0 rgba(255, 255, 255, .2);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .8px;
    text-transform: uppercase;
    transition: transform .2s ease, box-shadow .2s ease, filter .2s ease;
  }

  .btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 30px rgba(15, 28, 48, .2), inset 0 1px 0 rgba(255, 255, 255, .25);
    filter: brightness(1.04);
  }

  .btn span { font-size: 16px; line-height: 1; }

  .btn-orange { background: linear-gradient(135deg, #ff7658, #f34e43); color: #fff; }
  .btn-dark { background: linear-gradient(135deg, #17263b, #314766); color: #fff; }
  .btn-dark span { color: var(--lime); }

  /* ---------- KARTU KACA ---------- */
  .panel {
    padding: clamp(22px, 3vw, 32px);
    border-radius: 24px;
    border: 1px solid rgba(255, 255, 255, .7);
    background: rgba(255, 255, 255, .58);
    backdrop-filter: blur(22px);
    -webkit-backdrop-filter: blur(22px);
    box-shadow: var(--glass-shadow);
  }

  .panel .label {
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 16px;
  }

  .item {
    display: flex;
    gap: 14px;
    padding: 15px 0;
    border-top: 1px solid rgba(39, 58, 87, .1);
  }

  .item:first-of-type { border-top: 0; padding-top: 0; }

  .item .ico {
    flex: 0 0 auto;
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    border-radius: 12px;
    background: rgba(91, 104, 232, .12);
    color: var(--violet);
  }

  .item:nth-of-type(2) .ico { background: rgba(255, 104, 77, .12); color: var(--orange); }
  .item:nth-of-type(3) .ico { background: rgba(93, 224, 189, .16); color: #1f9c7d; }

  .item strong {
    display: block;
    font-size: .88rem;
    font-weight: 800;
    color: var(--ink-soft);
    margin-bottom: 3px;
  }

  .item p {
    font-size: .8rem;
    line-height: 1.6;
    color: var(--muted);
  }

  .panel .note {
    margin-top: 18px;
    padding-top: 16px;
    border-top: 1px solid rgba(39, 58, 87, .1);
    font-size: .78rem;
    line-height: 1.65;
    color: var(--muted);
  }

  .panel .note a {
    color: var(--violet);
    font-weight: 700;
    border-bottom: 1px solid rgba(91, 104, 232, .35);
  }

  /* ---------- KAKI ---------- */
  .foot {
    position: relative;
    z-index: 1;
    padding: 0 var(--pad-x) 26px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    font-size: 11px;
    color: var(--muted);
  }

  .foot .admin-link {
    color: rgba(100, 113, 132, .78);
    border-bottom: 1px dotted rgba(100, 113, 132, .45);
    padding-bottom: 1px;
    transition: color .18s ease, border-color .18s ease;
  }

  .foot .admin-link:hover { color: var(--violet); border-color: var(--violet); }

  @media (max-width: 900px) {
    .grid { grid-template-columns: 1fr; gap: 32px; }
    .shell { padding-top: 8px; }
    h1 { font-size: clamp(40px, 11vw, 64px); }
  }

  @media (max-width: 560px) {
    .topbar { padding: 16px 20px; }
    .topbar img { height: 26px; }
    .topbar .status { padding: 7px 12px; font-size: 9px; letter-spacing: 1.2px; }
    .shell { padding: 16px 20px 36px; }
    .foot { padding: 0 20px 22px; flex-direction: column; align-items: flex-start; }
    .actions .btn { width: 100%; }
  }

  @media (prefers-reduced-motion: reduce) {
    .topbar .status i { animation: none; }
    .btn:hover { transform: none; }
  }
</style>
</head>
<body>

<header class="topbar">
  <img src="{{ asset('assets/img/logo-sportainment.png') }}" alt="Sportainment Rabbani">
  <span class="status"><i></i> Under Maintenance</span>
</header>

<main class="shell">
  <div class="grid">

    <div>
      <p class="eyebrow"><i></i> Sport &times; Entertainment &times; Community</p>

      <h1>Login is<br><em>taking a break</em><span>.</span></h1>

      <p class="lead">
        Pendaftaran dan booking online sedang <strong>kami rapikan sebentar</strong> —
        biar pengalaman main kamu nanti lebih mulus, lebih cepat, dan lebih seru.
        <br><br>
        Halaman lain tetap bisa kamu jelajahi seperti biasa. Booking akan aktif lagi
        begitu semuanya siap. Sampai ketemu di lapangan.
      </p>

      <div class="actions">
        <a class="btn btn-orange" href="{{ route('home') }}">
          Lihat Halaman Utama <span aria-hidden="true">&nearr;</span>
        </a>
        <a class="btn btn-dark" href="https://wa.me/6285175375475?text={{ urlencode('Halo Sportainment, saya mau tanya soal booking.') }}" target="_blank" rel="noopener">
          Chat Kami <span aria-hidden="true">&nearr;</span>
        </a>
      </div>
    </div>

    <aside class="panel">
      <p class="label">Yang sedang kami siapkan</p>

      <div class="item">
        <span class="ico" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l2-6 4 12 2-6h6"/></svg>
        </span>
        <div>
          <strong>Booking Online</strong>
          <p>Pesan lapangan langsung dari web, jadwal real-time.</p>
        </div>
      </div>

      <div class="item">
        <span class="ico" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l2.6 5.6 6.1.8-4.5 4.2 1.2 6-5.4-3-5.4 3 1.2-6L3.3 9.4l6.1-.8z"/></svg>
        </span>
        <div>
          <strong>Akun Member</strong>
          <p>Riwayat pesanan dan profil dalam satu tempat.</p>
        </div>
      </div>

      <div class="item">
        <span class="ico" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
        </span>
        <div>
          <strong>Pengalaman Nyaman</strong>
          <p>Dari daftar sampai check-in, semua dipermudah.</p>
        </div>
      </div>

      <p class="note">
        Mau booking sekarang? Hubungi kami di
        <a href="https://wa.me/6285175375475" target="_blank" rel="noopener">WhatsApp 0851-7537-5475</a>.
      </p>
    </aside>

  </div>
</main>

<footer class="foot">
  <span>&copy; {{ date('Y') }} Sportainment Rabbani — Jl. A.H. Nasution No. 285, Bandung</span>
  <a class="admin-link" href="{{ route('maintenance.admin.login') }}">Login Admin</a>
</footer>

</body>
</html>
