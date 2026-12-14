@extends('layouts.app')

@section('title', 'Sportainment Rabbani — Play Beyond Limits')
@section('meta_description', 'Sportainment Rabbani — satu tempat untuk berbagai pengalaman olahraga di Bandung. Futsal, basket, badminton, panahan, lempar pisau, tenis meja, dan AQWA Gym.')

@section('content')

{{-- ============ HERO ============ --}}
<section class="hero" id="top">
    <div class="hero-image" style="background-image:url('{{ asset('assets/img/hero-1.png') }}')"></div>
    <div class="hero-shade"></div>

    <div class="hero-content">
        <p class="eyebrow"><i></i> SPORT × ENTERTAINMENT × COMMUNITY</p>
        <h1>PLAY<br><em>MORE.</em><br>LIVE MORE<span>.</span></h1>
        <p class="hero-copy">
            Olahraga, eksplorasi, dan quality time dalam satu destinasi.
            Datang untuk bergerak, tinggal untuk serunya.
        </p>
        <div class="hero-actions">
            <a class="btn btn-orange" href="#booking">BOOK YOUR EXPERIENCE <span aria-hidden="true">↗</span></a>
            <a class="text-link" href="#activities">EXPLORE ACTIVITIES <span aria-hidden="true">↓</span></a>
        </div>
    </div>

    <div class="hero-stamp" aria-hidden="true">
        <strong>01</strong>
        <span>SPORTS<br>MEET FUN</span>
    </div>

    <div class="hero-bottom" aria-hidden="true">
        <span>SCROLL TO EXPLORE</span>
        <span>BANDUNG, INDONESIA ↘</span>
    </div>

    <div class="hero-ticker" aria-hidden="true">
        <span>SPORT + PLAY + REPEAT • SPORT + PLAY + REPEAT • SPORT + PLAY + REPEAT • SPORT + PLAY + REPEAT • SPORT + PLAY + REPEAT • SPORT + PLAY + REPEAT • </span>
    </div>
</section>

{{-- ============ QUICK BOOK ============ --}}
<section class="quick-book" id="booking">
    <div class="quick-label">
        <p class="eyebrow dark"><i></i> LET'S GET MOVING</p>
        <h2>Find your<br><em>game.</em></h2>
    </div>

    <form class="quick-form" id="quickBookForm" action="{{ route('jadwal') }}" method="GET">
        <div class="field">
            <label for="quickActivity">MAU MAIN APA?</label>
            <select id="quickActivity" name="activity">
                @foreach ($jenis_lapangan as $jenis)
                    <option value="{{ $jenis->id_lapang }}">{{ $jenis->jenis_lapang }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="quickDate">PILIH TANGGAL</label>
            <input id="quickDate" name="date" type="date" required>
        </div>
        <button class="btn btn-dark" type="submit">CHECK AVAILABILITY <span aria-hidden="true">↗</span></button>
    </form>
</section>

{{-- ============ ACTIVITIES ============ --}}
<section class="section" id="activities">
    <div class="section-head">
        <div>
            <p class="eyebrow"><i></i> PICK YOUR PLAYGROUND</p>
            <h2>ONE PLACE.<br><em>ENDLESS PLAY.</em></h2>
        </div>
        <p class="section-intro">
            Dari rally badminton sampai mencoba panahan untuk pertama kali.
            Ada pengalaman seru untuk teman, keluarga, komunitas, dan kamu.
        </p>
    </div>

    <div class="activity-grid">
        @foreach ($jenis_lapangan as $jenis)
            @php
                $image = $jenis->img_1 ?: 'assets/img/placeholder/activity.svg';
                $name = $jenis->displayName();
                $tagline = [
                    'Futsal / Basket' => 'TEAM • COMPETITIVE',
                    'Badminton' => 'FAST • FOCUS',
                    'Panahan' => 'FOCUS • PRECISION',
                    'Lempar Pisau' => 'CHALLENGE • SKILL',
                    'Tenis Meja' => 'QUICK • SOCIAL',
                ][$name] ?? 'PLAY • ENJOY';
                $label = [
                    'Futsal / Basket' => 'COURT',
                    'Badminton' => 'COURT',
                    'Panahan' => 'EXPERIENCE',
                    'Lempar Pisau' => 'EXPERIENCE',
                    'Tenis Meja' => 'TABLE',
                ][$name] ?? 'AREA';
            @endphp

            <a class="activity-card {{ $loop->first ? 'card-large' : '' }}"
               href="{{ route('lapangan.detail', $jenis->id_lapang) }}">
                <img src="{{ asset($image) }}" alt="Aktivitas {{ $name }} di Sportainment Rabbani" loading="lazy">
                <div class="card-overlay"></div>
                <div class="card-number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }} / {{ $label }}</div>
                <div class="card-info">
                    <span>{{ $tagline }}</span>
                    <h3>{{ strtoupper($name) }}</h3>
                    <span class="circle-arrow" aria-hidden="true">↗</span>
                </div>
            </a>
        @endforeach
    </div>

    <div class="center-link">
        <a class="text-link" href="#facilities">DISCOVER ALL FACILITIES <span aria-hidden="true">↗</span></a>
    </div>
</section>

{{-- ============ SCHEDULE PREVIEW ============ --}}
<section class="schedule-section" id="schedule">
    <div class="schedule-heading">
        <div>
            <p class="eyebrow"><i></i> PLAN YOUR PLAY</p>
            <h2>THE PLAY<br><em>CALENDAR.</em></h2>
        </div>
        <p>
            Pilih lapangan, cek jadwal harian, lalu booking slot yang masih tersedia.
            Status fasilitas ditampilkan supaya kamu nggak datang sia-sia.
        </p>
    </div>

    <div class="schedule-shell">
        <div class="schedule-top">
            <div>
                <span class="schedule-kicker">VENUE OVERVIEW</span>
                <h3>Find your time.</h3>
            </div>
            <a class="demo-label" href="{{ route('jadwal') }}">OPEN FULL CALENDAR ↗</a>
        </div>

        @include('partials.calendar', ['compact' => true])
    </div>
</section>

{{-- ============ MANIFESTO ============ --}}
<section class="manifesto">
    <div class="manifesto-top">
        <span>MORE PLAY. MORE STORIES. MORE TOGETHER.</span>
        <span>EST. BANDUNG • RABBANI ARENA</span>
    </div>
    <h2>MOVE YOUR BODY.<br><em>FIND YOUR PEOPLE.</em><br>MAKE IT COUNT<span>.</span></h2>
    <div class="manifesto-bottom">
        <p>Tempat untuk komunitas, keluarga, teman, dan siapa pun yang ingin mencoba hal baru.</p>
        <a class="btn btn-outline" href="#about">GET TO KNOW US ↗</a>
    </div>
</section>

{{-- ============ FACILITIES ============ --}}
<section class="section" id="facilities">
    <div class="section-head">
        <div>
            <p class="eyebrow"><i></i> THE ARENA</p>
            <h2>SPACE TO<br><em>DO MORE.</em></h2>
        </div>
        <p class="section-intro">
            Fasilitas olahraga multifungsi yang dirancang untuk aktivitas harian,
            latihan komunitas, hingga penyelenggaraan acara.
        </p>
    </div>

    <div class="facility-feature">
        <div class="facility-photo">
            <img src="{{ asset('assets/img/img-badminton.png') }}" alt="Fasilitas lapangan Sportainment Rabbani" loading="lazy">
            <span class="photo-tag">RABBANI ARENA / BANDUNG</span>
        </div>
        <div class="facility-copy">
            <span class="eyebrow dark">BUILT FOR EVERY GAME</span>
            <h3>YOUR SPACE<br>TO <em>PLAY.</em></h3>
            <p>
                Area olahraga multifungsi untuk futsal, basket, badminton, tenis meja,
                panahan, dan lempar pisau. Tersedia juga ruang untuk seminar, workshop,
                dan kegiatan komunitas.
            </p>
            <div class="facility-stats">
                <div><strong>600</strong><span>KAPASITAS</span></div>
                <div><strong>{{ str_pad($jenis_lapangan->count(), 2, '0', STR_PAD_LEFT) }}+</strong><span>AKTIVITAS</span></div>
                <div><strong>2</strong><span>AREA PARKIR</span></div>
            </div>
            <a class="btn btn-dark" href="#booking">BOOK THE ARENA ↗</a>
        </div>
    </div>

    <div class="facility-list">
        <div>
            <span>01</span>
            <b>Parkir indoor &amp; outdoor</b>
            <small>Akses nyaman untuk mobil dan motor</small>
        </div>
        <div>
            <span>02</span>
            <b>Arena multifungsi</b>
            <small>Olahraga, workshop, dan acara komunitas</small>
        </div>
        <div>
            <span>03</span>
            <b>Banyak area bermain</b>
            <small>Pilih permainan yang sesuai harimu</small>
        </div>
    </div>
</section>

{{-- ============ AQWA ============ --}}
<section class="aqwa-section" id="aqwa">
    <div class="aqwa-photo">
        <img src="https://aqwa.sportainmentrabbani.id/assets/img/facility/facility-06.webp" alt="Area latihan AQWA Gym & Fitness Center" loading="lazy">
        <span class="aqwa-tag">A SPORTAINMENT EXPERIENCE</span>
    </div>
    <div class="aqwa-copy">
        <p class="eyebrow"><i></i> MEET AQWA GYM &amp; FITNESS CENTER</p>
        <h2>YOUR DAILY<br><em>POWER-UP.</em></h2>
        <p>
            Lebih dari sekadar arena bermain, Sportainment Rabbani juga menghadirkan
            AQWA Gym &amp; Fitness Center. Ruang latihan ber-AC dengan alat beban,
            area kardio, akses coach, dan jadwal Ikhwan–Akhwat.
        </p>
        <div class="aqwa-highlights">
            <span>FULL AC</span>
            <span>COACH ACCESS</span>
            <span>FREE PARKING</span>
        </div>
        <div class="aqwa-price">
            <div>
                <small>MEMBERSHIP MULAI DARI</small>
                <strong>Rp110.000<small> / BULAN</small></strong>
            </div>
            <a class="btn btn-orange" href="https://aqwa.sportainmentrabbani.id/" target="_blank" rel="noopener">EXPLORE AQWA ↗</a>
        </div>
        <p class="aqwa-note">
            Jadwal gym mengikuti pembagian sesi Ikhwan dan Akhwat pada situs AQWA.
            Detail paket dan aturan dapat berubah; cek halaman resmi untuk informasi terbaru.
        </p>
    </div>
</section>

{{-- ============ HOW IT WORKS ============ --}}
<section class="how">
    <div class="section-head">
        <div>
            <p class="eyebrow"><i></i> SIMPLE AS THAT</p>
            <h2>BOOK IT.<br><em>PLAY IT.</em></h2>
        </div>
        <p class="section-intro">
            Waktu bermainmu terlalu berharga untuk proses yang rumit.
            Pesan aktivitas favoritmu dalam beberapa langkah.
        </p>
    </div>

    <div class="steps">
        <div>
            <span>01</span>
            <h3>CHOOSE</h3>
            <p>Pilih aktivitas dan area yang ingin kamu gunakan.</p>
        </div>
        <div>
            <span>02</span>
            <h3>SET THE TIME</h3>
            <p>Tentukan tanggal dan slot waktu yang tersedia.</p>
        </div>
        <div>
            <span>03</span>
            <h3>CONFIRM</h3>
            <p>Lengkapi data pemesan dan konfirmasi booking.</p>
        </div>
        <div>
            <span>04</span>
            <h3>LET'S PLAY</h3>
            <p>Datang ke arena dan nikmati pengalamanmu.</p>
        </div>
    </div>
</section>

{{-- ============ ABOUT ============ --}}
<section class="section about" id="about">
    <div class="about-image">
        <img src="{{ asset('assets/img/about-us.JPG') }}" alt="Komunitas berolahraga bersama di Sportainment Rabbani" loading="lazy">
    </div>
    <div class="about-copy">
        <p class="eyebrow"><i></i> MORE THAN A VENUE</p>
        <h2>GOOD GAMES.<br><em>GREAT STORIES.</em></h2>
        <p>
            Sportainment Rabbani Arena adalah arena olahraga multifungsi di Kota Bandung.
            Kami menghadirkan ruang bagi siapa saja untuk aktif, mencoba pengalaman baru,
            dan membangun kebersamaan melalui olahraga.
        </p>
        <a class="text-link" href="#location">FIND YOUR WAY HERE <span aria-hidden="true">↗</span></a>
    </div>
</section>

{{-- ============ LOCATION ============ --}}
<section class="location" id="location">
    <div>
        <p class="eyebrow"><i></i> COME THROUGH</p>
        <h2>SEE YOU<br><em>AT THE ARENA.</em></h2>
        <p>Jl. A.H. Nasution No.285, Pasanggrahan, Ujung Berung, Kota Bandung, Jawa Barat 40614</p>
        <a class="btn btn-orange" target="_blank" rel="noopener"
           href="https://maps.google.com/?q=Sportainment+Rabbani+Bandung">GET DIRECTIONS ↗</a>
    </div>
    <div class="map-frame">
        <iframe title="Peta Sportainment Rabbani"
                src="https://www.google.com/maps?q=Sportainment%20Rabbani%20Bandung&output=embed"
                loading="lazy"></iframe>
    </div>
</section>

@endsection

@push('scripts')
<script src="{{ asset('assets/js/calendar.js') }}"></script>
<script>
(function () {
    var dateInput = document.getElementById('quickDate');
    if (!dateInput) return;

    // Tanggal minimum mengikuti WIB, bukan zona waktu browser.
    var utc = new Date();
    var wib = new Date(utc.getTime() + (7 * 60 + utc.getTimezoneOffset()) * 60000);
    var iso = wib.getFullYear() + '-'
        + String(wib.getMonth() + 1).padStart(2, '0') + '-'
        + String(wib.getDate()).padStart(2, '0');

    dateInput.min = iso;
    dateInput.value = iso;
})();
</script>
@endpush
