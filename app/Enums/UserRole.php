<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Technician = 'technician';

    public function canManageWork(): bool
    {
        return $this === self::Admin || $this === self::Manager;
    }
}
