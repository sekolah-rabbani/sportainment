@extends('layouts.app')

@section('title', 'Jadwal Fasilitas — Sportainment Rabbani')
@section('meta_description', 'Cek jadwal dan ketersediaan seluruh fasilitas Sportainment Rabbani dalam satu kalender mingguan.')

@section('content')

<section class="page-hero">
    <p class="eyebrow"><i></i> CHECK BEFORE YOU PLAY</p>
    <h1>SEE THE<br><em>WHOLE PLAY.</em></h1>
    <p>
        Lihat semua aktivitas dalam satu kalender mingguan. Bandingkan hari, jam,
        dan fasilitas sekaligus — atau saring satu lapangan untuk detail ketersediaannya.
    </p>
</section>

<section class="schedule-section">
    <div class="schedule-shell">
        <div class="schedule-top">
            <div>
                <span class="schedule-kicker">ONE CALENDAR. EVERY GAME.</span>
                <h3>Plan your play.</h3>
            </div>
            <a class="demo-label" href="{{ route('home') }}">← BACK TO SPORTAINMENT</a>
        </div>

        @include('partials.calendar')
    </div>
</section>

@endsection

@push('scripts')
<script src="{{ asset('assets/js/calendar.js') }}"></script>
@endpush
