<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'currency',
        'balance',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'wallet_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function owners(): BelongsToMany
    {
        return $this->users()->wherePivot('role', 'owner');
    }

    public function members(): BelongsToMany
    {
        return $this->users()->wherePivot('role', 'member');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function budgetLimits(): HasMany
    {
        return $this->hasMany(BudgetLimit::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function roleFor(User $user): ?string
    {
        if ($this->relationLoaded('users')) {
            $matched = $this->users->firstWhere('id', $user->id);

            return $matched?->pivot?->role;
        }

        $member = $this->users()
            ->where('users.id', $user->id)
            ->first();

        return $member?->pivot?->role;
    }

    public static function formatCurrency(float|string $amount, string $currency = 'IDR'): string
    {
        $numeric = (float) $amount;

        return match (strtoupper($currency)) {
            'IDR' => 'Rp '.number_format($numeric, 0, ',', '.'),
            'USD' => '$'.number_format($numeric, 2, '.', ','),
            'EUR' => '€'.number_format($numeric, 2, '.', ','),
            'SGD' => 'S$'.number_format($numeric, 2, '.', ','),
            default => strtoupper($currency).' '.number_format($numeric, 2, '.', ','),
        };
    }

    public function formatAmount(float|string $amount): string
    {
        return self::formatCurrency($amount, $this->currency);
    }
}
