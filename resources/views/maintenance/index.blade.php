<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Segera Hadir — Sportainment Rabbani</title>

<link rel="icon" href="{{ asset('assets/img/logo-sportainment.png') }}">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
  :root {
    --ink: #0a0a0a;
    --navy: #111030;
    --yellow: #fdcf0a;
    --muted: rgba(255,255,255,.62);
    --line: rgba(255,255,255,.14);
  }

  * { box-sizing: border-box; }

  html, body { height: 100%; }

  body {
    margin: 0;
    min-height: 100dvh;
    display: flex;
    flex-direction: column;
    background: var(--navy);
    color: #fff;
    font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    -webkit-font-smoothing: antialiased;
    overflow-x: hidden;
  }

  .bg {
    position: fixed;
    inset: 0;
    z-index: 0;
    pointer-events: none;
    overflow: hidden;
  }

  .bg::before {
    content: '';
    position: absolute;
    inset: -20%;
    background:
      radial-gradient(circle at 18% 12%, rgba(253,207,10,.16), transparent 42%),
      radial-gradient(circle at 82% 88%, rgba(253,207,10,.10), transparent 46%);
  }

  .bg::after {
    content: '';
    position: absolute;
    inset: 0;
    background-image:
      linear-gradient(rgba(255,255,255,.045) 1px, transparent 1px),
      linear-gradient(90deg, rgba(255,255,255,.045) 1px, transparent 1px);
    background-size: 64px 64px;
    mask-image: radial-gradient(circle at 50% 45%, #000 25%, transparent 78%);
    -webkit-mask-image: radial-gradient(circle at 50% 45%, #000 25%, transparent 78%);
  }

  .glow {
    position: absolute;
    width: 520px;
    height: 520px;
    border-radius: 50%;
    filter: blur(90px);
    opacity: .5;
  }

  .glow--a { top: -180px; left: -140px; background: rgba(253,207,10,.30); }
  .glow--b { bottom: -220px; right: -160px; background: rgba(90,120,255,.22); }

  .shell {
    position: relative;
    z-index: 1;
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 40px 20px 24px;
    text-align: center;
  }

  .brand { display: inline-flex; align-items: center; gap: 10px; margin-bottom: 28px; }

  .brand img {
    height: 34px;
    width: auto;
    display: block;
    filter: brightness(0) invert(1);
  }

  .badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 15px;
    border-radius: 999px;
    border: 1px solid var(--line);
    background: rgba(255,255,255,.05);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .16em;
    text-transform: uppercase;
    color: var(--yellow);
    margin-bottom: 22px;
  }

  .badge .dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: var(--yellow);
    animation: pulse 2s infinite;
  }

  @keyframes pulse {
    0%   { box-shadow: 0 0 0 0 rgba(253,207,10,.55); }
    70%  { box-shadow: 0 0 0 12px rgba(253,207,10,0); }
    100% { box-shadow: 0 0 0 0 rgba(253,207,10,0); }
  }

  h1 {
    margin: 0 0 18px;
    font-family: 'Archivo Black', 'DM Sans', sans-serif;
    font-size: clamp(2rem, 6.4vw, 4.2rem);
    line-height: 1.02;
    letter-spacing: -.03em;
    text-transform: uppercase;
    max-width: 15ch;
  }

  h1 em { font-style: normal; color: var(--yellow); }

  .lead {
    margin: 0 auto 34px;
    max-width: 46ch;
    font-size: clamp(.95rem, 2.2vw, 1.08rem);
    line-height: 1.7;
    color: var(--muted);
  }

  .points {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    width: 100%;
    max-width: 720px;
    margin-bottom: 34px;
  }

  .point {
    padding: 18px 16px;
    border: 1px solid var(--line);
    border-radius: 16px;
    background: rgba(255,255,255,.04);
    text-align: left;
    backdrop-filter: blur(6px);
  }

  .point .ico {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 10px;
    background: rgba(253,207,10,.14);
    color: var(--yellow);
    margin-bottom: 10px;
  }

  .point strong { display: block; font-size: .86rem; font-weight: 800; margin-bottom: 4px; }
  .point span { display: block; font-size: .76rem; line-height: 1.55; color: var(--muted); }

  .contact { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }

  .contact a {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 20px;
    border-radius: 999px;
    font-size: .82rem;
    font-weight: 700;
    text-decoration: none;
    transition: transform .18s ease, background .18s ease;
  }

  .contact a:hover { transform: translateY(-2px); }

  .contact .wa { background: var(--yellow); color: var(--ink); }
  .contact .ig { border: 1px solid var(--line); color: #fff; background: rgba(255,255,255,.05); }

  .foot { position: relative; z-index: 1; padding: 18px 20px 22px; text-align: center; }

  .foot .copy { font-size: 11px; color: rgba(255,255,255,.34); margin: 0 0 8px; }

  .foot .admin-link {
    font-size: 11px;
    color: rgba(255,255,255,.42);
    text-decoration: none;
    border-bottom: 1px dotted rgba(255,255,255,.28);
    padding-bottom: 1px;
    transition: color .18s ease, border-color .18s ease;
  }

  .foot .admin-link:hover { color: var(--yellow); border-color: var(--yellow); }

  @media (max-width: 720px) {
    .points { grid-template-columns: 1fr; max-width: 420px; }
    .point { display: flex; align-items: flex-start; gap: 12px; }
    .point .ico { flex: 0 0 auto; margin-bottom: 0; }
    .shell { padding: 32px 18px 20px; }
  }

  @media (prefers-reduced-motion: reduce) {
    .badge .dot { animation: none; }
    .contact a:hover { transform: none; }
  }
</style>
</head>
<body>

<div class="bg" aria-hidden="true">
  <span class="glow glow--a"></span>
  <span class="glow glow--b"></span>
</div>

<main class="shell">
  <div class="brand">
    <img src="{{ asset('assets/img/logo-sportainment.png') }}" alt="Sportainment Rabbani">
  </div>

  <span class="badge"><span class="dot"></span> Segera Hadir</span>

  <h1>Kami sedang <em>menyiapkan</em> sesuatu</h1>

  <p class="lead">
    Sportainment Rabbani sedang menyiapkan layanan yang mumpuni untuk kamu —
    pengalaman olahraga yang lebih rapi, cepat, dan menyenangkan.
    Terima kasih sudah menunggu.
  </p>

  <div class="points">
    <div class="point">
      <span class="ico" aria-hidden="true">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l2-6 4 12 2-6h6"/></svg>
      </span>
      <div>
        <strong>Booking Lebih Cepat</strong>
        <span>Pesan lapangan tanpa ribet, jadwal langsung terlihat.</span>
      </div>
    </div>

    <div class="point">
      <span class="ico" aria-hidden="true">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l2.6 5.6 6.1.8-4.5 4.2 1.2 6-5.4-3-5.4 3 1.2-6L3.3 9.4l6.1-.8z"/></svg>
      </span>
      <div>
        <strong>Fasilitas Terbaik</strong>
        <span>Lapangan dan gym dengan standar yang kami jaga.</span>
      </div>
    </div>

    <div class="point">
      <span class="ico" aria-hidden="true">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
      </span>
      <div>
        <strong>Pengalaman Nyaman</strong>
        <span>Dari pendaftaran sampai check-in, semua dipermudah.</span>
      </div>
    </div>
  </div>

  <div class="contact">
    <a class="wa" href="https://wa.me/6285175375475?text={{ urlencode('Halo Sportainment, saya mau tanya soal layanan.') }}" target="_blank" rel="noopener">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18a8 8 0 0 1-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1 1 12 20zm4.5-5.9c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1a6.5 6.5 0 0 1-3.2-2.8c-.1-.2 0-.4.1-.5l.6-.7c.1-.2.1-.3 0-.5l-.7-1.6c-.1-.3-.3-.3-.5-.3h-.5c-.2 0-.5.1-.7.4-.3.3-.9 1-.9 2.2 0 1.3.9 2.5 1 2.7.1.2 1.7 2.7 4.2 3.7 2 .8 2.5.7 2.9.6.5-.1 1.4-.6 1.6-1.2.2-.6.2-1.1.1-1.2 0-.1-.2-.2-.4-.3z"/></svg>
      WhatsApp
    </a>
    <a class="ig" href="https://www.instagram.com/sportainmentrabbani/" target="_blank" rel="noopener">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
      Instagram
    </a>
  </div>
</main>

<footer class="foot">
  <p class="copy">&copy; {{ date('Y') }} Sportainment Rabbani — Jl. A.H. Nasution No. 285, Bandung</p>
  <a class="admin-link" href="{{ route('maintenance.admin.login') }}">Login Admin</a>
</footer>

</body>
</html>
