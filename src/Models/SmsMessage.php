<?php

namespace TookanTech\Chapaar\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use TookanTech\Chapaar\Enums\Drivers;

/**
 * @property Drivers $driver
 * @property string|null $template_name
 * @property array<int|string, mixed>|null $tokens
 * @property string $receptor
 * @property int|null $status
 * @property array<int|string, mixed>|null $response
 */
class SmsMessage extends Model
{
    protected $fillable = [
        'driver',
        'template_name',
        'tokens',
        'receptor',
        'status',
        'response',
    ];

    protected $casts = [
        'driver' => Drivers::class,
        'tokens' => 'array',
        'response' => 'array',
        'status' => 'integer',
    ];

    public function getTable(): string
    {
        return (string) config('chapaar.logging.table_name');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOlderThan(Builder $query, CarbonInterface $date): Builder
    {
        return $query->where('created_at', '<', $date);
    }
}
