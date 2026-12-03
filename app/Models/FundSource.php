<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FundSource extends Model
{
    /** @use HasFactory<\Database\Factories\FundSourceFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * BR-07: Sumber dana yang sudah dipakai transaksi tidak boleh dihapus.
     */
    public function isUsed(): bool
    {
        return $this->transactions()->exists();
    }
}
