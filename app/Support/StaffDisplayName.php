<?php

namespace App\Support;

use App\Models\User;

class StaffDisplayName
{
    /**
     * نام نمایشی همکار برای بینندهٔ فعلی.
     *
     * نماینده فقط اسم خودش را می‌بیند؛ بقیه با نقش عمومی جایگزین می‌شوند
     * (کارشناس، ناظر، مدیر عملیاتی، …). مدیر و ناظر نام واقعی را می‌بینند.
     */
    public static function for(?User $subject, ?User $viewer = null, ?string $fallback = null): string
    {
        $viewer ??= auth()->user();

        if ($subject === null) {
            return $fallback ?? '—';
        }

        if ($viewer === null || self::viewerMaySeeStaffNames($viewer) || $viewer->is($subject)) {
            return $subject->name !== '' ? $subject->name : ($fallback ?? '—');
        }

        return self::roleLabelFor($subject);
    }

    public static function initial(?User $subject, ?User $viewer = null, string $fallback = '?'): string
    {
        $label = self::for($subject, $viewer, $fallback);

        return mb_substr($label, 0, 1) ?: $fallback;
    }

    public static function viewerMaySeeStaffNames(?User $viewer): bool
    {
        if ($viewer === null) {
            return false;
        }

        return $viewer->can('requests.view_sensitive') || $viewer->can('users.view');
    }

    public static function roleLabelFor(User $user): string
    {
        return match (true) {
            $user->hasRole('auditor') => 'ناظر',
            $user->hasRole('expert') => 'کارشناس',
            $user->hasRole('warehouse_manager') => 'مدیر انبار',
            $user->hasRole('system_administrator') => 'مدیر عملیاتی',
            $user->hasRole('super_admin') => 'مدیر سامانه',
            $user->hasRole('representative') => 'نماینده',
            default => 'کارشناس',
        };
    }
}
