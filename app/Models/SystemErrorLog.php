<?php

namespace App\Models;

use Database\Factories\SystemErrorLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemErrorLog extends Model
{
    /** @use HasFactory<SystemErrorLogFactory> */
    use HasFactory;

    protected $fillable = [
        'level',
        'source',
        'message',
        'exception_class',
        'file',
        'line',
        'url',
        'http_method',
        'user_id',
        'context',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'context' => 'array',
            'line' => 'integer',
        ];
    }

    /**
     * @param  Builder<SystemErrorLog>  $query
     * @return Builder<SystemErrorLog>
     */
    public function scopeWithinRetention(Builder $query): Builder
    {
        return $query->where('created_at', '>=', now()->subDay());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
