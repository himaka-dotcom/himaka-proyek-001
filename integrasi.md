# Integrasi Tabel User dengan Database

Panduan menghubungkan `resources/views/admin/user/index.blade.php` (yang masih HTML statis) ke database.

## Status saat ini (sudah ada, tidak perlu dibuat)

| Komponen | Kondisi |
|---|---|
| Route `GET /user` → `UserController@index` | ✅ Sudah ada, sudah dibungkus `auth` + `role:super_admin,admin,secretary,treasurer` |
| Tabel `users` (name, email, password, role) | ✅ Sudah ada + enum `UserRole` |
| Tabel `user_profiles` (student_id/NIM, phone, shift, division, position, is_active, last_login_at) | ✅ Sudah ada, relasi `User::profile()` |
| Tabel `sessions` (untuk KPI "Sesi Login Aktif") | ✅ Sudah ada (dibuat di migration users) |
| Controller + Blade dinamis | ❌ Yang dibuat di panduan ini |

Cakupan: **read-only + filter/paginasi**. Tombol "Tambah User Baru", "Edit", "Reset Sandi", "Log Aktivitas", "Atur Shift Piket" tetap ada tapi **belum berfungsi** (di luar cakupan).

---

## Langkah 1 — Catat waktu login terakhir

Agar kolom "Terakhir Aktif" punya data, `LoginController` harus mengisi `last_login_at`.

**`app/Http/Controllers/LoginController.php`** — di method `authenticate()`, tambahkan setelah `$user = $request->user();`:

```php
$user?->profile()->updateOrCreate([], ['last_login_at' => now()]);
```

---

## Langkah 2 — Controller: query, filter, KPI, paginasi

Ganti seluruh isi **`app/Http/Controllers/UserController.php`**:

```php
<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        // --- Filter dari query string (?q=&tab=&status=&shift=) ---
        $q = trim((string) $request->query('q', ''));
        $tab = in_array($request->query('tab'), ['all', 'admin', 'petugas', 'inactive'], true)
            ? $request->query('tab')
            : 'all';
        $status = in_array($request->query('status'), ['all', 'active', 'inactive'], true)
            ? $request->query('status')
            : 'all';
        $shift = (string) $request->query('shift', '');

        $staffRoles = [
            UserRole::SuperAdmin->value,
            UserRole::Admin->value,
            UserRole::Secretary->value,
            UserRole::Treasurer->value,
        ];

        // --- Daftar user + filter + paginasi 10 halaman ---
        $users = User::query()
            ->with('profile')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")
                ->orWhere('role', 'like', "%{$q}%")
                ->orWhereRelation('profile', 'student_id', 'like', "%{$q}%")
                ->orWhereRelation('profile', 'phone', 'like', "%{$q}%")
                ->orWhereRelation('profile', 'position', 'like', "%{$q}%")
                ->orWhereRelation('profile', 'division', 'like', "%{$q}%")))
            ->when($tab === 'admin', fn ($query) => $query->whereIn('role', [UserRole::SuperAdmin->value, UserRole::Admin->value]))
            ->when($tab === 'petugas', fn ($query) => $query->whereHas('profile', fn ($p) => $p->whereNotNull('shift')))
            ->when($tab === 'inactive', fn ($query) => $query->whereHas('profile', fn ($p) => $p->where('is_active', false)))
            ->when($status === 'active', fn ($query) => $query->whereHas('profile', fn ($p) => $p->where('is_active', true)))
            ->when($status === 'inactive', fn ($query) => $query->whereHas('profile', fn ($p) => $p->where('is_active', false)))
            ->when($shift !== '', fn ($query) => $query->whereHas('profile', fn ($p) => $p->where('shift', $shift)))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString(); 
            // filter tetap tersimpan saat pindah halaman

        // --- Angka untuk 4 kartu KPI ---
        $total = User::count();
        $stats = [
            'total' => $total,
            'verified_pct' => $total > 0
                ? (int) round(User::whereNotNull('email_verified_at')->count() / $total * 100)
                : 0,
            'staff' => User::whereIn('role', $staffRoles)->count(),
            'petugas' => UserProfile::whereNotNull('shift')->where('is_active', true)->count(),
            // shortcut: "online" = sesi aktif dalam 15 menit terakhir; upgrade ke event realtime bila perlu
            'online' => DB::table('sessions')
                ->whereNotNull('user_id')
                ->where('last_activity', '>=', now()->subMinutes(15)->getTimestamp())
                ->count(),
        ];

        // --- Angka untuk tab filter ---
        $tabCounts = [
            'all' => $stats['total'],
            'admin' => User::whereIn('role', [UserRole::SuperAdmin->value, UserRole::Admin->value])->count(),
            'petugas' => UserProfile::whereNotNull('shift')->count(),
            'inactive' => UserProfile::where('is_active', false)->count(),
        ];

        return view('admin.user.index', [
            'users' => $users,
            'stats' => $stats,
            'tabCounts' => $tabCounts,
            // opsi dropdown shift diambil dari data, bukan hardcode
            'shifts' => UserProfile::whereNotNull('shift')->distinct()->orderBy('shift')->pluck('shift'),
            'q' => $q,
            'tab' => $tab,
            'status' => $status,
            'shift' => $shift,
        ]);
    }
}
```

---

## Langkah 3 — Blade: ubah bagian-bagian berikut

Semua perubahan di **`resources/views/admin/user/index.blade.php`**. Sisanya (header, kartu kebijakan, tombol aksi) tidak diubah.

### 3a. Kartu KPI Bento Grid — ganti seluruh blok jadi data database

Ganti **seluruh** blok `<!-- 4 Kartu KPI Bento Grid -->` (sampai sebelum `<!-- Kontrol Pencarian, Filter & Tabs -->`):

```blade
<!-- 4 Kartu KPI Bento Grid -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <!-- Card 1: Total Pengguna -->
    <div
        class="bg-surface rounded-3xl p-5 shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
        <div class="flex items-start justify-between">
            <div
                class="w-10 h-10 rounded-2xl bg-surface-container flex items-center justify-center text-text-primary">
                <span class="material-symbols-outlined text-[22px]">group</span>
            </div>
            <span
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface-container-low text-text-secondary font-label-xs text-label-xs font-semibold">
                <span class="w-1.5 h-1.5 rounded-full bg-status-success"></span>
                {{ $stats['verified_pct'] }}% Terverifikasi
            </span>
        </div>
        <div class="mt-6 flex flex-col">
            <span
                class="font-display-kpi text-display-kpi text-text-primary tracking-tight font-bold tabular-nums">{{ $stats['total'] }}</span>
            <span class="font-label-sm text-label-sm text-text-secondary mt-0.5">Total Pengguna
                Terdaftar</span>
        </div>
    </div>
    <!-- Card 2: Admin Utama -->
    <div
        class="bg-accent-lavender rounded-3xl p-5 shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
        <div class="flex items-start justify-between">
            <div
                class="w-10 h-10 rounded-2xl bg-surface/80 backdrop-blur-sm flex items-center justify-center text-brand-accent">
                <span class="material-symbols-outlined text-[22px]">verified_user</span>
            </div>
            <span
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface/80 text-brand-accent font-label-xs text-label-xs font-semibold backdrop-blur-sm">
                Akses Penuh Sistem
            </span>
        </div>
        <div class="mt-6 flex flex-col">
            <span
                class="font-display-kpi text-display-kpi text-text-primary tracking-tight font-bold tabular-nums">{{ $stats['staff'] }}</span>
            <span class="font-label-sm text-label-sm text-on-surface-variant mt-0.5">Admin Lab &amp;
                Koordinator</span>
        </div>
    </div>
    <!-- Card 3: Petugas Piket Aktif -->
    <div
        class="bg-accent-cream rounded-3xl p-5 shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
        <div class="flex items-start justify-between">
            <div
                class="w-10 h-10 rounded-2xl bg-surface/80 backdrop-blur-sm flex items-center justify-center text-status-warning">
                <span class="material-symbols-outlined text-[22px]">badge</span>
            </div>
            <span
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface/80 text-status-warning font-label-xs text-label-xs font-semibold backdrop-blur-sm">
                Pagi &amp; Siang On-duty
            </span>
        </div>
        <div class="mt-6 flex flex-col">
            <span
                class="font-display-kpi text-display-kpi text-text-primary tracking-tight font-bold tabular-nums">{{ $stats['petugas'] }}</span>
            <span class="font-label-sm text-label-sm text-on-surface-variant mt-0.5">Petugas Piket Hari
                Ini</span>
        </div>
    </div>
    <!-- Card 4: Sesi Login Aktif -->
    <div
        class="bg-accent-sky rounded-3xl p-5 shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
        <div class="flex items-start justify-between">
            <div
                class="w-10 h-10 rounded-2xl bg-surface/80 backdrop-blur-sm flex items-center justify-center text-primary">
                <span class="material-symbols-outlined text-[22px]">sensors</span>
            </div>
            <span
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface/80 text-primary font-label-xs text-label-xs font-semibold backdrop-blur-sm">
                Realtime di Sekre &amp; Lab
            </span>
        </div>
        <div class="mt-6 flex flex-col">
            <span
                class="font-display-kpi text-display-kpi text-text-primary tracking-tight font-bold tabular-nums">{{ $stats['online'] }}</span>
            <span class="font-label-sm text-label-sm text-on-surface-variant mt-0.5">Sesi Login Aktif
                Saat Ini</span>
        </div>
    </div>
</div>
```

Sumber angka (dihitung di controller, Langkah 2):

| Kartu | Badge | Angka | Sumber data |
|---|---|---|---|
| 1 Total Pengguna | `{{ $stats['verified_pct'] }}% Terverifikasi` | `{{ $stats['total'] }}` | `users` count; % = `email_terified_at` terisi ÷ total |
| 2 Admin Utama | label statis | `{{ $stats['staff'] }}` | `users.role` ∈ super_admin/admin/secretary/treasurer |
| 3 Petugas Piket | label statis | `{{ $stats['petugas'] }}` | `user_profiles.shift` terisi + `is_active` |
| 4 Sesi Login | label statis | `{{ $stats['online'] }}` | `sessions.last_activity` ≤ 15 menit lalu |

### 3b. Tab filter — ganti `<button>` jadi link

Ganti seluruh div `<!-- Filter Tabs Pill -->`:

```blade
@php
    $tabs = [
        'all' => ['Semua User', $tabCounts['all']],
        'admin' => ['Admin Lab', $tabCounts['admin']],
        'petugas' => ['Petugas Piket', $tabCounts['petugas']],
        'inactive' => ['Non-Aktif', $tabCounts['inactive']],
    ];
    // tab baru → reset ke halaman 1, filter lain (q/status/shift) tetap ikut
    $tabUrl = fn (string $key) => route('user', array_merge(request()->except(['page']), ['tab' => $key]));
@endphp
<div class="flex items-center gap-1 bg-surface-container-low p-1 rounded-full overflow-x-auto">
    @foreach ($tabs as $key => [$label, $count])
        <a href="{{ $tabUrl($key) }}"
            class="px-4 py-1.5 rounded-full font-label-sm text-label-sm whitespace-nowrap transition-colors {{ $tab === $key ? 'bg-surface shadow-sm text-text-primary font-semibold' : 'text-text-secondary hover:text-text-primary font-medium' }}">
            {{ $label }} <span class="ml-1 text-text-tertiary tabular-nums {{ $tab === $key ? 'font-normal' : '' }}">{{ $count }}</span>
        </a>
    @endforeach
</div>
```

### 3c. Kolom Pencarian (search) + dropdown — bungkus jadi satu form GET

**Kenapa search belum bisa dipakai:** input search di HTML asli tidak punya atribut `name` dan tidak berada di dalam `<form>`, sehingga kata kunci yang diketik tidak pernah terkirim ke server (tekan Enter pun tidak melakukan apa-apa). Controller sudah membaca `?q=`, jadi yang kurang hanya bagian form ini.

> ⚠️ Ganti **div `<!-- Right Side Controls -->` seluruhnya** menjadi `<form>` di bawah — bukan hanya menambah `name="q"` pada input. Input `name="q"` yang tetap berada di luar `<form>` tetap tidak akan terkirim saat Enter.

Ganti div `<!-- Right Side Controls -->` (perhatikan: `select` otomatis submit saat nilai berubah, search submit dengan Enter):

```blade
<form method="GET" action="{{ route('user') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <!-- Search Input -->
    <div class="relative min-w-[280px]">
        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-text-tertiary text-[18px]">search</span>
        <input
            class="w-full h-10 pl-10 pr-4 rounded-full bg-surface-container-low text-text-primary placeholder:text-text-tertiary font-body-sm text-body-sm focus:outline-none focus:bg-surface focus:ring-2 focus:ring-brand-accent/30 transition-all border-none"
            placeholder="Cari nama, NIM, email, role..." type="search" name="q" value="{{ $q }}">
    </div>
    <!-- Dropdown Shift (opsi dari database) -->
    <div class="relative">
        <select name="shift" onchange="this.form.submit()"
            class="h-10 pl-3.5 pr-8 rounded-full bg-surface-container-low text-text-primary font-label-sm text-label-sm appearance-none cursor-pointer focus:outline-none focus:ring-2 focus:ring-brand-accent/30 border-none">
            <option value="">Semua Shift / Divisi</option>
            @foreach ($shifts as $s)
                <option value="{{ $s }}" @selected($shift === $s)>{{ $s }}</option>
            @endforeach
        </select>
        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-text-tertiary text-[16px] pointer-events-none">expand_more</span>
    </div>
    <!-- Dropdown Status -->
    <div class="relative">
        <select name="status" onchange="this.form.submit()"
            class="h-10 pl-3.5 pr-8 rounded-full bg-surface-container-low text-text-primary font-label-sm text-label-sm appearance-none cursor-pointer focus:outline-none focus:ring-2 focus:ring-brand-accent/30 border-none">
            <option value="all" @selected($status === 'all')>Status: Semua</option>
            <option value="active" @selected($status === 'active')>Status: Aktif</option>
            <option value="inactive" @selected($status === 'inactive')>Status: Non-Aktif / Izin</option>
        </select>
        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-text-tertiary text-[16px] pointer-events-none">expand_more</span>
    </div>
</form>
```

Cara kerja search:

1. Ketik kata kunci → tekan **Enter** → browser mengirim `GET /user?q=…` (filter `tab/status/shift` ikut terkirim lewat hidden input & select dalam form yang sama).
2. Controller memakai `$q` untuk mencocokkan: `name`, `email`, `role` di tabel `users`, serta `student_id` (NIM), `phone`, `position`, `division` di `user_profiles` (case-insensitive, kata sebagian — `like %q%`).
3. `value="{{ $q }}"` membuat kata kunci tetap tampil di kotak setelah halaman reload; `withQueryString()` di controller membuatnya ikut saat pindah halaman / ganti tab.
4. Kalau hasil kosong, tabel menampilkan pesan "Tidak ada pengguna yang cocok dengan filter." (bagian 3d).

Verifikasi search secara manual: ketik `@himaka` → hanya muncul akun staff; ketik NIM `211051` → hanya mahasiswa itu; kosongkan kotak → daftar kembali penuh.

### 3d. Baris tabel — ganti 1 baris statis jadi `@forelse`

Ganti **seluruh** `<tbody>…</tbody>` (baris "Row 1: Jevan Maneul" dibuang):

```blade
<tbody class="divide-y divide-surface-container-low font-body-md text-body-md text-text-primary">
    @forelse ($users as $user)
        @php
            $profile = $user->profile;
            $initials = collect(explode(' ', $user->name))
                ->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                ->take(2)->implode('');
            $online = $profile?->last_login_at?->gt(now()->subMinutes(15));
        @endphp
        <tr class="hover:bg-surface-container-low/50 transition-colors group">
            <td class="px-6 py-4 text-center">
                <input class="w-4 h-4 rounded text-brand-accent focus:ring-brand-accent/20 cursor-pointer border-none bg-surface-container"
                    type="checkbox" value="{{ $user->id }}">
            </td>
            <td class="px-4 py-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-brand-accent text-white flex items-center justify-center font-bold text-sm shadow-sm ring-2 ring-brand-subtle">
                        {{ $initials }}
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span class="font-headline-sm text-headline-sm text-text-primary font-semibold leading-tight group-hover:text-brand-accent transition-colors">
                            {{ $user->name }}
                        </span>
                        <span class="font-label-xs text-label-xs text-text-secondary tabular-nums mt-0.5">
                            {{ $profile?->student_id ? 'NIM: '.$profile->student_id : ($profile?->position ?? '—') }}
                        </span>
                    </div>
                </div>
            </td>
            <td class="px-4 py-4">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-subtle text-brand-accent font-label-xs text-label-xs font-semibold">
                    <span class="material-symbols-outlined text-[14px]">shield</span>
                    {{ $user->role?->label() ?? '—' }}
                </span>
            </td>
            <td class="px-4 py-4">
                <div class="flex flex-col text-text-secondary font-body-sm text-body-sm">
                    <span class="text-text-primary font-medium">{{ $user->email }}</span>
                    <span class="text-text-tertiary tabular-nums">{{ $profile?->phone ?? '—' }}</span>
                </div>
            </td>
            <td class="px-4 py-4">
                @if ($profile?->shift)
                    <div class="flex flex-col">
                        <span class="font-medium text-text-primary">{{ $profile->shift }}</span>
                        <span class="font-label-xs text-label-xs text-text-secondary">{{ $profile->division ?? '—' }}</span>
                    </div>
                @else
                    <span class="text-text-tertiary">—</span>
                @endif
            </td>
            <td class="px-4 py-4">
                @if ($online)
                    <div class="inline-flex items-center gap-1.5 text-status-success font-label-sm text-label-sm font-semibold">
                        <span class="w-2 h-2 rounded-full bg-status-success animate-pulse"></span>
                        Sedang Online
                    </div>
                @elseif ($profile?->last_login_at)
                    <span class="font-label-sm text-label-sm text-text-secondary">{{ $profile->last_login_at->diffForHumans() }}</span>
                @else
                    <span class="font-label-sm text-label-sm text-text-tertiary">Belum pernah login</span>
                @endif
            </td>
            <td class="px-4 py-4 text-center">
                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full font-label-xs text-label-xs font-semibold {{ ($profile?->is_active ?? true) ? 'bg-status-success/10 text-status-success' : 'bg-status-warning/10 text-status-warning' }}">
                    {{ ($profile?->is_active ?? true) ? 'Aktif' : 'Non-Aktif' }}
                </span>
            </td>
            <td class="px-6 py-4 text-right">
                <div class="inline-flex items-center gap-1">
                    <button class="w-8 h-8 rounded-full flex items-center justify-center text-text-secondary hover:text-brand-accent hover:bg-brand-subtle transition-colors"
                        title="Ubah Data" type="button">
                        <span class="material-symbols-outlined text-[17px]">edit</span>
                    </button>
                    <button class="w-8 h-8 rounded-full flex items-center justify-center text-text-secondary hover:text-text-primary hover:bg-surface-container transition-colors"
                        title="Reset Sandi" type="button">
                        <span class="material-symbols-outlined text-[17px]">key</span>
                    </button>
                    <button class="w-8 h-8 rounded-full flex items-center justify-center text-text-secondary hover:text-text-primary hover:bg-surface-container transition-colors"
                        title="Opsi Lanjutan" type="button">
                        <span class="material-symbols-outlined text-[17px]">more_vert</span>
                    </button>
                </div>
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="8" class="px-6 py-10 text-center text-text-secondary font-body-md text-body-md">
                Tidak ada pengguna yang cocok dengan filter.
            </td>
        </tr>
    @endforelse
</tbody>
```

Catatan baris:
- Staff (tanpa NIM) menampilkan `position` (mis. "Admin Lab"), mahasiswa menampilkan `NIM: …`.
- "Sedang Online" = `last_login_at` < 15 menit lalu — ambang yang sama dengan KPI kartu 4.

### 3e. Footer pagination — ganti angka statis jadi paginator

Ganti seluruh div `<!-- Table Pagination Footer -->`:

```blade
<div class="px-6 py-4 bg-surface flex flex-col sm:flex-row items-center justify-between gap-4">
    <span class="font-body-sm text-body-sm text-text-secondary">
        Menampilkan <strong class="text-text-primary tabular-nums font-semibold">{{ $users->firstItem() ?? 0 }}</strong>
        – <strong class="text-text-primary tabular-nums font-semibold">{{ $users->lastItem() ?? 0 }}</strong>
        dari <strong class="text-text-primary tabular-nums font-semibold">{{ $users->total() }}</strong> pengguna sistem
    </span>
    <div class="flex items-center gap-1.5">
        @if ($users->onFirstPage())
            <span class="px-3.5 py-1.5 rounded-full bg-surface-container-low text-text-secondary font-label-sm text-label-sm font-semibold opacity-40 cursor-not-allowed">Sebelumnya</span>
        @else
            <a href="{{ $users->previousPageUrl() }}" class="px-3.5 py-1.5 rounded-full bg-surface-container-low text-text-secondary hover:text-text-primary font-label-sm text-label-sm font-semibold transition-colors">Sebelumnya</a>
        @endif
        <div class="flex items-center gap-1 px-1">
            {{-- shortcut: semua nomor halaman dirender; bila >10 halaman ganti dengan {{ $users->links() }} --}}
            @for ($page = 1; $page <= $users->lastPage(); $page++)
                <a href="{{ $users->url($page) }}"
                    class="w-8 h-8 rounded-full font-label-sm text-label-sm flex items-center justify-center transition-colors {{ $users->currentPage() === $page ? 'bg-text-primary text-surface font-bold' : 'hover:bg-surface-container-low text-text-primary font-medium' }}">
                    {{ $page }}
                </a>
            @endfor
        </div>
        @if ($users->hasMorePages())
            <a href="{{ $users->nextPageUrl() }}" class="px-3.5 py-1.5 rounded-full bg-surface-container-low text-text-secondary hover:text-text-primary font-label-sm text-label-sm font-semibold transition-colors">Selanjutnya</a>
        @else
            <span class="px-3.5 py-1.5 rounded-full bg-surface-container-low text-text-secondary font-label-sm text-label-sm font-semibold opacity-40 cursor-not-allowed">Selanjutnya</span>
        @endif
    </div>
</div>
```

`$users->url($page)` otomatis membawa filter `q/tab/status/shift` karena controller memakai `withQueryString()`.

---

## Langkah 4 — Test

Buat **`tests/Feature/AdminUserPageTest.php`**:

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_user_menampilkan_data_dari_database(): void
    {
        $user = User::factory()->admin()->create(['name' => 'Jevan Maneul']);
        UserProfile::create(['user_id' => $user->id, 'student_id' => '2110512011', 'is_active' => true]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/user')
            ->assertOk()
            ->assertSee('Jevan Maneul')
            ->assertSee('2110512011');
    }

    public function test_pencarian_user_bekerja(): void
    {
        User::factory()->admin()->create(['name' => 'Jevan Maneul']);
        User::factory()->admin()->create(['name' => 'Budi Santoso']);
        $mhs = User::factory()->create(['name' => 'Siti Aminah']);
        UserProfile::create(['user_id' => $mhs->id, 'student_id' => '2110512011', 'is_active' => true]);

        $this->actingAs(User::factory()->superAdmin()->create());

        // cari nama
        $this->get('/user?q=Jevan')
            ->assertOk()
            ->assertSee('Jevan Maneul')
            ->assertDontSee('Budi Santoso');

        // cari NIM (kolom user_profiles)
        $this->get('/user?q=2110512011')
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso');
    }

    public function test_kartu_kpi_menampilkan_angka_dari_database(): void
    {
        // 3 user terverifikasi (2 di bawah + 1 actingAs) + 1 belum → badge 75%
        User::factory()->admin()->create();
        User::factory()->superAdmin()->create();
        User::factory()->create(['email_verified_at' => null]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/user')
            ->assertOk()
            ->assertSee('75% Terverifikasi')
            ->assertSee('Total Pengguna');
    }

    public function test_mahasiswa_tidak_bisa_membuka_halaman_user(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/user')
            ->assertForbidden();
    }
}
```

---

## Langkah 5 — Verifikasi

```bash
php artisan test --filter=AdminUserPageTest   # test baru
composer test                                 # seluruh suite tetap hijau
vendor/bin/pint                               # format
php artisan serve                             # lalu buka /user, login admin@himaka.com
```

Checklist manual:
- [ ] 4 kartu KPI menampilkan angka nyata (bukan 14/4/6/8 hardcode)
- [ ] Tab filter mengganti isi tabel & angka tab ikut berubah
- [ ] Search: ketik nama/NIM/email → Enter → tabel terfilter, kata kunci tetap ada di kotak, dan ikut terbawa saat ganti tab/pindah halaman
- [ ] Dropdown shift/status (klik) memfilter tabel
- [ ] Filter tetap ada saat pindah halaman & saat ganti tab
- [ ] Kolom "Terakhir Aktif" terisi setelah login ulang (Langkah 1)
- [ ] Data kosong → muncul pesan "Tidak ada pengguna yang cocok dengan filter."

## Asumsi & batasan

- **Tidak ada migration baru** — semua kolom yang dibutuhkan sudah ada.
- Tab "Admin Lab" = role `super_admin` + `admin`; "Petugas Piket" = profil punya `shift` (boleh tumpang tindih, tab itu filter bukan partisi).
- "Sesi Login Aktif" = sesi `last_activity` ≤ 15 menit lalu (approximation, bukan websocket realtime).
- Search mencocokkan `name`, `email`, `role` (users) + `student_id`, `phone`, `position`, `division` (profiles) dengan `LIKE %q%` — tanpa index khusus, wajar untuk data skala ratusan baris; bila data puluhan ribu, tambahkan index full-text.
- Opsi dropdown shift diambil dari data (`distinct`), sehingga label bisa berbeda dari desain statis.
- Badge kartu KPI kini memakai angka dinamis — "100% Terverifikasi" jadi `{{ $stats['verified_pct'] }}%`, jadi tidak akan selalu 100% bila ada akun belum verifikasi email.
- Tombol Tambah/Edit/Reset Sandi/Export/Refresh masih non-fungsional — perlu CRUD terpisah bila diminta.
