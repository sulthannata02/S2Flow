<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetLimit extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'wallet_id',
        'category_id',
        'month',
        'limit_amount',
        'spent_amount',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'limit_amount' => 'decimal:2',
            'spent_amount' => 'decimal:2',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function usagePercentage(): float
    {
        $limit = (float) $this->limit_amount;
        if ($limit <= 0) {
            return 0.0;
        }

        return round(((float) $this->spent_amount / $limit) * 100, 1);
    }

    public function remainingAmount(): float
    {
        return round(max(0, (float) $this->limit_amount - (float) $this->spent_amount), 2);
    }

    public function isWarning(): bool
    {
        $pct = $this->usagePercentage();

        return $pct >= 80.0 && $pct < 100.0;
    }

    public function isExceeded(): bool
    {
        return $this->usagePercentage() >= 100.0;
    }

    public function statusLevel(): string
    {
        $pct = $this->usagePercentage();
        if ($pct >= 100.0) {
            return 'exceeded';
        }
        if ($pct >= 80.0) {
            return 'warning';
        }

        return 'safe';
    }
}
