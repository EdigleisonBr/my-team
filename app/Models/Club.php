<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use Database\Factories\ClubFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

// Time cliente (tenant): página pública, admin e assinatura
class Club extends Model
{
    /** @use HasFactory<ClubFactory> */
    use HasFactory;

    // Datas e suspensão são definidas só pela plataforma (fora do fillable)
    protected $fillable = [
        'responsible_name',
        'responsible_phone',
    ];

    protected function casts(): array
    {
        return [
            'active_until' => 'date',
            'suspended_at' => 'datetime',
            'onboarded_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function competitions(): HasMany
    {
        return $this->hasMany(Competition::class);
    }

    public function athletes(): HasMany
    {
        return $this->hasMany(Athlete::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(FootballMatch::class);
    }

    // RN-C04: ativa quando active_until >= hoje e não está suspensa
    public function isActive(): bool
    {
        return $this->subscriptionStatus()->isActive();
    }

    public function isOnboarded(): bool
    {
        return $this->onboarded_at !== null;
    }

    public function subscriptionStatus(): SubscriptionStatus
    {
        if ($this->suspended_at !== null) {
            return SubscriptionStatus::Suspended;
        }

        $today = today();

        if ($this->active_until->lt($today)) {
            return SubscriptionStatus::Expired;
        }

        return $this->active_until->lte($today->copy()->addDays(SubscriptionStatus::EXPIRING_DAYS))
            ? SubscriptionStatus::Expiring
            : SubscriptionStatus::Active;
    }

    // Dias até o vencimento (0 = vence hoje)
    public function daysUntilExpiration(): int
    {
        return (int) today()->diffInDays($this->active_until, false);
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('suspended_at')->whereDate('active_until', '>=', today());
    }

    // Filtro da lista de clientes da plataforma
    public function scopeWithSubscriptionStatus(Builder $query, SubscriptionStatus $status): void
    {
        $today = today()->toDateString();
        $limit = today()->addDays(SubscriptionStatus::EXPIRING_DAYS)->toDateString();

        match ($status) {
            SubscriptionStatus::Suspended => $query->whereNotNull('suspended_at'),
            SubscriptionStatus::Expired => $query->whereNull('suspended_at')->whereDate('active_until', '<', $today),
            SubscriptionStatus::Expiring => $query->whereNull('suspended_at')->whereDate('active_until', '>=', $today)->whereDate('active_until', '<=', $limit),
            SubscriptionStatus::Active => $query->whereNull('suspended_at')->whereDate('active_until', '>', $limit),
        };
    }

    // RN-S01 a S03: gera um slug válido e livre a partir do nome do time
    public static function generateSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($name), 55, '');
        $base = trim($base, '-');

        if (mb_strlen($base) < 3) {
            $base = trim($base.'-time', '-');
        }

        $slug = $base;
        $suffix = 2;

        while (! static::isSlugAvailable($slug, $ignoreId)) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    public static function isSlugAvailable(string $slug, ?int $ignoreId = null): bool
    {
        if (in_array($slug, config('meutime.reserved_slugs'), true)) {
            return false;
        }

        return ! static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }
}
