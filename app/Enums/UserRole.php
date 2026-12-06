<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Secretary = 'secretary';
    case Treasurer = 'treasurer';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::Secretary => 'Sekretaris',
            self::Treasurer => 'Bendahara',
            self::Student => 'Mahasiswa',
        };
    }

    public function canAccessAdmin(): bool
    {
        return $this !== self::Student;
    }

    public function canManageOperations(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Admin, self::Secretary], true);
    }

    public function canManageFinance(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Treasurer], true);
    }

    public function canViewFinance(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Secretary, self::Treasurer], true);
    }

    public function canManageUsers(): bool
    {
        return $this === self::SuperAdmin;
    }
}
