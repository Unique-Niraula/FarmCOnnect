<?php
declare(strict_types=1);

const MARKET_SOURCE = 'https://kalimatimarket.gov.np/price';

function parsePrices(string $html): ?array
{
    if (!preg_match('~<h4[^>]*class="bottom-head"[^>]*>[^<]*?-\s*([^<]+)</h4>\s*<div[^>]*>\s*<table[^>]*id="commodityPriceParticular"[^>]*>(.*?)</table>~su', $html, $match)) {
        return null;
    }
    $digits = array_combine(preg_split('//u', '०१२३४५६७८९', -1, PREG_SPLIT_NO_EMPTY), range(0, 9));
    $date = trim($match[1]);
    if (!preg_match('/\d{4}/', strtr($date, $digits))) {
        return null;
    }
    $names = json_decode(file_get_contents(ROOT . '/database/commodity-names.json'), true);
    preg_match_all('~<tr\b[^>]*>(.*?)</tr>~si', $match[2], $rows);
    $prices = [];
    foreach ($rows[1] as $row) {
        preg_match_all('~<td\b[^>]*>(.*?)</td>~si', $row, $cells);
        if (!$cells[1]) {
            continue;
        }
        if (count($cells[1]) !== 5) {
            return null;
        }
        [$name, $unit, $low, $high, $average] = array_map(
            fn($cell) => trim(html_entity_decode(strip_tags($cell), ENT_QUOTES | ENT_HTML5, 'UTF-8')), $cells[1]
        );
        $unit = match (preg_replace('/[\s.\x{200d}]/u', '', strtolower($unit))) {
            'केजी', 'kg' => 'kg',
            'दर्जन', 'doz', 'perdozen' => 'dozen',
            'प्रतिगोटा', '1pc' => 'piece',
            default => $unit,
        };
        $values = [];
        foreach ([$low, $high, $average] as $price) {
            $price = str_replace(',', '', strtr($price, $digits));
            if (!preg_match('/^(?:रू|रु|Rs\.?)?\s*(\d+(?:\.\d+)?)$/u', $price, $parts)) {
                return null;
            }
            $values[] = (float) $parts[1];
        }
        if ($name === '' || $unit === '' || $values[0] > $values[2] || $values[2] > $values[1]) {
            return null;
        }
        $prices[] = [$names[$name] ?? $name, isset($names[$name]) ? $name : '', $unit, ...$values];
    }
    return $prices ? ['date'=>$date, 'prices'=>$prices] : null;
}

function marketPrices(): array
{
    $cache = ROOT . '/var/prices.json';
    $fallback = ROOT . '/database/price-snapshot.json';
    $data = is_file($cache) ? json_decode(file_get_contents($cache), true) : null;
    $data ??= json_decode(file_get_contents($fallback), true, 512, JSON_THROW_ON_ERROR);
    if (($data['checked'] ?? 0) > time() - 1800) {
        return $data;
    }
    $context = stream_context_create(['http'=>['timeout'=>4, 'follow_location'=>0]]);
    $html = @file_get_contents(MARKET_SOURCE, false, $context, 0, 2000000);
    $latest = $html ? parsePrices($html) : null;
    $data = $latest ?? $data;
    $data['cached'] = !$latest;
    $data['checked'] = time();
    // Readers always see a complete snapshot, including during concurrent refreshes.
    $temp = @tempnam(ROOT . '/var', 'prices-');
    if ($temp && (file_put_contents($temp, json_encode($data, JSON_UNESCAPED_UNICODE)) === false || !@rename($temp, $cache))) {
        unlink($temp);
    }
    return $data;
}
