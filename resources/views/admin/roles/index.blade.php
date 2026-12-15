@extends('admin.layouts.app')

@section('title', 'User & Role')
@section('crumb', 'Sistem')
@section('heading', 'User & Role')

@section('content')

@if (session('success'))
  <div class="adm-alert adm-alert-ok" style="margin-bottom:16px">
    <i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span>
  </div>
@endif
@if (session('error'))
  <div class="adm-alert adm-alert-danger" style="margin-bottom:16px">
    <i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span>
  </div>
@endif
@if ($errors->any())
  <div class="adm-alert adm-alert-danger" style="margin-bottom:16px">
    <i class="fa-solid fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span>
  </div>
@endif

<div style="display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:16px;align-items:start" class="aq-detail-grid">

  <div>
    {{-- DAFTAR ROLE --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>Role</h3>
        <button type="button" class="adm-btn adm-btn-primary adm-btn-sm" id="btnNewRole">
          <i class="fa-solid fa-plus"></i> Role Baru
        </button>
      </div>

      <div id="newRoleForm" hidden style="background:#f7f7fa;border:1px solid var(--line);border-radius:12px;padding:14px;margin-bottom:14px">
        <form method="POST" action="{{ route('admin.role.store') }}">
          @csrf
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px">
            <div>
              <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Nama role</label>
              <input type="text" name="name" required placeholder="Mis. Admin Gym"
                     style="width:100%;height:38px;padding:0 12px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:13px">
            </div>
            <div>
              <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Kode (opsional)</label>
              <input type="text" name="code" placeholder="admin_gym"
                     style="width:100%;height:38px;padding:0 12px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:13px">
            </div>
          </div>
          <div style="margin-bottom:10px">
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Keterangan (opsional)</label>
            <input type="text" name="description"
                   style="width:100%;height:38px;padding:0 12px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:13px">
          </div>
          <div style="display:flex;gap:8px">
            <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Buat role</button>
            <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" id="btnCancelRole">Batal</button>
          </div>
        </form>
      </div>

      <div class="aq-table-wrap">
        <table class="aq-table">
          <thead>
            <tr>
              <th>Role</th>
              <th>Kode</th>
              <th style="text-align:center">User</th>
              <th style="text-align:center">Izin</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($roles as $role)
              <tr>
                <td>
                  <strong>{{ $role->name }}</strong>
                  @if ($role->is_system)
                    <span class="aq-badge aq-badge-muted" style="margin-left:4px">bawaan</span>
                  @endif
                  @if ($role->description)
                    <div style="font-size:11px;color:var(--muted);margin-top:2px">{{ $role->description }}</div>
                  @endif
                </td>
                <td><code style="font-size:11px">{{ $role->code }}</code></td>
                <td style="text-align:center">{{ $role->users_count }}</td>
                <td style="text-align:center">
                  @if ($role->is_superadmin)
                    <span class="aq-badge aq-badge-ok">semua</span>
                  @else
                    {{ $role->permissions()->count() }}
                  @endif
                </td>
                <td style="text-align:right;white-space:nowrap">
                  <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm btn-perm" data-role="{{ $role->id }}">
                    <i class="fa-solid fa-key"></i> Izin
                  </button>
                  @if (! $role->is_system)
                    <form method="POST" action="{{ route('admin.role.destroy', $role->id) }}" style="display:inline"
                          data-confirm="Hapus role {{ $role->name }}?">
                      @csrf @method('DELETE')
                      <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm" style="color:var(--danger)">
                        <i class="fa-solid fa-trash"></i>
                      </button>
                    </form>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    {{-- PENUGASAN USER --}}
    <div class="adm-card">
      <div class="adm-card-head">
        <h3>User &amp; Role</h3>
        <small>{{ $admins->count() }} admin</small>
      </div>

      <div style="display:flex;flex-direction:column;gap:10px">
        @foreach ($admins as $u)
          <div style="display:flex;align-items:center;gap:12px;padding:10px 12px;border:1px solid var(--line);border-radius:10px;background:#fff;flex-wrap:wrap">
            <div style="flex:1 1 180px;min-width:0">
              <strong style="display:block;font-size:13px">{{ $u->name }}</strong>
              <small style="color:var(--muted);font-size:11.5px;word-break:break-all">{{ $u->email }}</small>
            </div>

            <form method="POST" action="{{ route('admin.role.assign') }}" style="display:flex;gap:6px;flex:0 0 auto">
              @csrf @method('PUT')
              <input type="hidden" name="user_id" value="{{ $u->id }}">
              <select name="role_id" style="height:36px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:12.5px">
                <option value="">— bukan admin —</option>
                @foreach ($roles as $r)
                  <option value="{{ $r->id }}" @selected($u->role_id === $r->id)>{{ $r->name }}</option>
                @endforeach
              </select>
              <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Simpan</button>
            </form>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  {{-- DAFTAR IZIN --}}
  <div class="adm-card">
    <div class="adm-card-head"><h3>Daftar izin</h3></div>

    @foreach ($permissions as $group => $items)
      <p style="font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin:0 0 6px">
        {{ $group }}
      </p>
      <div style="display:flex;flex-direction:column;gap:4px;margin-bottom:14px">
        @foreach ($items as $p)
          <div style="font-size:12px">
            <code style="font-size:10.5px;color:var(--aq-navy, #111030)">{{ $p->code }}</code>
            <span style="color:var(--muted)">— {{ $p->name }}</span>
          </div>
        @endforeach
      </div>
    @endforeach
  </div>
</div>

{{-- MODAL IZIN --}}
@foreach ($roles as $role)
  <div id="permPanel{{ $role->id }}" hidden
       style="position:fixed;inset:0;z-index:80;background:rgba(10,16,28,.55);padding:24px;overflow:auto">
    <div style="max-width:720px;margin:0 auto;background:#fff;border-radius:16px;overflow:hidden">
      <form method="POST" action="{{ route('admin.role.permissions', $role->id) }}">
        @csrf @method('PUT')

        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 20px;border-bottom:1px solid var(--line)">
          <div>
            <strong style="display:block;font-size:14px">Izin — {{ $role->name }}</strong>
            <small style="color:var(--muted);font-size:11.5px">{{ $role->code }}</small>
          </div>
          <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm btn-close-perm" data-role="{{ $role->id }}">
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>

        <div style="padding:18px 20px;max-height:60vh;overflow:auto">
          @if ($role->is_superadmin)
            <div class="adm-alert adm-alert-ok" style="margin:0">
              <i class="fa-solid fa-circle-check"></i>
              <span>Superadmin selalu punya semua izin.</span>
            </div>
          @else
            @php $owned = $role->permissionCodes(); @endphp
            @foreach ($permissions as $group => $items)
              <p style="font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin:0 0 8px">
                {{ $group }}
              </p>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px 18px;margin-bottom:16px">
                @foreach ($items as $p)
                  <label style="display:flex;align-items:flex-start;gap:8px;font-size:12.5px;cursor:pointer;margin:0">
                    <input type="checkbox" name="permissions[]" value="{{ $p->code }}"
                           @checked(in_array($p->code, $owned, true)) style="margin-top:3px">
                    <span>{{ $p->name }}</span>
                  </label>
                @endforeach
              </div>
            @endforeach
          @endif
        </div>

        <div style="display:flex;justify-content:flex-end;gap:8px;padding:14px 20px;border-top:1px solid var(--line);background:#fafafb">
          <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm btn-close-perm" data-role="{{ $role->id }}">Tutup</button>
          @if (! $role->is_superadmin)
            <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Simpan izin</button>
          @endif
        </div>
      </form>
    </div>
  </div>
@endforeach

@endsection

@push('scripts')
<script>
(function () {
  var btnNew = document.getElementById('btnNewRole');
  var form = document.getElementById('newRoleForm');
  var btnCancel = document.getElementById('btnCancelRole');

  if (btnNew && form) {
    btnNew.addEventListener('click', function () { form.hidden = !form.hidden; });
  }
  if (btnCancel && form) {
    btnCancel.addEventListener('click', function () { form.hidden = true; });
  }

  document.querySelectorAll('.btn-perm').forEach(function (b) {
    b.addEventListener('click', function () {
      var p = document.getElementById('permPanel' + b.dataset.role);
      if (p) p.hidden = false;
    });
  });

  document.querySelectorAll('.btn-close-perm').forEach(function (b) {
    b.addEventListener('click', function () {
      var p = document.getElementById('permPanel' + b.dataset.role);
      if (p) p.hidden = true;
    });
  });
})();
</script>
@endpush
