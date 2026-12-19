<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['full_name', 'mobile', 'mobile_verified_at'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    public function panelUser(): HasOne
    {
        return $this->hasOne(User::class, 'mobile', 'mobile');
    }

    /**
     * Longest non-empty name wins so shop suffixes are not overwritten
     * by a later short submission.
     */
    public static function preferComplete(?string ...$names): string
    {
        return collect($names)
            ->map(fn (?string $name): string => trim((string) $name))
            ->filter()
            ->sortByDesc(fn (string $name): int => mb_strlen($name))
            ->unique()
            ->first() ?? '';
    }

    public function displayName(): string
    {
        return self::preferComplete($this->full_name, $this->panelUser?->name);
    }

    public static function syncNameFromStaff(User $user): void
    {
        if (! filled($user->mobile) || ! filled($user->name)) {
            return;
        }

        $customer = self::query()->where('mobile', $user->mobile)->first();

        if ($customer === null) {
            return;
        }

        $complete = self::preferComplete($customer->full_name, $user->name);

        if ($complete !== $customer->full_name) {
            $customer->forceFill(['full_name' => $complete])->save();
        }
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mobile_verified_at' => 'datetime',
        ];
    }
}
