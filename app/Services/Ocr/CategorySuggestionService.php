<?php

namespace App\Services\Ocr;

use App\Enums\CategoryType;
use App\Models\Category;

/**
 * FR-OCR-13 (Fase 2): Saran kategori pengeluaran deterministik berbasis kata kunci toko, item, uraian, dan teks mentah OCR.
 */
class CategorySuggestionService
{
    /**
     * @var array<int, string>
     */
    private const NAME_STOPWORDS = [
        'dan',
        'atau',
        'lain',
        'lainnya',
        'untuk',
        'biaya',
        'jasa',
        'non',
    ];

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array{category_id: int, category_name: string, score: int, matched_keywords: array<int, string>, confidence: string}>
     */
    public function suggestAll(
        ?string $vendor,
        array $items = [],
        ?string $rawText = null,
        ?string $description = null,
        int $limit = 3,
    ): array {
        $vendorText = mb_strtolower(trim((string) ($vendor ?? '')));
        $descriptionText = mb_strtolower(trim((string) ($description ?? '')));
        $rawLower = mb_strtolower(trim((string) ($rawText ?? '')));

        $itemNames = [];
        foreach ($items as $item) {
            if (is_array($item) && isset($item['name']) && is_string($item['name'])) {
                $name = trim($item['name']);
                if ($name !== '') {
                    $itemNames[] = $name;
                }
            }
        }
        $itemsText = mb_strtolower(implode(' ', $itemNames));

        if ($vendorText === '' && $itemsText === '' && $descriptionText === '' && $rawLower === '') {
            return [];
        }

        $sources = [
            ['text' => $vendorText, 'weight' => 3],
            ['text' => $itemsText, 'weight' => 2],
            ['text' => $descriptionText, 'weight' => 2],
            ['text' => $rawLower, 'weight' => 1],
        ];

        $categories = Category::query()
            ->where('is_active', true)
            ->where('type', CategoryType::Out->value)
            ->orderBy('id')
            ->get(['id', 'name', 'keywords']);

        $scored = [];

        foreach ($categories as $category) {
            $primaryKeywords = $category->keywordList();
            $fallbackTokens = $this->extractFallbackTokens($category->name, $primaryKeywords);

            $score = 0;
            $matchedKeywords = [];

            foreach ($primaryKeywords as $keyword) {
                $keywordScore = $this->scoreKeywordAcrossSources($keyword, $sources);
                if ($keywordScore > 0) {
                    $score += $keywordScore;
                    $matchedKeywords[] = $keyword;
                }
            }

            foreach ($fallbackTokens as $token) {
                foreach ($sources as $source) {
                    if ($source['text'] !== '' && $this->matchesKeyword($source['text'], $token)) {
                        $score += 1;
                        $matchedKeywords[] = $token;
                        break;
                    }
                }
            }

            if ($score <= 0) {
                continue;
            }

            $uniqueMatched = array_values(array_unique($matchedKeywords));

            $scored[] = [
                'category_id' => $category->id,
                'category_name' => $category->name,
                'score' => $score,
                'matched_keywords' => $uniqueMatched,
                'confidence' => $score >= 4 ? 'high' : ($score >= 2 ? 'medium' : 'low'),
            ];
        }

        usort($scored, function (array $a, array $b): int {
            if ($a['score'] !== $b['score']) {
                return $b['score'] <=> $a['score'];
            }

            $matchDiff = count($b['matched_keywords']) <=> count($a['matched_keywords']);
            if ($matchDiff !== 0) {
                return $matchDiff;
            }

            return $a['category_id'] <=> $b['category_id'];
        });

        return array_slice($scored, 0, max(1, $limit));
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{category_id: int, category_name: string, score: int, matched_keywords: array<int, string>, confidence: string}|null
     */
    public function suggestTop(
        ?string $vendor,
        array $items = [],
        ?string $rawText = null,
        ?string $description = null,
    ): ?array {
        $all = $this->suggestAll($vendor, $items, $rawText, $description, 1);

        return $all[0] ?? null;
    }

    /**
     * @param  array<int, array{text: string, weight: int}>  $sources
     */
    private function scoreKeywordAcrossSources(string $keyword, array $sources): int
    {
        $total = 0;

        foreach ($sources as $source) {
            if ($source['text'] !== '' && $this->matchesKeyword($source['text'], $keyword)) {
                $total += $source['weight'];
            }
        }

        return $total;
    }

    private function matchesKeyword(string $haystack, string $keyword): bool
    {
        if (mb_strlen($keyword) <= 3) {
            return preg_match('/(?:^|[^\p{L}\p{N}])'.preg_quote($keyword, '/').'(?:$|[^\p{L}\p{N}])/u', $haystack) === 1;
        }

        return str_contains($haystack, $keyword);
    }

    /**
     * @param  array<int, string>  $primaryKeywords
     * @return array<int, string>
     */
    private function extractFallbackTokens(string $categoryName, array $primaryKeywords): array
    {
        $parts = preg_split('/[\s&\/,.\-]+/u', mb_strtolower($categoryName)) ?: [];
        $tokens = [];

        foreach ($parts as $part) {
            $cleaned = trim($part);
            if (mb_strlen($cleaned) < 3) {
                continue;
            }
            if (in_array($cleaned, self::NAME_STOPWORDS, true)) {
                continue;
            }
            if (in_array($cleaned, $primaryKeywords, true)) {
                continue;
            }
            $tokens[] = $cleaned;
        }

        return array_values(array_unique($tokens));
    }
}
