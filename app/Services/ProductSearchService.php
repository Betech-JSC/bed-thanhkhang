<?php

namespace App\Services;

use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class ProductSearchService
{
    public const CACHE_KEY = 'product_search_corpus_v1';
    public const CACHE_TTL = 3600;

    /**
     * Explicit Vietnamese diacritic fallback map (covers cases where intl Normalizer
     * is unavailable and always guarantees đ/Đ -> d folding).
     */
    private const VIETNAMESE_MAP = [
        'à' => 'a', 'á' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
        'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
        'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
        'è' => 'e', 'é' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
        'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
        'ì' => 'i', 'í' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
        'ò' => 'o', 'ó' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
        'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
        'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
        'ù' => 'u', 'ú' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
        'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
        'ỳ' => 'y', 'ý' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
        'đ' => 'd', 'Đ' => 'd',
    ];

    /**
     * Clear the cached normalized product search corpus.
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Search active products and return ranked product IDs, total count, and hydrated top-N products.
     *
     * @return array{total: int, ids: array<int, int>, products: Collection<int, Product>}
     */
    public function search(string $keyword, string $locale = 'vi', int $limit = 8): array
    {
        $limit = max(1, min(50, $limit));
        $trimmed = trim($keyword);

        if ($trimmed === '') {
            $baseQuery = Product::query()->active();
            $total = (clone $baseQuery)->count();
            $products = (clone $baseQuery)
                ->with(['categories', 'translations'])
                ->orderByDesc('is_featured')
                ->ordered()
                ->take($limit)
                ->get();

            return [
                'total' => $total,
                'ids' => $products->pluck('id')->map(static fn($id) => (int) $id)->values()->all(),
                'products' => $products,
            ];
        }

        $matchedIds = $this->matchingIds($trimmed, $locale);
        $total = count($matchedIds);

        if ($total === 0) {
            return [
                'total' => 0,
                'ids' => [],
                'products' => collect(),
            ];
        }

        $topIds = array_slice($matchedIds, 0, $limit);
        $hydrated = Product::query()
            ->active()
            ->whereIn('id', $topIds)
            ->with(['categories', 'translations'])
            ->get()
            ->keyBy('id');

        $orderedProducts = collect($topIds)
            ->map(static fn(int $id) => $hydrated->get($id))
            ->filter()
            ->values();

        return [
            'total' => $total,
            'ids' => $matchedIds,
            'products' => $orderedProducts,
        ];
    }

    /**
     * Return all matching active product IDs in descending relevance order.
     *
     * @return array<int, int>
     */
    public function matchingIds(string $keyword, string $locale = 'vi'): array
    {
        $parsed = $this->parseQuery($keyword);
        if (empty($parsed['tokens']) && $parsed['compact'] === '') {
            return [];
        }

        $corpus = $this->getCorpus();
        if (empty($corpus)) {
            return [];
        }

        $scored = [];
        foreach ($corpus as $entry) {
            $score = $this->scoreEntry($entry, $parsed);
            if ($score > 0) {
                $scored[] = [
                    'id' => $entry['id'],
                    'score' => $score,
                    'is_featured' => $entry['is_featured'],
                    'position' => $entry['position'],
                ];
            }
        }

        usort($scored, static function (array $a, array $b): int {
            if ($b['score'] !== $a['score']) {
                return $b['score'] <=> $a['score'];
            }
            if ($b['is_featured'] !== $a['is_featured']) {
                return $b['is_featured'] <=> $a['is_featured'];
            }
            $posA = ($a['position'] === null || $a['position'] === 0) ? PHP_INT_MAX : $a['position'];
            $posB = ($b['position'] === null || $b['position'] === 0) ? PHP_INT_MAX : $b['position'];
            if ($posA !== $posB) {
                return $posA <=> $posB;
            }
            return $b['id'] <=> $a['id'];
        });

        return array_values(array_map(static fn(array $row): int => $row['id'], $scored));
    }

    /**
     * Normalize free text: HTML-decode/strip, lowercase, Vietnamese diacritic fold (incl. đ->d),
     * decimal comma->dot, diameter symbols stripped, unambiguous SI units separated from numbers,
     * trailing decimal zeros canonicalized.
     */
    public function normalizeText(?string $text): string
    {
        if (!is_string($text) || trim($text) === '') {
            return '';
        }

        $str = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $str = str_replace(["\u{00A0}", "\u{200B}", "\u{FEFF}"], ' ', $str);
        $str = mb_strtolower($str, 'UTF-8');

        // Explicit đ/Đ mapping before and after NFD decomposition
        $str = strtr($str, self::VIETNAMESE_MAP);
        if (class_exists(\Normalizer::class)) {
            $decomposed = \Normalizer::normalize($str, \Normalizer::FORM_D);
            if (is_string($decomposed)) {
                $str = preg_replace('/\p{Mn}+/u', '', $decomposed) ?? $str;
            }
        }
        $str = strtr($str, self::VIETNAMESE_MAP);

        // Strip diameter symbols (Ø, ø, Φ, φ, ⌀) when attached to or preceding numbers
        $str = preg_replace('/[øφ⌀]\s*(?=\d)/u', ' ', $str) ?? $str;
        $str = str_replace(['ø', 'φ', '⌀'], ' ', $str);

        // Decimal comma between digits -> dot (133,33 -> 133.33)
        $str = preg_replace('/(?<=\d),(?=\d)/u', '.', $str) ?? $str;

        // Separate unambiguous SI units attached directly to numbers (70mm -> 70 mm, 180kN -> 180 kn)
        // NOTE: Do NOT split single letters like 'a'/'b' so ANSI codes (20A, 16B) stay intact.
        $str = preg_replace('/(?<=\d)(mm|cm|kn|kg|kw|hz|rpm)(?=$|[^a-z0-9])/u', ' $1', $str) ?? $str;

        // Replace punctuation/dashes/slashes with spaces, keeping decimal dots between digits
        $str = preg_replace('/(?<!\d)\.(?!\d)|(?<!\d)\.(?=\d)|(?<=\d)\.(?!\d)|[^a-z0-9.]+/u', ' ', $str) ?? $str;

        // Canonicalize trailing zeros in decimal numbers (12.70 -> 12.7, 70.0 -> 70)
        $str = preg_replace_callback('/\b(\d+\.\d+)\b/u', function (array $m): string {
            return $this->canonicalNumeric($m[1]);
        }, $str) ?? $str;

        $str = preg_replace('/\s+/u', ' ', $str) ?? $str;

        return trim($str);
    }

    /**
     * Canonicalize decimal number strings by trimming insignificant trailing zeros (12.70 -> 12.7, 70.0 -> 70).
     */
    public function canonicalNumeric(string $value): string
    {
        if (!str_contains($value, '.')) {
            return $value;
        }
        $trimmed = rtrim(rtrim($value, '0'), '.');
        return $trimmed !== '' ? $trimmed : '0';
    }

    /**
     * Build compact alphanumeric form (LT40-1 / LT 40 1 / LT401 -> lt401).
     */
    public function toCompactCode(?string $text): string
    {
        $norm = $this->normalizeText($text);
        if ($norm === '') {
            return '';
        }
        return preg_replace('/[^a-z0-9]+/u', '', $norm) ?? '';
    }

    /**
     * Split letter-digit boundaries in technical codes (LT40-1 -> "lt 40 1", 40SR -> "40 sr", 20A-2F -> "20 a 2 f").
     */
    public function splitCodeAlphaNum(?string $text): string
    {
        $norm = $this->normalizeText($text);
        if ($norm === '') {
            return '';
        }
        $split = preg_replace('/(?<=[a-z])(?=\d)|(?<=\d)(?=[a-z])/u', ' ', $norm) ?? $norm;
        $split = preg_replace('/\s+/u', ' ', $split) ?? $split;
        return trim($split);
    }

    /**
     * Parse and normalize a raw user search query into structured tokens and code forms.
     *
     * @return array{
     *     normalized: string,
     *     compact: string,
     *     tokens: array<int, array{value: string, is_numeric: bool, is_code_like: bool, diameter_prefixed: bool}>,
     *     code_runs: array<int, string>,
     *     phrase_tokens: array<int, string>
     * }
     */
    protected function parseQuery(string $raw): array
    {
        // Track whether user explicitly prefixed numbers with diameter symbols (Ø70, Φ80)
        $diameterNumbers = [];
        if (preg_match_all('/[ØøΦφ⌀]\s*(\d+(?:[.,]\d+)?)/u', $raw, $dMatches)) {
            foreach ($dMatches[1] as $num) {
                $diameterNumbers[$this->canonicalNumeric(str_replace(',', '.', $num))] = true;
            }
        }

        $normalized = $this->normalizeText($raw);
        $rawParts = $normalized !== '' ? array_values(array_filter(explode(' ', $normalized), static fn(string $t): bool => $t !== '')) : [];

        // Deduplicate while preserving order
        $tokens = [];
        $seen = [];
        foreach ($rawParts as $part) {
            if (isset($seen[$part])) {
                continue;
            }
            $seen[$part] = true;
            $isNumeric = (bool) preg_match('/^\d+(?:\.\d+)?$/', $part);
            $isCodeLike = !$isNumeric && (bool) preg_match('/^(?:[a-z]+\d+|\d+[a-z]+)[a-z0-9.]*$/', $part);
            $tokens[] = [
                'value' => $part,
                'is_numeric' => $isNumeric,
                'is_code_like' => $isCodeLike,
                'diameter_prefixed' => isset($diameterNumbers[$part]),
            ];
        }

        // Build contiguous short alphanumeric code-run candidates (e.g. "xich lt 40 1" -> "lt401", "lt 40" -> "lt40")
        $codeRuns = [];
        $partCount = count($rawParts);
        if ($partCount >= 2 && $partCount <= 5) {
            // Check contiguous sub-runs containing at least one digit token
            for ($start = 0; $start < $partCount; $start++) {
                $buf = '';
                $hasDigit = false;
                $hasLetter = false;
                for ($end = $start; $end < min($partCount, $start + 4); $end++) {
                    $p = $rawParts[$end];
                    // Stop extending code runs over long Vietnamese words (>4 letters with no digits)
                    if (preg_match('/^[a-z]{5,}$/', $p)) {
                        break;
                    }
                    $buf .= str_replace('.', '', $p);
                    if (preg_match('/\d/', $p)) {
                        $hasDigit = true;
                    }
                    if (preg_match('/[a-z]/', $p)) {
                        $hasLetter = true;
                    }
                    if ($end > $start && $hasDigit && $hasLetter && strlen($buf) >= 3) {
                        $codeRuns[$buf] = true;
                    }
                }
            }
        }

        $compact = preg_replace('/[^a-z0-9]+/u', '', $normalized) ?? '';

        return [
            'normalized' => $normalized,
            'compact' => $compact,
            'tokens' => $tokens,
            'code_runs' => array_keys($codeRuns),
            'phrase_tokens' => $rawParts,
        ];
    }

    /**
     * Score one indexed product entry against the parsed query. Returns 0 if not matched.
     */
    protected function scoreEntry(array $entry, array $parsed): int
    {
        $tokens = $parsed['tokens'];
        $compactQuery = $parsed['compact'];

        // 1. Direct full-query match on compact SKU (handles LT40-1, LT 40 1, LT401, 40-SR, 40SR, 20A-2F, 20A2F)
        if ($compactQuery !== '' && !empty($entry['sku_compacts'])) {
            foreach ($entry['sku_compacts'] as $skuCompact) {
                if ($skuCompact === '') {
                    continue;
                }
                if ($skuCompact === $compactQuery) {
                    return 1000;
                }
                // Prefix match on compact SKU (only if query is >= 2 chars and not pure single digit)
                if (
                    strlen($compactQuery) >= 2
                    && !(count($tokens) === 1 && $tokens[0]['is_numeric'] && strlen($compactQuery) < 2)
                    && str_starts_with($skuCompact, $compactQuery)
                    && !($tokens[0]['is_numeric'] ?? false)
                ) {
                    return 850;
                }
            }
        }

        if (empty($tokens)) {
            return 0;
        }

        // Check if a contiguous code run in a mixed query (e.g. "xich lt 40 1") matches a compact SKU
        $matchedCodeRunParts = [];
        $codeRunBonus = 0;
        if (!empty($parsed['code_runs']) && !empty($entry['sku_compacts'])) {
            foreach ($parsed['code_runs'] as $run) {
                foreach ($entry['sku_compacts'] as $skuCompact) {
                    if ($skuCompact !== '' && ($skuCompact === $run || str_starts_with($skuCompact, $run))) {
                        $codeRunBonus = max($codeRunBonus, $skuCompact === $run ? 500 : 320);
                        // Mark constituent tokens covered by this code run
                        foreach ($tokens as $idx => $tok) {
                            if (str_contains($run, str_replace('.', '', $tok['value']))) {
                                $matchedCodeRunParts[$idx] = true;
                            }
                        }
                    }
                }
            }
        }

        // 2. Multi-token AND evaluation across all 6 weighted buckets
        $bucketWeights = [
            'sku' => 140,
            'title' => 100,
            'category' => 80,
            'industry' => 85,
            'specs' => 65,
            'description' => 35,
        ];

        $totalScore = $codeRunBonus;

        foreach ($tokens as $idx => $token) {
            $bestTokenScore = 0;

            foreach ($bucketWeights as $bucketName => $weight) {
                $bucket = $entry['buckets'][$bucketName] ?? null;
                if (!$bucket || $bucket['text'] === '') {
                    continue;
                }

                $matchQuality = $this->matchTokenInBucket($token, $bucket, $bucketName === 'sku');
                if ($matchQuality > 0) {
                    $candidateScore = (int) round($weight * $matchQuality);
                    if ($candidateScore > $bestTokenScore) {
                        $bestTokenScore = $candidateScore;
                    }
                }
            }

            // If token was covered by an exact/prefix compact SKU code run (e.g. "lt", "40", "1" -> "lt401")
            if ($bestTokenScore === 0 && isset($matchedCodeRunParts[$idx])) {
                $bestTokenScore = 120;
            }

            // Strict AND semantics: every token must match somewhere in the product
            if ($bestTokenScore === 0) {
                return 0;
            }

            $totalScore += $bestTokenScore;
        }

        // 3. Phrase & bucket coherence bonuses
        $normQuery = $parsed['normalized'];
        if ($normQuery !== '') {
            if (str_contains($entry['buckets']['title']['text'], $normQuery)) {
                $totalScore += 180;
            } elseif (str_contains($entry['buckets']['category']['text'], $normQuery)) {
                $totalScore += 130;
            } elseif (str_contains($entry['buckets']['industry']['text'], $normQuery)) {
                $totalScore += 130;
            } elseif (str_contains($entry['buckets']['specs']['text'], $normQuery)) {
                $totalScore += 90;
            } elseif (str_contains($entry['buckets']['description']['text'], $normQuery)) {
                $totalScore += 50;
            }
        }

        return $totalScore;
    }

    /**
     * Evaluate how well a single normalized query token matches a bucket.
     * Returns float in [0.0, 1.0]: 1.0 = exact token match, 0.8 = prefix match, 0.55 = compact/substring match, 0.0 = no match.
     *
     * @param array{value: string, is_numeric: bool, is_code_like: bool, diameter_prefixed: bool} $token
     * @param array{text: string, tokens: array<string, true>, list: array<int, string>, compacts: array<int, string>} $bucket
     */
    protected function matchTokenInBucket(array $token, array $bucket, bool $isSkuBucket): float
    {
        $val = $token['value'];

        // A. Pure numeric tokens (e.g. "70", "Ø70" -> "70", "133.33", "180"):
        // STRICT whole-number boundary match only! Never match "70" inside "170", "270", "700", or "70.5".
        if ($token['is_numeric']) {
            if (isset($bucket['tokens'][$val])) {
                return 1.0;
            }
            return 0.0;
        }

        // B. Exact whole-token match
        if (isset($bucket['tokens'][$val])) {
            return 1.0;
        }

        // C. Compact alphanumeric match on SKU/code (e.g. "lt401" against "lt401", "20a2f" against "20a2f")
        $compactVal = str_replace('.', '', $val);
        $startsWithDigit = (bool) preg_match('/^\d/', $compactVal);
        if (!empty($bucket['compacts']) && strlen($compactVal) >= 2) {
            foreach ($bucket['compacts'] as $c) {
                if ($c === $compactVal) {
                    return 1.0;
                }
                if (str_starts_with($c, $compactVal)) {
                    return 0.85;
                }
                if ($isSkuBucket && strlen($compactVal) >= 3) {
                    $pattern = $startsWithDigit
                        ? '/(?<!\d)' . preg_quote($compactVal, '/') . '/u'
                        : '/' . preg_quote($compactVal, '/') . '/u';
                    if (preg_match($pattern, $c)) {
                        return 0.65;
                    }
                }
            }
        }

        // D. Token prefix match (e.g. "20a" matches "20aft", "20a2f"; "logi" matches "logistics"; NOT "120a")
        if (strlen($val) >= 2) {
            foreach ($bucket['list'] as $docToken) {
                if (str_starts_with($docToken, $val)) {
                    return 0.8;
                }
            }
        }

        // E. Code-like mid-token substring match on SKU (e.g. "qb16" in "tl133hqb16"; guard digit prefix so "20a" never matches "120a")
        if ($isSkuBucket && strlen($val) >= 3) {
            $pattern = preg_match('/^\d/', $val)
                ? '/(?<!\d)' . preg_quote($val, '/') . '/u'
                : '/' . preg_quote($val, '/') . '/u';
            if (preg_match($pattern, $bucket['text'])) {
                return 0.6;
            }
        }

        return 0.0;
    }

    /**
     * Retrieve or build the cached normalized corpus of all active products.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getCorpus(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function (): array {
            return $this->buildCorpus();
        });
    }

    /**
     * Build the normalized corpus for all active products across all 6 buckets (VI + EN + ancestor categories + specs).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildCorpus(): array
    {
        if (!Schema::hasTable('products')) {
            return [];
        }

        $categoryMap = [];
        if (Schema::hasTable('product_categories')) {
            $allCategories = ProductCategory::query()
                ->with('translations')
                ->get();
            foreach ($allCategories as $cat) {
                $categoryMap[(int) $cat->id] = $cat;
            }
        }

        $enUiDict = $this->getEnTermDictionary();

        $relations = ['translations', 'categories'];
        if (Schema::hasTable('brands')) {
            $relations[] = 'brand';
        }

        $products = Product::query()
            ->active()
            ->with($relations)
            ->get();

        $corpus = [];

        foreach ($products as $product) {
            $skuPieces = [];
            $skuCompacts = [];

            $pushCode = function (?string $rawCode) use (&$skuPieces, &$skuCompacts): void {
                if (!is_string($rawCode) || trim($rawCode) === '') {
                    return;
                }
                $skuPieces[] = $rawCode;
                $skuPieces[] = $this->splitCodeAlphaNum($rawCode);
                $compact = $this->toCompactCode($rawCode);
                if ($compact !== '') {
                    $skuCompacts[$compact] = true;
                    $skuPieces[] = $compact;
                }
            };

            $pushCode($product->sku);

            // Extract specs (JSON column or resolved specs)
            $rawSpecs = $this->decodeJsonArray($product->getRawOriginal('specifications') ?? $product->attributes['specifications'] ?? null);
            $specPieces = [];
            foreach ($rawSpecs as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $label = trim((string) ($row['label'] ?? $row['name'] ?? ''));
                $value = trim((string) ($row['value'] ?? ''));
                if ($label !== '') {
                    $specPieces[] = $label;
                }
                if ($value !== '') {
                    $specPieces[] = $value;
                    $labelNorm = $this->normalizeText($label);
                    if (
                        str_contains($labelNorm, 'ma san pham')
                        || str_contains($labelNorm, 'part number')
                        || str_contains($labelNorm, 'sku')
                    ) {
                        $pushCode($value);
                    }
                }
            }

            // Include legacy/B2B technical columns + EN dictionary translations (for bilingual reverse lookup)
            $b2bCols = [
                'material',
                'print_technology',
                'sample_size',
                'layer_height',
                'nozzle_size',
                'infill',
                'support_material',
                'lead_time',
                'image_color_label',
                'customization_label',
            ];
            foreach ($b2bCols as $col) {
                $val = $product->getAttribute($col);
                if (is_string($val) && trim($val) !== '') {
                    $specPieces[] = $val;
                    if (isset($enUiDict[$val])) {
                        $specPieces[] = $enUiDict[$val];
                    }
                }
            }

            // Translations (ALL locales: VI + EN)
            $titlePieces = [];
            $descPieces = [];
            $industryPieces = [];

            foreach ($product->translations as $trans) {
                if (is_string($trans->title) && trim($trans->title) !== '') {
                    $titlePieces[] = $trans->title;
                    // Also index alphanumeric codes found in product titles (e.g. "20A-2F", "LT40-1", "TL133H")
                    if (preg_match_all('/\b[A-Za-z0-9]+(?:-[A-Za-z0-9]+)+\b/u', $trans->title, $codeMatches)) {
                        foreach ($codeMatches[0] as $foundCode) {
                            $pushCode($foundCode);
                        }
                    }
                }
                if (is_string($trans->slug) && trim($trans->slug) !== '') {
                    $titlePieces[] = str_replace('-', ' ', $trans->slug);
                }
                if (is_string($trans->seo_slug) && trim($trans->seo_slug) !== '') {
                    $titlePieces[] = str_replace('-', ' ', $trans->seo_slug);
                }
                if (is_string($trans->description) && trim($trans->description) !== '') {
                    $descPieces[] = $trans->description;
                }
                if (is_string($trans->content) && trim($trans->content) !== '') {
                    $descPieces[] = $trans->content;
                }

                // Forward-compatible with Item I: product_translations.application_industry
                $appIndustry = $trans->getAttribute('application_industry');
                if (is_string($appIndustry) && trim($appIndustry) !== '') {
                    $industryPieces[] = $appIndustry;
                }
            }

            // PDP metadata (stories, features, specs cards, badges, origin, brand_name, optional application_industry)
            $pdpMeta = $this->decodeJsonArray($product->getRawOriginal('pdp_metadata') ?? $product->attributes['pdp_metadata'] ?? null);
            foreach ([
                'story_title', 'story_title_en',
                'story_intro', 'story_intro_en',
                'feature1_title', 'feature1_title_en',
                'feature1_desc', 'feature1_desc_en',
                'feature2_title', 'feature2_title_en',
                'feature2_desc', 'feature2_desc_en',
                'specs_title', 'specs_desc', 'specs_content',
                'brand_name', 'brand_name_en',
                'origin', 'origin_en',
            ] as $metaKey) {
                if (!empty($pdpMeta[$metaKey]) && is_string($pdpMeta[$metaKey])) {
                    $descPieces[] = $pdpMeta[$metaKey];
                }
            }
            if (!empty($pdpMeta['application_industry']) && is_string($pdpMeta['application_industry'])) {
                $industryPieces[] = $pdpMeta['application_industry'];
            }
            if (!empty($pdpMeta['application_industry_en']) && is_string($pdpMeta['application_industry_en'])) {
                $industryPieces[] = $pdpMeta['application_industry_en'];
            }
            if (!empty($pdpMeta['badges']) && is_array($pdpMeta['badges'])) {
                foreach ($pdpMeta['badges'] as $badge) {
                    $bText = is_array($badge) ? ($badge['label'] ?? $badge['title'] ?? '') : (is_string($badge) ? $badge : '');
                    if (is_string($bText) && trim($bText) !== '') {
                        $industryPieces[] = $bText;
                    }
                }
            }
            if (!empty($pdpMeta['specs_cards']) && is_array($pdpMeta['specs_cards'])) {
                foreach ($pdpMeta['specs_cards'] as $card) {
                    if (is_array($card)) {
                        $specPieces[] = implode(' ', array_filter([
                            $card['label'] ?? '',
                            $card['value'] ?? '',
                            $card['description'] ?? '',
                        ], 'is_string'));
                    }
                }
            }

            // Brand relation
            if ($product->relationLoaded('brand') && $product->brand) {
                if (is_string($product->brand->title ?? null) && trim($product->brand->title) !== '') {
                    $descPieces[] = $product->brand->title;
                }
                if (is_string($product->brand->name ?? null) && trim($product->brand->name) !== '') {
                    $descPieces[] = $product->brand->name;
                }
            }

            // Full Category Ancestor Chain (L2 leaf -> L1 mid -> L0 root) across VI & EN
            $categoryPieces = [];
            $visitedCatIds = [];
            foreach ($product->categories as $attachedCat) {
                $cursorId = (int) $attachedCat->id;
                $depthGuard = 0;
                while ($cursorId > 0 && $depthGuard < 10) {
                    $depthGuard++;
                    if (isset($visitedCatIds[$cursorId])) {
                        break;
                    }
                    $visitedCatIds[$cursorId] = true;

                    $catObj = $categoryMap[$cursorId] ?? ($cursorId === (int) $attachedCat->id ? $attachedCat : null);
                    if (!$catObj) {
                        break;
                    }

                    foreach ($catObj->translations as $cTrans) {
                        if (is_string($cTrans->title) && trim($cTrans->title) !== '') {
                            $categoryPieces[] = $cTrans->title;
                        }
                        if (is_string($cTrans->slug) && trim($cTrans->slug) !== '') {
                            $categoryPieces[] = str_replace('-', ' ', $cTrans->slug);
                        }
                        if (is_string($cTrans->seo_slug) && trim($cTrans->seo_slug) !== '') {
                            $categoryPieces[] = str_replace('-', ' ', $cTrans->seo_slug);
                        }
                        if (is_string($cTrans->description) && trim($cTrans->description) !== '') {
                            $categoryPieces[] = $cTrans->description;
                            // Root & mid category descriptions encode industry/application context (e.g. logistics, dây chuyền đóng gói)
                            $industryPieces[] = $cTrans->description;
                        }
                    }

                    $cursorId = (int) ($catObj->parent_id ?? 0);
                }
            }

            $skuCompactList = array_keys($skuCompacts);

            $corpus[] = [
                'id' => (int) $product->id,
                'is_featured' => (int) ((bool) $product->is_featured),
                'position' => $product->position !== null ? (int) $product->position : null,
                'sku_compacts' => $skuCompactList,
                'buckets' => [
                    'sku' => $this->compileBucket($skuPieces, $skuCompactList),
                    'title' => $this->compileBucket($titlePieces, $skuCompactList),
                    'category' => $this->compileBucket($categoryPieces),
                    'industry' => $this->compileBucket($industryPieces),
                    'specs' => $this->compileBucket($specPieces),
                    'description' => $this->compileBucket($descPieces),
                ],
            ];
        }

        return $corpus;
    }

    /**
     * Compile raw string pieces into a normalized search bucket.
     *
     * @param array<int, string> $pieces
     * @param array<int, string> $compacts
     * @return array{text: string, tokens: array<string, true>, list: array<int, string>, compacts: array<int, string>}
     */
    protected function compileBucket(array $pieces, array $compacts = []): array
    {
        $joined = implode(' ', array_filter($pieces, static fn($v) => is_string($v) && trim($v) !== ''));
        $normalized = $this->normalizeText($joined);

        if ($normalized === '') {
            return [
                'text' => '',
                'tokens' => [],
                'list' => [],
                'compacts' => $compacts,
            ];
        }

        $parts = array_values(array_unique(array_filter(explode(' ', $normalized), static fn(string $t): bool => $t !== '')));
        $tokenSet = array_fill_keys($parts, true);

        return [
            'text' => $normalized,
            'tokens' => $tokenSet,
            'list' => $parts,
            'compacts' => $compacts,
        ];
    }

    protected function decodeJsonArray(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : [];
        }
        return [];
    }

    protected function getEnTermDictionary(): array
    {
        $dict = trans('ui', [], 'en');

        return is_array($dict)
            ? array_filter($dict, static fn($v, $k) => is_string($k) && is_string($v), ARRAY_FILTER_USE_BOTH)
            : [];
    }
}
