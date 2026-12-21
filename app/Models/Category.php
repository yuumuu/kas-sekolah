<?php

namespace App\Models;

use App\Enums\CategoryType;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'parent_id',
        'keywords',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => CategoryType::class,
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * FR-OCR-13: Daftar kata kunci lowercase unik untuk saran kategori otomatis.
     *
     * @return array<int, string>
     */
    public function keywordList(): array
    {
        if (! is_string($this->keywords) || trim($this->keywords) === '') {
            return [];
        }

        $tokens = preg_split('/[,\r\n]+/u', $this->keywords) ?: [];
        $result = [];

        foreach ($tokens as $token) {
            $normalized = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $token)));
            if (mb_strlen($normalized) >= 2 && ! in_array($normalized, $result, true)) {
                $result[] = $normalized;
            }
        }

        return $result;
    }

    /**
     * BR-07: Kategori yang sudah dipakai transaksi (atau punya sub-kategori) tidak boleh dihapus.
     */
    public function isUsed(): bool
    {
        return $this->transactions()->exists() || $this->children()->exists();
    }
}
