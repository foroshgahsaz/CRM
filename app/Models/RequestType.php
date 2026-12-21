<?php

namespace App\Models;

use Database\Factories\RequestTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'is_active', 'sort_order'])]
class RequestType extends Model
{
    /** @use HasFactory<RequestTypeFactory> */
    use HasFactory;

    public const CALLBACK_SLUG = 'callback';

    public static function ensureCallback(): self
    {
        return self::query()->firstOrCreate(
            ['slug' => self::CALLBACK_SLUG],
            [
                'name' => 'درخواست تماس کارشناس',
                'description' => 'ثبت از سایت با موبایل و نام؛ کارشناس تماس می‌گیرد.',
                'is_active' => true,
                'sort_order' => 0,
            ],
        );
    }

    public function fields(): HasMany
    {
        return $this->hasMany(RequestField::class)->orderBy('sort_order')->orderBy('id');
    }

    public function activeFields(): HasMany
    {
        return $this->fields()->where('is_active', true);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    /**
     * @param  Builder<RequestType>  $query
     * @return Builder<RequestType>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
