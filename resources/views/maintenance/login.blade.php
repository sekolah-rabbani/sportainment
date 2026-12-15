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
  /* Tema mengikuti app.css: sporty glassmorphism */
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
  }

  *, *::before, *::after { box-sizing: border-box; }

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
  h1, p { margin: 0; }

  :focus-visible { outline: 3px solid var(--violet); outline-offset: 2px; border-radius: 4px; }

  .shell {
    flex: 1 1 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
  }

  .card {
    width: 100%;
    max-width: 420px;
    padding: clamp(26px, 4vw, 36px);
    border-radius: 24px;
    border: 1px solid rgba(255, 255, 255, .7);
    background: rgba(255, 255, 255, .58);
    backdrop-filter: blur(22px);
    -webkit-backdrop-filter: blur(22px);
    box-shadow: var(--glass-shadow);
  }

  .brand { display: flex; justify-content: center; margin-bottom: 22px; }
  .brand img { height: 30px; width: auto; }

  .eyebrow {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 12px;
  }

  .eyebrow i {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: var(--orange);
    box-shadow: 0 0 0 4px rgba(255, 104, 77, .16);
    display: inline-block;
  }

  h1 {
    text-align: center;
    font-family: var(--font-display);
    text-transform: uppercase;
    letter-spacing: -.06em;
    line-height: .92;
    font-size: clamp(26px, 5vw, 34px);
    color: var(--ink-soft);
    margin-bottom: 10px;
  }

  h1 em { font-style: normal; color: var(--violet); }

  .sub {
    text-align: center;
    font-size: .82rem;
    line-height: 1.65;
    color: var(--muted);
    margin-bottom: 24px;
  }

  .alert {
    padding: 12px 15px;
    border-radius: 12px;
    font-size: .8rem;
    line-height: 1.55;
    margin-bottom: 16px;
    background: rgba(255, 104, 77, .1);
    border: 1px solid rgba(255, 104, 77, .3);
    color: #b83a26;
  }

  .field { margin-bottom: 14px; }

  .field label {
    display: block;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.6px;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 7px;
  }

  .field input {
    width: 100%;
    height: 46px;
    padding: 0 15px;
    border-radius: 13px;
    border: 1px solid rgba(39, 58, 87, .18);
    background: rgba(255, 255, 255, .72);
    color: var(--ink);
    font-size: .9rem;
    font-family: inherit;
    transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
  }

  .field input::placeholder { color: rgba(100, 113, 132, .6); }

  .field input:focus {
    outline: none;
    border-color: var(--violet);
    background: #fff;
    box-shadow: 0 0 0 4px rgba(91, 104, 232, .12);
  }

  .remember {
    display: flex;
    align-items: center;
    gap: 9px;
    font-size: .8rem;
    color: var(--muted);
    margin: 6px 0 20px;
    cursor: pointer;
  }

  .remember input { accent-color: var(--violet); width: 15px; height: 15px; }

  .btn {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 22px;
    width: 100%;
    padding: 16px 21px;
    border: 1px solid rgba(255, 255, 255, .28);
    border-radius: 13px;
    box-shadow: 0 10px 22px rgba(15, 28, 48, .16), inset 0 1px 0 rgba(255, 255, 255, .2);
    font-family: inherit;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .8px;
    text-transform: uppercase;
    cursor: pointer;
    transition: transform .2s ease, box-shadow .2s ease, filter .2s ease;
  }

  .btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 30px rgba(15, 28, 48, .2), inset 0 1px 0 rgba(255, 255, 255, .25);
    filter: brightness(1.04);
  }

  .btn span { font-size: 16px; line-height: 1; }

  .btn-dark { background: linear-gradient(135deg, #17263b, #314766); color: #fff; }
  .btn-dark span { color: var(--lime); }

  .back {
    display: block;
    text-align: center;
    margin-top: 20px;
    font-size: .78rem;
    color: var(--muted);
    transition: color .18s ease;
  }

  .back:hover { color: var(--violet); }

  .foot {
    padding: 0 20px 24px;
    text-align: center;
    font-size: 11px;
    color: var(--muted);
  }

  @media (max-width: 420px) {
    .card { padding: 24px 20px; border-radius: 18px; }
  }

  @media (prefers-reduced-motion: reduce) {
    .btn:hover { transform: none; }
  }
</style>
</head>
<body>

<main class="shell">
  <div class="card">
    <div class="brand">
      <img src="{{ asset('assets/img/logo-sportainment.png') }}" alt="Sportainment Rabbani">
    </div>

    <p class="eyebrow"><i></i> Area Terbatas</p>
    <h1>Admin <em>Access</em></h1>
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

      <button type="submit" class="btn btn-dark">
        Masuk ke Dashboard <span aria-hidden="true">&nearr;</span>
      </button>
    </form>

    <a class="back" href="{{ route('maintenance.index') }}">&larr; Kembali ke halaman utama</a>

    <p style="margin:14px 0 0;text-align:center;font-size:.76rem;color:var(--muted)">
      Lupa password?
      <a href="{{ route('password.request') }}" style="color:var(--violet);font-weight:700">Atur ulang lewat email</a>
    </p>
  </div>
</main>

<footer class="foot">
  &copy; {{ date('Y') }} Sportainment Rabbani
</footer>

</body>
</html>
