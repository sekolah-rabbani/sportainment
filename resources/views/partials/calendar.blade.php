{{--
    Weekly time-grid calendar.
    Dipakai di homepage (compact) dan halaman /jadwal (full).

    Data disediakan oleh JS (assets/js/calendar.js) lewat endpoint:
      GET /api/jadwal?start=YYYY-MM-DD&end=YYYY-MM-DD
--}}

<div class="schedule-controls">
    <div class="field">
        <label for="facilitySelect">TAMPILKAN AKTIVITAS</label>
        <select id="facilitySelect">
            @foreach ($list_lapangan as $lapang)
                <option value="{{ $lapang->id }}">{{ $lapang->nama }}</option>
            @endforeach
        </select>
    </div>

    <div class="date-nav">
        <button type="button" id="prevWeek" aria-label="Minggu sebelumnya">←</button>
        <strong id="weekLabel">Minggu ini</strong>
        <button type="button" id="nextWeek" aria-label="Minggu berikutnya">→</button>
        <button type="button" id="todayBtn" class="today-btn">HARI INI</button>
    </div>
</div>

<div class="schedule-legend">
    <span><i class="legend-dot available"></i> Tersedia</span>
    <span><i class="legend-dot pending"></i> Menunggu konfirmasi</span>
    <span><i class="legend-dot booked"></i> Sudah dipesan</span>
    <span><i class="legend-dot past"></i> Sudah lewat</span>
    <span><i class="legend-dot maintenance"></i> Maintenance</span>
    <span><i class="legend-dot internal"></i> Acara internal</span>
    <span><i class="legend-dot sekolah"></i> Kerja sama sekolah</span>
    <span><i class="legend-dot closed"></i> Tutup</span>
</div>

<div class="calendar-summary" id="calendarSummary" aria-live="polite"></div>

<div class="calendar-wrap">
    <div class="calendar-grid" id="calendarGrid" aria-live="polite"></div>
</div>

<div class="facility-alert" id="facilityAlert" hidden></div>

<div class="calendar-foot">
    <span>Jadwal mengikuti data operasional arena. Slot yang sudah dipesan tidak dapat dipilih.</span>
    <a href="{{ route('home') }}#booking">Butuh bantuan? Hubungi tim ↗</a>
</div>
