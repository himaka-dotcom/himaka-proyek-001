<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
            'roles' => UserRole::cases(),
            'q' => $q,
            'tab' => $tab,
            'status' => $status,
            'shift' => $shift,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateUser($request);

        DB::transaction(function () use ($request, $data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $data['role'],
            ]);

            $user->profile()->create($this->profileData($request, $data));
        });

        return back()->with('status', 'User baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validateUser($request, $user);

        DB::transaction(function () use ($request, $user, $data) {
            $userData = [
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role'],
            ];
            if (! empty($data['password'])) {
                $userData['password'] = $data['password'];
            }
            $user->update($userData);

            $user->profile()->updateOrCreate(
                ['user_id' => $user->id],
                $this->profileData($request, $data),
            );
        });

        return back()->with('status', "Data {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun sendiri.']);
        }

        $user->delete();

        return back()->with('status', "User {$user->name} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateUser(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'student_id' => ['nullable', 'string', 'max:30', Rule::unique('user_profiles')->ignore($user?->profile?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'shift' => ['nullable', 'string', 'max:30'],
            'division' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function profileData(Request $request, array $data): array
    {
        return [
            'student_id' => $data['student_id'] ?? null,
            'phone' => $data['phone'] ?? null,
            'shift' => $data['shift'] ?? null,
            'division' => $data['division'] ?? null,
            'position' => $data['position'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
