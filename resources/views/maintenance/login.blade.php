<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Login Admin — Sportainment Rabbani</title>

<link rel="icon" href="{{ asset('assets/img/logo-sportainment.png') }}">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
  :root {
    --ink: #0a0a0a;
    --navy: #111030;
    --yellow: #fdcf0a;
    --muted: rgba(255,255,255,.60);
    --line: rgba(255,255,255,.14);
    --danger: #ff6b6b;
  }

  * { box-sizing: border-box; }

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

  .bg { position: fixed; inset: 0; z-index: 0; pointer-events: none; overflow: hidden; }

  .bg::before {
    content: '';
    position: absolute;
    inset: -20%;
    background:
      radial-gradient(circle at 20% 10%, rgba(253,207,10,.14), transparent 42%),
      radial-gradient(circle at 80% 90%, rgba(90,120,255,.20), transparent 46%);
  }

  .bg::after {
    content: '';
    position: absolute;
    inset: 0;
    background-image:
      linear-gradient(rgba(255,255,255,.04) 1px, transparent 1px),
      linear-gradient(90deg, rgba(255,255,255,.04) 1px, transparent 1px);
    background-size: 64px 64px;
    mask-image: radial-gradient(circle at 50% 40%, #000 20%, transparent 75%);
    -webkit-mask-image: radial-gradient(circle at 50% 40%, #000 20%, transparent 75%);
  }

  .shell {
    position: relative;
    z-index: 1;
    flex: 1 1 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
  }

  .card {
    width: 100%;
    max-width: 400px;
    padding: 32px 28px;
    border: 1px solid var(--line);
    border-radius: 20px;
    background: rgba(255,255,255,.045);
    backdrop-filter: blur(10px);
    box-shadow: 0 24px 60px rgba(0,0,0,.35);
  }

  .brand { display: flex; justify-content: center; margin-bottom: 22px; }

  .brand img {
    height: 30px;
    width: auto;
    filter: brightness(0) invert(1);
  }

  .tag {
    display: block;
    text-align: center;
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: .18em;
    text-transform: uppercase;
    color: var(--yellow);
    margin-bottom: 10px;
  }

  h1 {
    margin: 0 0 8px;
    text-align: center;
    font-family: 'Archivo Black', 'DM Sans', sans-serif;
    font-size: 1.5rem;
    line-height: 1.15;
    letter-spacing: -.02em;
    text-transform: uppercase;
  }

  .sub {
    margin: 0 0 24px;
    text-align: center;
    font-size: .82rem;
    line-height: 1.6;
    color: var(--muted);
  }

  .alert {
    padding: 11px 14px;
    border-radius: 10px;
    font-size: .8rem;
    line-height: 1.55;
    margin-bottom: 16px;
    background: rgba(255,107,107,.12);
    border: 1px solid rgba(255,107,107,.32);
    color: #ffb3b3;
  }

  .field { margin-bottom: 14px; }

  .field label {
    display: block;
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 6px;
  }

  .field input {
    width: 100%;
    height: 44px;
    padding: 0 14px;
    border-radius: 11px;
    border: 1px solid var(--line);
    background: rgba(255,255,255,.06);
    color: #fff;
    font-size: .9rem;
    font-family: inherit;
    transition: border-color .18s ease, background .18s ease;
  }

  .field input::placeholder { color: rgba(255,255,255,.32); }

  .field input:focus {
    outline: none;
    border-color: var(--yellow);
    background: rgba(255,255,255,.09);
  }

  .remember {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: .8rem;
    color: var(--muted);
    margin: 4px 0 20px;
    cursor: pointer;
  }

  .remember input { accent-color: var(--yellow); width: 15px; height: 15px; }

  button {
    width: 100%;
    height: 46px;
    border: 0;
    border-radius: 999px;
    background: var(--yellow);
    color: var(--ink);
    font-family: inherit;
    font-size: .88rem;
    font-weight: 800;
    letter-spacing: .04em;
    cursor: pointer;
    transition: transform .18s ease, filter .18s ease;
  }

  button:hover { transform: translateY(-1px); filter: brightness(1.05); }
  button:active { transform: translateY(0); }

  .back {
    display: block;
    text-align: center;
    margin-top: 20px;
    font-size: .78rem;
    color: rgba(255,255,255,.42);
    text-decoration: none;
    transition: color .18s ease;
  }

  .back:hover { color: var(--yellow); }

  .foot {
    position: relative;
    z-index: 1;
    padding: 0 20px 22px;
    text-align: center;
    font-size: 11px;
    color: rgba(255,255,255,.28);
  }

  @media (max-width: 420px) {
    .card { padding: 26px 20px; border-radius: 16px; }
  }
</style>
</head>
<body>

<div class="bg" aria-hidden="true"></div>

<main class="shell">
  <div class="card">
    <div class="brand">
      <img src="{{ asset('assets/img/logo-sportainment.png') }}" alt="Sportainment Rabbani">
    </div>

    <span class="tag">Area Terbatas</span>
    <h1>Login Admin</h1>
    <p class="sub">Halaman ini hanya untuk administrator Sportainment Rabbani.</p>

    @if ($errors->any())
      <div class="alert" role="alert">{{ $errors->first() }}</div>
    @endif

    @if (session('error'))
      <div class="alert" role="alert">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('maintenance.admin.login.post') }}">
      @csrf

      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}"
               placeholder="admin@email.com" autocomplete="email" required autofocus>
      </div>

      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               placeholder="••••••••" autocomplete="current-password" required>
      </div>

      <label class="remember">
        <input type="checkbox" name="remember" value="1">
        Ingat saya
      </label>

      <button type="submit">MASUK KE DASHBOARD</button>
    </form>

    <a class="back" href="{{ route('maintenance.index') }}">&larr; Kembali ke halaman utama</a>
  </div>
</main>

<footer class="foot">
  &copy; {{ date('Y') }} Sportainment Rabbani
</footer>

</body>
</html>
