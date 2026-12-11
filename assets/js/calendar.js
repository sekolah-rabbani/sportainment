/**
 * Sportainment Rabbani — Weekly time-grid calendar
 *
 * Sumber data: GET /api/jadwal?start=YYYY-MM-DD&end=YYYY-MM-DD
 * Struktur respons:
 *   { start, end, days: [{ date, label, day, month, is_today, slots: [...] }] }
 *
 * Slot: { lapangan_id, lapangan, jenis_id, sesi_id, sesi, jam_mulai, jam_selesai, status, booking_id }
 * status: available | booked | maintenance | closed
 */
(function () {
    'use strict';

    var grid = document.getElementById('calendarGrid');
    if (!grid) return;

    var filter = document.getElementById('facilitySelect');
    var weekLabel = document.getElementById('weekLabel');
    var summary = document.getElementById('calendarSummary');
    var alertBox = document.getElementById('facilityAlert');
    var prevBtn = document.getElementById('prevWeek');
    var nextBtn = document.getElementById('nextWeek');
    var todayBtn = document.getElementById('todayBtn');

    var ENDPOINT = grid.dataset.endpoint || '/api/jadwal';
    var OPEN_HOUR = 6;
    var CLOSE_HOUR = 23;

    var weekOffset = 0;
    var cache = {};

    /* ---------- helpers ---------- */
    function pad(n) { return String(n).padStart(2, '0'); }

    function isoDate(d) {
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
    }

    function mondayOfWeek(offset) {
        var d = new Date();
        d.setHours(0, 0, 0, 0);
        d.setDate(d.getDate() - ((d.getDay() + 6) % 7) + offset * 7);
        return d;
    }

    function formatRange(start, end) {
        var opts = { day: 'numeric', month: 'short' };
        var a = start.toLocaleDateString('id-ID', opts);
        var b = end.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
        return a + ' — ' + b;
    }

    function hourOf(timeStr) {
        return parseInt(String(timeStr).split(':')[0], 10);
    }

    /* ---------- render ---------- */
    function render(data) {
        var start = new Date(data.start + 'T00:00:00');
        var end = new Date(data.end + 'T00:00:00');
        weekLabel.textContent = formatRange(start, end);

        var chosen = filter ? filter.value : '';
        var days = data.days.map(function (day) {
            var slots = day.slots.filter(function (s) {
                return !chosen || String(s.lapangan_id) === String(chosen);
            });
            return { meta: day, slots: slots };
        });

        var allSlots = days.reduce(function (acc, d) { return acc.concat(d.slots); }, []);
        var available = allSlots.filter(function (s) { return s.status === 'available'; }).length;
        var booked = allSlots.filter(function (s) { return s.status === 'booked' || s.status === 'pending'; }).length;
        var past = allSlots.filter(function (s) { return s.status === 'past'; }).length;
        var maintenance = allSlots.filter(function (s) {
            return ['maintenance', 'internal', 'sekolah', 'event', 'hold', 'closed'].indexOf(s.status) >= 0;
        }).length;

        summary.innerHTML =
            '<strong>' + allSlots.length + '</strong><span>slot</span>' +
            '<i></i><strong>' + available + '</strong><span>tersedia</span>' +
            '<i></i><strong>' + booked + '</strong><span>dipesan</span>' +
            (past ? '<i></i><strong>' + past + '</strong><span>sudah lewat</span>' : '') +
            (maintenance ? '<i></i><strong>' + maintenance + '</strong><span>maintenance</span>' : '') +
            '<small>' + (filter && filter.selectedIndex >= 0 ? escapeHtml(filter.options[filter.selectedIndex].text) : 'SEMUA FASILITAS') + '</small>';

        if (alertBox) {
            var hasMaintenance = maintenance > 0;
            alertBox.hidden = !hasMaintenance;
            if (hasMaintenance) {
                alertBox.innerHTML = '<b>⚠ Info fasilitas</b><span>Ada slot yang diblokir untuk maintenance, acara internal, atau kerja sama sekolah. Slot tersebut tidak dapat dipilih.</span>';
            }
        }

        grid.innerHTML = '';

        var hours = [];
        for (var h = OPEN_HOUR; h < CLOSE_HOUR; h++) hours.push(h);

        grid.style.gridTemplateColumns = '72px repeat(' + days.length + ', minmax(150px, 1fr))';
        grid.style.gridTemplateRows = '58px repeat(' + hours.length + ', minmax(74px, auto))';

        /* corner */
        var corner = document.createElement('div');
        corner.className = 'calendar-corner';
        corner.style.gridColumn = '1';
        corner.style.gridRow = '1';
        corner.textContent = 'WIB';
        grid.appendChild(corner);

        /* day headers */
        days.forEach(function (d, i) {
            var head = document.createElement('div');
            head.className = 'calendar-day-head'
                + (d.meta.is_today ? ' is-today' : '')
                + (d.meta.is_past ? ' is-past' : '');
            head.style.gridColumn = String(i + 2);
            head.style.gridRow = '1';
            head.innerHTML = '<span>' + d.meta.label + '</span><strong>' + pad(d.meta.day) + '</strong><small>' + d.meta.month + '</small>';
            grid.appendChild(head);
        });

        /* time column + empty cells */
        hours.forEach(function (hour, rowIndex) {
            var time = document.createElement('div');
            time.className = 'calendar-time';
            time.style.gridColumn = '1';
            time.style.gridRow = String(rowIndex + 2);
            time.textContent = pad(hour) + ':00';
            grid.appendChild(time);

            days.forEach(function (d, dayIndex) {
                var cell = document.createElement('div');
                cell.className = 'calendar-cell';
                cell.style.gridColumn = String(dayIndex + 2);
                cell.style.gridRow = String(rowIndex + 2);
                cell.dataset.day = String(dayIndex);
                cell.dataset.hour = String(hour);
                grid.appendChild(cell);
            });
        });

        /* events */
        days.forEach(function (d, dayIndex) {
            d.slots.forEach(function (slot) {
                var hour = hourOf(slot.jam_mulai);
                var rowIndex = hour - OPEN_HOUR;
                if (rowIndex < 0 || rowIndex >= hours.length) return;

                var cell = grid.querySelector('.calendar-cell[data-day="' + dayIndex + '"][data-hour="' + hour + '"]');
                if (!cell) return;

                var isAvailable = slot.status === 'available';
                var el = document.createElement(isAvailable ? 'button' : 'div');
                if (isAvailable) el.type = 'button';

                el.className = 'calendar-event event-' + colorFor(slot.jenis_id) + ' status-' + slot.status;
                el.innerHTML =
                    '<span class="event-time">' + slot.jam_mulai + '–' + slot.jam_selesai + '</span>' +
                    '<strong>' + escapeHtml(slot.lapangan) + '</strong>' +
                    '<small>Sesi ' + escapeHtml(slot.sesi) + '</small>' +
                    '<b class="event-status">' + statusLabel(slot.status) + '</b>';

                if (isAvailable) {
                    el.addEventListener('click', function () { selectSlot(slot, d.meta.date); });
                } else {
                    el.setAttribute('aria-disabled', 'true');
                    el.setAttribute('aria-label', slot.lapangan + ' — ' + statusLabel(slot.status));
                    if (slot.keterangan) el.title = slot.keterangan;
                }

                cell.appendChild(el);
            });
        });
    }

    function colorFor(jenisId) {
        var map = { 1: 'blue', 2: 'coral', 3: 'green', 4: 'pink', 5: 'purple' };
        return map[String(jenisId)] || 'blue';
    }
    function statusLabel(status) {
        return {
            available: 'TERSEDIA ↗',
            pending: 'MENUNGGU KONFIRMASI',
            booked: 'DIPESAN',
            past: 'SUDAH LEWAT',
            maintenance: 'MAINTENANCE',
            internal: 'ACARA INTERNAL',
            sekolah: 'KERJA SAMA SEKOLAH',
            event: 'EVENT',
            hold: 'HOLD',
            closed: 'TUTUP'
        }[status] || String(status).toUpperCase();
    }

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    /* ---------- slot selection ---------- */
    function selectSlot(slot, date) {
        var payload = {
            lapangan_id: slot.lapangan_id,
            lapangan: slot.lapangan,
            sesi_id: slot.sesi_id,
            sesi: slot.sesi,
            jam_mulai: slot.jam_mulai,
            jam_selesai: slot.jam_selesai,
            tanggal: date
        };

        try {
            sessionStorage.setItem('sportainment-selected-slot', JSON.stringify(payload));
        } catch (e) { /* ignore */ }

        window.location.href = '/lapangan/' + slot.jenis_id + '?date=' + date + '&lapangan=' + slot.lapangan_id + '&sesi=' + slot.sesi_id;
    }

    /* ---------- fetch ---------- */
    function load() {
        var start = mondayOfWeek(weekOffset);
        var end = new Date(start);
        end.setDate(start.getDate() + 6);

        var key = isoDate(start) + '_' + isoDate(end);
        if (cache[key]) {
            render(cache[key]);
            return;
        }

        grid.innerHTML = '<div style="grid-column:1/-1;padding:40px;text-align:center;font-size:12px;font-weight:700">Memuat jadwal…</div>';

        fetch(ENDPOINT + '?start=' + isoDate(start) + '&end=' + isoDate(end), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                cache[key] = data;
                render(data);
            })
            .catch(function (err) {
                grid.innerHTML = '<div style="grid-column:1/-1;padding:40px;text-align:center;font-size:12px;font-weight:700">Gagal memuat jadwal. Coba muat ulang halaman.</div>';
                console.error('[calendar]', err);
            });
    }

    /* ---------- events ---------- */
    if (filter) filter.addEventListener('change', load);
    if (prevBtn) prevBtn.addEventListener('click', function () { weekOffset--; load(); });
    if (nextBtn) nextBtn.addEventListener('click', function () { weekOffset++; load(); });
    if (todayBtn) todayBtn.addEventListener('click', function () { weekOffset = 0; load(); });

    load();
})();
