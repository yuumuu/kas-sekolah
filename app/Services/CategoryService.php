<?php

namespace App\Services;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FR-MST-02 & BR-07: Pengelolaan kategori pemasukan/pengeluaran.
 */
class CategoryService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array{name: string, type: string, parent_id?: int|null, keywords?: string|null, is_active?: bool}  $data
     */
    public function create(array $data, User $actor, ?string $ip = null): Category
    {
        $type = CategoryType::from($data['type']);
        $this->ensureValidParent($data['parent_id'] ?? null, $type, null);
        $keywords = $this->normalizeKeywords($data['keywords'] ?? null);

        return DB::transaction(function () use ($data, $type, $keywords, $actor, $ip): Category {
            $category = Category::query()->create([
                'name' => $data['name'],
                'type' => $type,
                'parent_id' => $data['parent_id'] ?? null,
                'keywords' => $keywords,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $category,
                action: 'category.created',
                newValues: [
                    'name' => $category->name,
                    'type' => $category->type->value,
                    'parent_id' => $category->parent_id,
                    'keywords' => $category->keywords,
                    'is_active' => $category->is_active,
                ],
                ip: $ip,
            );

            return $category;
        });
    }

    /**
     * @param  array{name: string, type: string, parent_id?: int|null, keywords?: string|null, is_active: bool}  $data
     */
    public function update(Category $category, array $data, User $actor, ?string $ip = null): Category
    {
        $newType = CategoryType::from($data['type']);

        if ($newType !== $category->type && $category->isUsed()) {
            throw ValidationException::withMessages([
                'type' => 'Tipe kategori yang sudah dipakai transaksi tidak dapat diubah.',
            ]);
        }

        $this->ensureValidParent($data['parent_id'] ?? null, $newType, $category->id);
        $keywords = array_key_exists('keywords', $data)
            ? $this->normalizeKeywords($data['keywords'])
            : $category->keywords;

        return DB::transaction(function () use ($category, $data, $newType, $keywords, $actor, $ip): Category {
            $oldValues = [
                'name' => $category->name,
                'type' => $category->type->value,
                'parent_id' => $category->parent_id,
                'keywords' => $category->keywords,
                'is_active' => $category->is_active,
            ];

            $category->update([
                'name' => $data['name'],
                'type' => $newType,
                'parent_id' => $data['parent_id'] ?? null,
                'keywords' => $keywords,
                'is_active' => (bool) $data['is_active'],
            ]);

            $this->auditService->record(
                actor: $actor,
                entity: $category,
                action: 'category.updated',
                oldValues: $oldValues,
                newValues: [
                    'name' => $category->name,
                    'type' => $category->type->value,
                    'parent_id' => $category->parent_id,
                    'keywords' => $category->keywords,
                    'is_active' => $category->is_active,
                ],
                ip: $ip,
            );

            return $category;
        });
    }

    public function toggleActive(Category $category, User $actor, ?string $ip = null): Category
    {
        return DB::transaction(function () use ($category, $actor, $ip): Category {
            $oldActive = $category->is_active;
            $newActive = ! $oldActive;

            $category->update(['is_active' => $newActive]);

            $this->auditService->record(
                actor: $actor,
                entity: $category,
                action: 'category.updated',
                oldValues: ['is_active' => $oldActive],
                newValues: ['is_active' => $newActive],
                ip: $ip,
            );

            return $category;
        });
    }

    public function delete(Category $category, User $actor, ?string $ip = null): void
    {
        // BR-07: Kategori terpakai hanya boleh dinonaktifkan.
        if ($category->isUsed()) {
            throw ValidationException::withMessages([
                'category' => 'Kategori yang sudah dipakai tidak dapat dihapus. Silakan nonaktifkan saja.',
            ]);
        }

        $this->auditService->record(
            actor: $actor,
            entity: $category,
            action: 'category.deleted',
            oldValues: [
                'name' => $category->name,
                'type' => $category->type->value,
            ],
            ip: $ip,
        );

        $category->delete();
    }

    private function normalizeKeywords(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $tokens = preg_split('/[,\r\n]+/u', $raw) ?: [];
        $unique = [];

        foreach ($tokens as $token) {
            $cleaned = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $token)));
            if ($cleaned === '' || in_array($cleaned, $unique, true)) {
                continue;
            }
            $unique[] = $cleaned;
        }

        return $unique === [] ? null : implode(', ', $unique);
    }

    private function ensureValidParent(?int $parentId, CategoryType $type, ?int $selfId): void
    {
        if ($parentId === null) {
            return;
        }

        if ($selfId !== null && $parentId === $selfId) {
            throw ValidationException::withMessages([
                'parent_id' => 'Kategori tidak dapat menjadi induk dari dirinya sendiri.',
            ]);
        }

        $parent = Category::query()->find($parentId);
        if ($parent === null || $parent->type !== $type) {
            throw ValidationException::withMessages([
                'parent_id' => 'Kategori induk harus memiliki tipe yang sama.',
            ]);
        }
    }
}
