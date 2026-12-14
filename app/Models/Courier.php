<?php

namespace App\Models;

use App\Enums\VehicleType;
use Database\Factories\CourierFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Courier extends Model
{
    /** @use HasFactory<CourierFactory> */
    use HasFactory;

    public const MIN_LEVEL = 1;

    public const MAX_LEVEL = 5;

    public const DEFAULT_PER_PAGE = 15;

    public const MAX_PER_PAGE = 100;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'courier_code',
        'name',
        'email',
        'phone',
        'level',
        'vehicle_type',
        'license_plate',
        'address',
        'is_active',
        'registered_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'vehicle_type' => VehicleType::class,
            'is_active' => 'boolean',
            'registered_at' => 'datetime',
        ];
    }

    /**
     * Multi-keyword case-insensitive search on courier name.
     * Example: "?search=budi+agung" matches "Budiono Hadi Agung".
     */
    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if (blank($search)) {
            return $query;
        }

        $keywords = preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);

        if ($keywords === false || $keywords === []) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($keywords): void {
            foreach ($keywords as $keyword) {
                $builder->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($keyword).'%']);
            }
        });
    }

    /**
     * Filter couriers by one or more levels (e.g. "2,3" or [2, 3]).
     *
     * @param  string|array<int, int|string>|null  $level
     */
    public function scopeFilterLevel(Builder $query, string|array|null $level): Builder
    {
        if (blank($level)) {
            return $query;
        }

        $rawLevels = is_array($level) ? $level : explode(',', $level);

        $levels = collect($rawLevels)
            ->map(static fn (int|string $item): int|false => filter_var(trim((string) $item), FILTER_VALIDATE_INT))
            ->filter(static fn (int|false $item): bool => $item !== false && $item >= self::MIN_LEVEL && $item <= self::MAX_LEVEL)
            ->unique()
            ->values()
            ->all();

        if ($levels === []) {
            return $query;
        }

        return $query->whereIn('level', $levels);
    }

    /**
     * Sort couriers safely using a strict column whitelist.
     * Defaults to "name ASC". Can be overridden with "registered_at" / "created_at".
     */
    public function scopeSortBy(Builder $query, ?string $sortBy, ?string $sortDir = 'asc'): Builder
    {
        $allowedColumns = [
            'name' => 'name',
            'registered_at' => 'registered_at',
            'created_at' => 'created_at',
        ];

        $column = $allowedColumns[$sortBy ?? 'name'] ?? 'name';
        $direction = strtolower($sortDir ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($column, $direction);
    }
}
