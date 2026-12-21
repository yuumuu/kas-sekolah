import type { CategoryOption, CategorySuggestion, OcrLineItem } from '@/types';

const NAME_STOPWORDS = new Set(['dan', 'atau', 'lain', 'lainnya', 'untuk', 'biaya', 'jasa', 'non']);

function escapeRegex(value: string): string {
    return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function matchesKeyword(haystack: string, keyword: string): boolean {
    if (!haystack || !keyword) return false;
    if (keyword.length <= 3) {
        const pattern = new RegExp(`(?:^|[^\\p{L}\\p{N}])${escapeRegex(keyword)}(?:$|[^\\p{L}\\p{N}])`, 'u');
        return pattern.test(haystack);
    }
    return haystack.includes(keyword);
}

function parseKeywords(raw?: string | null): string[] {
    if (!raw || raw.trim() === '') return [];
    const seen = new Set<string>();
    const list: string[] = [];
    for (const token of raw.split(/[,\r\n]+/)) {
        const normalized = token.replace(/\s+/g, ' ').trim().toLowerCase();
        if (normalized.length >= 2 && !seen.has(normalized)) {
            seen.add(normalized);
            list.push(normalized);
        }
    }
    return list;
}

function extractFallbackTokens(categoryName: string, primaryKeywords: string[]): string[] {
    const primarySet = new Set(primaryKeywords);
    const seen = new Set<string>();
    const tokens: string[] = [];
    for (const raw of categoryName.toLowerCase().split(/[\s&/,.-]+/u)) {
        const cleaned = raw.trim();
        if (cleaned.length < 3 || NAME_STOPWORDS.has(cleaned) || primarySet.has(cleaned) || seen.has(cleaned)) {
            continue;
        }
        seen.add(cleaned);
        tokens.push(cleaned);
    }
    return tokens;
}

export interface SuggestCategoryInput {
    vendor?: string | null;
    items?: OcrLineItem[];
    rawText?: string | null;
    description?: string | null;
}

/**
 * FR-OCR-13: Saran kategori sisi klien dengan bobot & batas kata identik dengan CategorySuggestionService.
 */
export function suggestCategoriesFromText(
    categories: CategoryOption[],
    input: SuggestCategoryInput,
    limit = 3,
): CategorySuggestion[] {
    const vendorText = (input.vendor ?? '').trim().toLowerCase();
    const descriptionText = (input.description ?? '').trim().toLowerCase();
    const rawLower = (input.rawText ?? '').trim().toLowerCase();
    const itemsText = (input.items ?? [])
        .map((item) => (item?.name ?? '').trim())
        .filter((name) => name.length > 0)
        .join(' ')
        .toLowerCase();

    if (!vendorText && !itemsText && !descriptionText && !rawLower) {
        return [];
    }

    const sources = [
        { text: vendorText, weight: 3 },
        { text: itemsText, weight: 2 },
        { text: descriptionText, weight: 2 },
        { text: rawLower, weight: 1 },
    ];

    const scored: CategorySuggestion[] = [];

    for (const category of categories) {
        if (!category.is_active || category.type !== 'out') {
            continue;
        }

        const primaryKeywords = parseKeywords(category.keywords);
        const fallbackTokens = extractFallbackTokens(category.name, primaryKeywords);

        let score = 0;
        const matchedSet = new Set<string>();

        for (const keyword of primaryKeywords) {
            let keywordScore = 0;
            for (const source of sources) {
                if (source.text && matchesKeyword(source.text, keyword)) {
                    keywordScore += source.weight;
                }
            }
            if (keywordScore > 0) {
                score += keywordScore;
                matchedSet.add(keyword);
            }
        }

        for (const token of fallbackTokens) {
            for (const source of sources) {
                if (source.text && matchesKeyword(source.text, token)) {
                    score += 1;
                    matchedSet.add(token);
                    break;
                }
            }
        }

        if (score <= 0) {
            continue;
        }

        scored.push({
            category_id: category.id,
            category_name: category.name,
            score,
            matched_keywords: Array.from(matchedSet),
            confidence: score >= 4 ? 'high' : score >= 2 ? 'medium' : 'low',
        });
    }

    scored.sort((a, b) => {
        if (a.score !== b.score) return b.score - a.score;
        if (a.matched_keywords.length !== b.matched_keywords.length) {
            return b.matched_keywords.length - a.matched_keywords.length;
        }
        return a.category_id - b.category_id;
    });

    return scored.slice(0, Math.max(1, limit));
}
