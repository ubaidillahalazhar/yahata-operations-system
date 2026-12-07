<?php

namespace App\Models;

use App\Enums\AccessEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property AccessEvent $event
 * @property int|null $user_id
 * @property string|null $nik
 * @property int|null $module_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $note
 * @property Carbon $created_at
 */
class AccessLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'event',
        'user_id',
        'nik',
        'module_id',
        'ip_address',
        'user_agent',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'event' => AccessEvent::class,
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /**
     * Catat satu kejadian. Gagal mencatat tidak boleh menggagalkan login / buka modul.
     */
    public static function record(
        AccessEvent $event,
        Request $request,
        ?User $user = null,
        ?Module $module = null,
        ?string $nik = null,
        ?string $note = null,
    ): void {
        rescue(fn () => self::query()->create([
            'event' => $event,
            'user_id' => $user?->id,
            'nik' => $nik ?? $user?->nik,
            'module_id' => $module?->id,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255) ?: null,
            'note' => $note !== null ? mb_substr($note, 0, 255) : null,
        ]), report: true);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['event'] ?? null, fn (Builder $q, string $event) => $q->where('event', $event))
            ->when($filters['module'] ?? null, fn (Builder $q, string $code) => $q->whereHas('module', fn (Builder $m) => $m->where('code', $code)))
            ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->where('created_at', '>=', Carbon::parse($date)->startOfDay()))
            ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->where('created_at', '<=', Carbon::parse($date)->endOfDay()))
            ->when($filters['search'] ?? null, function (Builder $q, string $search): void {
                $like = '%'.mb_strtolower($search).'%';
                $q->where(fn (Builder $w) => $w
                    ->whereRaw('LOWER(nik) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(ip_address) LIKE ?', [$like])
                    ->orWhereHas('user', fn (Builder $u) => $u->whereRaw('LOWER(name) LIKE ?', [$like])));
            });
    }
}
