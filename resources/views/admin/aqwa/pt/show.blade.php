@extends('admin.aqwa.layouts.app')

@section('title', 'Kelola Paket PT — '.$package->package_name)
@section('crumb', 'Paket Personal Trainer')
@section('heading', $package->package_name)

@section('content')

@php
  $labelStyle = 'display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px';
  $inputStyle = 'width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px';
@endphp

<div class="adm-card" style="margin-bottom:16px">
  <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-start">
    <div style="flex:1;min-width:240px">
      <h3 style="margin:0 0 6px">{{ $package->user?->name ?? '-' }}</h3>
      <p style="margin:0 0 10px;font-size:12.5px;color:var(--muted)">
        {{ $package->user?->phone ?? '' }}
        @if ($package->user?->member_code)
          &middot; {{ $package->user->member_code }}
        @endif
        &middot; {{ $package->user?->gender === 'ikhwan' ? 'Laki-laki' : 'Perempuan' }}
      </p>

      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <span class="aq-badge aq-badge-{{ $package->status_badge }}">{{ $package->status_label }}</span>
        <span class="aq-badge aq-badge-muted">{{ $package->used_sessions }} / {{ $package->total_sessions }} sesi</span>
        <span class="aq-badge aq-badge-muted">{{ $package->session_duration_minutes }} menit / sesi</span>
      </div>
    </div>

    <div style="flex:0 0 auto;text-align:right">
      <div style="font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Masa berlaku</div>
      <div style="font-size:13px;font-weight:700">
        {{ $package->starts_at?->format('d M Y') }} – {{ $package->expires_at?->format('d M Y') }}
      </div>
      @if ($package->status === 'active' && ! $package->is_expired)
        <div style="font-size:11.5px;color:var(--muted);margin-top:2px">{{ $package->days_left }} hari lagi</div>
      @endif
      <a class="adm-btn adm-btn-ghost adm-btn-sm" style="margin-top:10px" href="{{ route('admin.aqwa.pt.index') }}">Kembali</a>
    </div>
  </div>
</div>

{{-- ASSIGN TRAINER --}}
<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Personal Trainer</h3>
    @if ($package->trainer)
      <small>Ditugaskan {{ $package->assigned_at?->translatedFormat('d M Y, H:i') ?? '-' }}</small>
    @endif
  </div>

  @if ($package->trainer)
    <div style="display:flex;align-items:center;gap:12px;padding:12px;border-radius:12px;background:rgba(39,58,87,.04);margin-bottom:14px">
      @if ($package->trainer->photo_src)
        <img src="{{ $package->trainer->photo_src }}" alt="{{ $package->trainer->name }}"
             style="width:48px;height:48px;border-radius:50%;object-fit:cover">
      @else
        <span style="width:48px;height:48px;border-radius:50%;display:grid;place-items:center;background:rgba(39,58,87,.1);font-size:14px;font-weight:800;color:var(--muted)">
          {{ $package->trainer->initials }}
        </span>
      @endif
      <div>
        <div class="strong">{{ $package->trainer->name }}</div>
        <div style="font-size:12px;color:var(--muted)">
          {{ $package->trainer->gender_label }}
          &middot; {{ $package->trainer->whatsapp ?? '-' }}
        </div>
      </div>
    </div>
  @else
    <div class="adm-alert adm-alert-warning" style="margin-bottom:14px">
      Paket ini belum punya Personal Trainer. Assign dulu supaya sesi bisa dijadwalkan.
    </div>
  @endif

  @if ($trainers->count())
    <form method="POST" action="{{ route('admin.aqwa.pt.assign', $package->id) }}">
      @csrf
      <div style="display:grid;grid-template-columns:1fr auto;gap:10px;align-items:end">
        <div>
          <label style="{{ $labelStyle }}">{{ $package->trainer ? 'Ganti PT' : 'Pilih PT' }}</label>
          <select name="trainer_id" required style="{{ $inputStyle }}">
            <option value="">— Pilih Personal Trainer —</option>
            @foreach ($trainers as $t)
              <option value="{{ $t->id }}" @selected($package->trainer_id === $t->id)>
                {{ $t->name }} ({{ $t->gender_label }}){{ $t->specialization ? ' — '.$t->specialization : '' }}
              </option>
            @endforeach
          </select>
        </div>
        <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
          <i class="fa-solid fa-user-check"></i> {{ $package->trainer ? 'Ganti' : 'Assign' }}
        </button>
      </div>
    </form>
  @else
    <div class="adm-alert adm-alert-info">
      Belum ada PT aktif untuk gender {{ $package->user?->gender === 'ikhwan' ? 'laki-laki' : 'perempuan' }}.
      <a href="{{ route('admin.aqwa.trainer.index') }}" style="font-weight:700;text-decoration:underline">Tambah PT dulu</a>.
    </div>
  @endif
</div>

{{-- JADWAL SESI --}}
<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Jadwal Sesi</h3>
    <button class="adm-btn adm-btn-primary adm-btn-sm" type="button" data-modal-open="modalSchedule"
            @disabled(! $package->trainer)>
      <i class="fa-solid fa-plus"></i> Jadwalkan sesi
    </button>
  </div>

  @if ($sessions->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Tanggal</th>
            <th>Jam</th>
            <th>Status</th>
            <th>Catatan</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($sessions as $s)
            <tr>
              <td class="num">{{ $s->session_no }}</td>
              <td class="num">{{ $s->session_date?->translatedFormat('d M Y') }}</td>
              <td class="num">{{ $s->time_range_label }}</td>
              <td>
                <span class="aq-badge aq-badge-{{ $s->status_badge }}">{{ $s->status_label }}</span>
                @if ($s->checked_in_at)
                  <div style="font-size:11px;color:var(--muted)">In {{ $s->checked_in_at->format('H:i') }}</div>
                @endif
                @if ($s->checked_out_at)
                  <div style="font-size:11px;color:var(--muted)">Out {{ $s->checked_out_at->format('H:i') }}</div>
                @endif
              </td>
              <td style="font-size:11.5px;color:var(--muted);max-width:220px">
                {{ $s->note ?? '-' }}
                @if ($s->trainer_note)
                  <div><strong>PT:</strong> {{ $s->trainer_note }}</div>
                @endif
              </td>
              <td style="white-space:nowrap">
                @if (in_array($s->status, ['scheduled', 'ongoing'], true))
                  <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button"
                          data-modal-open="modalReschedule{{ $s->id }}">Ubah</button>
                  <form method="POST" action="{{ route('admin.aqwa.pt.session.cancel', [$package->id, $s->id]) }}"
                        style="display:inline" data-confirm="Batalkan sesi ini?">
                    @csrf
                    <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit" style="color:var(--danger)">Batal</button>
                  </form>
                @endif
                @if ($s->status === 'scheduled')
                  <form method="POST" action="{{ route('admin.aqwa.pt.session.missed', [$package->id, $s->id]) }}"
                        style="display:inline" data-confirm="Tandai sesi ini tidak hadir? Kuota tetap terpakai.">
                    @csrf
                    <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit">Tidak hadir</button>
                  </form>
                @endif

                @if (in_array($s->status, ['done', 'missed'], true))
                  <form method="POST" action="{{ route('admin.aqwa.pt.session.reopen', [$package->id, $s->id]) }}"
                        style="display:inline"
                        data-confirm="Kembalikan sesi ini ke status terjadwal? Kuota paket akan dihitung ulang.">
                    @csrf
                    <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit" title="Koreksi kalau salah tekan">
                      Koreksi
                    </button>
                  </form>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-calendar"></i>
      <h4>Belum ada sesi</h4>
      <p>Jadwalkan sesi setelah PT dan member sepakat soal waktu.</p>
    </div>
  @endif
</div>

{{-- BATALKAN PAKET --}}
@if (in_array($package->status, ['pending', 'active'], true))
  <div class="adm-card">
    <div class="adm-card-head">
      <h3>Batalkan paket</h3>
    </div>
    <form method="POST" action="{{ route('admin.aqwa.pt.cancel', $package->id) }}"
          data-confirm="Batalkan paket PT ini? Sesi yang tersisa akan hangus.">
      @csrf
      <div style="display:grid;grid-template-columns:1fr auto;gap:10px;align-items:end">
        <div>
          <label style="{{ $labelStyle }}">Alasan (opsional)</label>
          <input type="text" name="note" placeholder="Mis. member mengundurkan diri"
                 style="{{ $inputStyle }}">
        </div>
        <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm" style="color:var(--danger)">
          Batalkan paket
        </button>
      </div>
    </form>
  </div>
@endif

{{-- MODAL JADWALKAN --}}
<div class="adm-modal" id="modalSchedule">
  <div class="adm-modal-backdrop" data-modal-close></div>
  <div class="adm-modal-panel">
    <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
    <h3>Jadwalkan sesi PT</h3>

    <form method="POST" action="{{ route('admin.aqwa.pt.schedule', $package->id) }}">
      @csrf
      <div style="display:flex;flex-direction:column;gap:12px">
        <div>
          <label style="{{ $labelStyle }}">Tanggal sesi</label>
          <input type="date" name="session_date" required
                 min="{{ $package->starts_at?->format('Y-m-d') }}"
                 max="{{ $package->expires_at?->format('Y-m-d') }}"
                 value="{{ now('Asia/Jakarta')->toDateString() }}" style="{{ $inputStyle }}">
          <p style="margin:6px 0 0;font-size:11.5px;color:var(--muted)">
            Harus di dalam masa berlaku dan sesuai jadwal
            {{ $package->user?->gender === 'ikhwan' ? 'tanggal ganjil (laki-laki)' : 'tanggal genap (perempuan)' }}.
          </p>
        </div>

        @php
          $hoursInfo = app(\App\Services\Aqwa\AqwaOperatingHoursService::class)->forDate(now('Asia/Jakarta'));
        @endphp
        <div style="padding:10px 12px;border-radius:10px;background:rgba(39,58,87,.05);font-size:11.5px;line-height:1.6;color:var(--muted)">
          <strong style="color:var(--ink)">Jam operasional hari ini:</strong>
          @if ($hoursInfo['is_closed'])
            <span style="color:var(--danger)">Gym tutup{{ $hoursInfo['note'] ? ' — '.$hoursInfo['note'] : '' }}</span>
          @else
            {{ str_replace(':', '.', $hoursInfo['open']) }} – {{ str_replace(':', '.', $hoursInfo['close']) }}
            ({{ $hoursInfo['label'] }})
          @endif
          <br>Jam sesi harus di dalam jam operasional gym.
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
          <div>
            <label style="{{ $labelStyle }}">Jam mulai</label>
            <input type="time" name="start_time" required value="07:00" style="{{ $inputStyle }}">
          </div>
          <div>
            <label style="{{ $labelStyle }}">Durasi (menit)</label>
            <input type="number" name="duration_minutes" min="15" max="240"
                   value="{{ $package->session_duration_minutes }}" style="{{ $inputStyle }}">
          </div>
        </div>

        <div>
          <label style="{{ $labelStyle }}">Catatan (opsional)</label>
          <input type="text" name="note" placeholder="Mis. fokus latihan kaki" style="{{ $inputStyle }}">
        </div>
      </div>

      <div style="margin-top:16px;display:flex;gap:8px">
        <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
          <i class="fa-solid fa-calendar-plus"></i> Jadwalkan
        </button>
        <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-modal-close>Batal</button>
      </div>
    </form>
  </div>
</div>

{{-- MODAL UBAH JADWAL --}}
@foreach ($sessions as $s)
  @if (in_array($s->status, ['scheduled', 'ongoing'], true))
    <div class="adm-modal" id="modalReschedule{{ $s->id }}">
      <div class="adm-modal-backdrop" data-modal-close></div>
      <div class="adm-modal-panel">
        <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
        <h3>Ubah jadwal sesi #{{ $s->session_no }}</h3>

        <form method="POST" action="{{ route('admin.aqwa.pt.session.reschedule', [$package->id, $s->id]) }}">
          @csrf
          @method('PUT')
          <div style="display:flex;flex-direction:column;gap:12px">
            <div>
              <label style="{{ $labelStyle }}">Tanggal sesi</label>
              <input type="date" name="session_date" required
                     min="{{ $package->starts_at?->format('Y-m-d') }}"
                     max="{{ $package->expires_at?->format('Y-m-d') }}"
                     value="{{ $s->session_date?->format('Y-m-d') }}" style="{{ $inputStyle }}">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
              <div>
                <label style="{{ $labelStyle }}">Jam mulai</label>
                <input type="time" name="start_time" required value="{{ $s->start_time }}" style="{{ $inputStyle }}">
              </div>
              <div>
                <label style="{{ $labelStyle }}">Durasi (menit)</label>
                <input type="number" name="duration_minutes" min="15" max="240"
                       value="{{ $s->duration_minutes }}" style="{{ $inputStyle }}">
              </div>
            </div>

            <div>
              <label style="{{ $labelStyle }}">Catatan</label>
              <input type="text" name="note" value="{{ $s->note }}" style="{{ $inputStyle }}">
            </div>
          </div>

          <div style="margin-top:16px;display:flex;gap:8px">
            <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
              <i class="fa-solid fa-floppy-disk"></i> Simpan
            </button>
            <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-modal-close>Batal</button>
          </div>
        </form>
      </div>
    </div>
  @endif
@endforeach

@endsection
