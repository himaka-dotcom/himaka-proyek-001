<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class UserAdmin
{
    /** D7 */
    public function search(array $filters = [], int $perPage = 6): LengthAwarePaginator
    {
        $perPage = $perPage === 0 ? 6 : max(1, min(100, $perPage));

        $q = trim((string) ($filters['q'] ?? ''));
        $tab = $filters['tab'] ?? null;
        $status = $filters['status'] ?? null;
        $shift = $filters['shift'] ?? null;

        return User::query()
            ->when($q !== '', function ($query) use ($q) {
                // Ruling 1: explicit ESCAPE '!' for SQLite LIKE compatibility
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q);
                $like = '%'.$escaped.'%';
                $query->where(function ($qry) use ($like) {
                    $qry->whereRaw("name LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("email LIKE ? ESCAPE '!'", [$like])
                        ->orWhereHas('profile', function ($profile) use ($like) {
                            $profile->whereRaw("student_id LIKE ? ESCAPE '!'", [$like])
                                ->orWhereRaw("phone LIKE ? ESCAPE '!'", [$like])
                                ->orWhereRaw("position LIKE ? ESCAPE '!'", [$like]);
                        });
                });
            })
            ->when($tab === 'admin', function ($query) {
                // Ruling 2: tab=admin must NOT require a profile
                $query->where('role', '!=', UserRole::Student->value);
            })
            ->when($tab === 'petugas', function ($query) {
                // Ruling 2: petugas requires student role + profile with shift
                $query->where('role', UserRole::Student->value)
                    ->whereHas('profile', fn ($profile) => $profile->whereNotNull('shift'));
            })
            ->when($tab === 'inactive', function ($query) {
                // Ruling 2: inactive requires profile with is_active=false
                $query->whereHas('profile', fn ($profile) => $profile->where('is_active', false));
            })
            ->when($status === 'active' || $status === 'inactive', function ($query) use ($status) {
                // Ruling 2: status filter scoped to profile
                $query->whereHas('profile', fn ($profile) => $profile->where('is_active', $status === 'active'));
            })
            ->when($shift, function ($query) use ($shift) {
                // Ruling 2: shift filter scoped to profile
                $query->whereHas('profile', fn ($profile) => $profile->where('shift', $shift));
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** D8 */
    public function counts(): array
    {
        $thirtyDaysAgo = now()->subDays(30)->format('Y-m-d H:i:s');

        $row = User::query()
            ->toBase()
            ->selectRaw('
                COUNT(*) as total,
                SUM(users.role != ?) as admin,
                SUM(CASE WHEN users.role = ? AND user_profiles.shift IS NOT NULL THEN 1 ELSE 0 END) as petugas,
                SUM(CASE WHEN user_profiles.is_active = false THEN 1 ELSE 0 END) as inactive,
                SUM(CASE WHEN user_profiles.is_active = true AND user_profiles.shift IS NOT NULL THEN 1 ELSE 0 END) as on_duty,
                SUM(CASE WHEN user_profiles.last_login_at >= ? THEN 1 ELSE 0 END) as login_30d
            ', [UserRole::Student->value, UserRole::Student->value, $thirtyDaysAgo])
            ->leftJoin('user_profiles', 'users.id', 'user_profiles.user_id')
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'admin' => (int) ($row->admin ?? 0),
            'petugas' => (int) ($row->petugas ?? 0),
            'inactive' => (int) ($row->inactive ?? 0),
            'on_duty' => (int) ($row->on_duty ?? 0),
            'login_30d' => (int) ($row->login_30d ?? 0),
        ];
    }

    /** D8 */
    public function shiftOptions(): array
    {
        return User::query()
            ->select('user_profiles.shift')
            ->leftJoin('user_profiles', 'users.id', 'user_profiles.user_id')
            ->whereNotNull('user_profiles.shift')
            ->distinct()
            ->orderBy('user_profiles.shift')
            ->pluck('user_profiles.shift')
            ->all();
    }
}
