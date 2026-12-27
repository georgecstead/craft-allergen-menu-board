<?php

namespace georgecstead\allergenmenuboard\services;

/**
 * Allergen Menu Board core logic — pure PHP, no Craft dependencies, so the
 * exact same rules run in unit tests, in Twig via the variable, and mirrored
 * in the dependency-free frontend JS (tests/run.js checks parity).
 *
 * The plugin displays allergen/dietary information the business enters. It
 * does not verify recipes and is not legal advice; the widget always shows
 * the configured disclaimer.
 */
class MenuBoard
{
    /** The 14 allergens that must be declared under EU/UK food law. */
    public const ALLERGENS = [
        'celery' => 'Celery',
        'gluten' => 'Cereals containing gluten',
        'crustaceans' => 'Crustaceans',
        'eggs' => 'Eggs',
        'fish' => 'Fish',
        'lupin' => 'Lupin',
        'milk' => 'Milk',
        'molluscs' => 'Molluscs',
        'mustard' => 'Mustard',
        'nuts' => 'Tree nuts',
        'peanuts' => 'Peanuts',
        'sesame' => 'Sesame',
        'soya' => 'Soya',
        'sulphites' => 'Sulphur dioxide / sulphites',
    ];

    public const DIETARY = [
        'vegetarian' => 'Vegetarian',
        'vegan' => 'Vegan',
        'gluten-free' => 'Gluten-free',
        'dairy-free' => 'Dairy-free',
        'halal' => 'Halal',
        'kosher' => 'Kosher',
    ];

    /** schema.org RestrictedDiet values for the tags that have one. */
    private const SCHEMA_DIET = [
        'vegetarian' => 'https://schema.org/VegetarianDiet',
        'vegan' => 'https://schema.org/VeganDiet',
        'gluten-free' => 'https://schema.org/GlutenFreeDiet',
        'halal' => 'https://schema.org/HalalDiet',
        'kosher' => 'https://schema.org/KosherDiet',
    ];

    /**
     * Validate a full config. Returns a list of human-readable errors
     * (empty = valid). Used by CP settings validation and the widget.
     *
     * @return list<string>
     */
    public static function validateConfig(array $config): array
    {
        $errors = [];
        $sections = $config['sections'] ?? null;
        if (!is_array($sections) || $sections === []) {
            return ['Menu must contain at least one section.'];
        }

        $sectionNames = [];
        foreach ($sections as $i => $section) {
            $where = 'Section ' . ($i + 1);
            if (!is_array($section)) {
                $errors[] = "$where must be an object with name and items.";
                continue;
            }
            $name = trim((string)($section['name'] ?? ''));
            if ($name === '') {
                $errors[] = "$where needs a name.";
            } elseif (isset($sectionNames[mb_strtolower($name)])) {
                $errors[] = "Duplicate section name \"$name\".";
            }
            $sectionNames[mb_strtolower($name)] = true;
            $where = $name !== '' ? "Section \"$name\"" : $where;

            $items = $section['items'] ?? null;
            if (!is_array($items) || $items === []) {
                $errors[] = "$where must contain at least one dish.";
                continue;
            }
            $itemNames = [];
            foreach ($items as $j => $item) {
                $label = "$where dish " . ($j + 1);
                if (!is_array($item)) {
                    $errors[] = "$label must be an object.";
                    continue;
                }
                $itemName = trim((string)($item['name'] ?? ''));
                if ($itemName === '') {
                    $errors[] = "$label needs a name.";
                } elseif (isset($itemNames[mb_strtolower($itemName)])) {
                    $errors[] = "$where has a duplicate dish \"$itemName\".";
                }
                $itemNames[mb_strtolower($itemName)] = true;
                $label = $itemName !== '' ? "\"$itemName\"" : $label;

                $hasPrice = isset($item['price']) && is_numeric($item['price']);
                $variants = $item['variants'] ?? null;
                if ($variants !== null) {
                    if (!is_array($variants) || $variants === []) {
                        $errors[] = "$label variants must be a non-empty list.";
                    } else {
                        foreach ($variants as $variant) {
                            if (!is_array($variant) || trim((string)($variant['label'] ?? '')) === ''
                                || !isset($variant['price']) || !is_numeric($variant['price'])) {
                                $errors[] = "$label has a variant without a label and numeric price.";
                                break;
                            }
                            if ((float)$variant['price'] < 0) {
                                $errors[] = "$label variant price cannot be negative.";
                                break;
                            }
                        }
                    }
                } elseif (!$hasPrice) {
                    $errors[] = "$label needs a numeric price (or variants).";
                }
                if ($hasPrice && (float)$item['price'] < 0) {
                    $errors[] = "$label price cannot be negative.";
                }

                foreach (['allergens', 'mayContain'] as $key) {
                    foreach ((array)($item[$key] ?? []) as $code) {
                        if (!isset(self::ALLERGENS[(string)$code])) {
                            $errors[] = "$label lists unknown allergen \"$code\" in $key.";
                        }
                    }
                }
                $overlap = array_intersect(
                    (array)($item['allergens'] ?? []),
                    (array)($item['mayContain'] ?? [])
                );
                if ($overlap !== []) {
                    $errors[] = "$label lists " . implode(', ', $overlap)
                        . ' as both contains and may-contain; pick one.';
                }
                foreach ((array)($item['dietary'] ?? []) as $tag) {
                    if (!isset(self::DIETARY[(string)$tag])) {
                        $errors[] = "$label lists unknown dietary tag \"$tag\".";
                    }
                }
                if (isset($item['calories']) && (!is_numeric($item['calories']) || (float)$item['calories'] < 0)) {
                    $errors[] = "$label calories must be zero or more.";
                }
                if (isset($item['spicy']) && (!is_numeric($item['spicy'])
                    || (int)$item['spicy'] != $item['spicy'] || $item['spicy'] < 0 || $item['spicy'] > 3)) {
                    $errors[] = "$label spicy must be a whole number from 0 to 3.";
                }
                // Cross-checks that catch dangerous mislabelling.
                $dietary = (array)($item['dietary'] ?? []);
                $allergens = (array)($item['allergens'] ?? []);
                if (in_array('gluten-free', $dietary, true) && in_array('gluten', $allergens, true)) {
                    $errors[] = "$label is tagged gluten-free but lists gluten as an allergen.";
                }
                if (in_array('dairy-free', $dietary, true) && in_array('milk', $allergens, true)) {
                    $errors[] = "$label is tagged dairy-free but lists milk as an allergen.";
                }
                if (in_array('vegan', $dietary, true)
                    && array_intersect($allergens, ['eggs', 'milk', 'fish', 'crustaceans', 'molluscs']) !== []) {
                    $errors[] = "$label is tagged vegan but lists an animal-product allergen.";
                }
            }
        }
        return $errors;
    }

    /** Normalise one dish into the shape templates and JS consume. */
    public static function normaliseItem(array $item): array
    {
        $variants = [];
        foreach ((array)($item['variants'] ?? []) as $variant) {
            $variants[] = [
                'label' => trim((string)($variant['label'] ?? '')),
                'price' => round((float)($variant['price'] ?? 0), 2),
            ];
        }
        $price = isset($item['price']) && is_numeric($item['price'])
            ? round((float)$item['price'], 2)
            : ($variants !== [] ? min(array_column($variants, 'price')) : 0.0);

        return [
            'name' => trim((string)($item['name'] ?? '')),
            'description' => trim((string)($item['description'] ?? '')),
            'price' => $price,
            'variants' => $variants,
            'allergens' => array_values(array_intersect(
                array_map('strval', (array)($item['allergens'] ?? [])),
                array_keys(self::ALLERGENS)
            )),
            'mayContain' => array_values(array_intersect(
                array_map('strval', (array)($item['mayContain'] ?? [])),
                array_keys(self::ALLERGENS)
            )),
            'dietary' => array_values(array_intersect(
                array_map('strval', (array)($item['dietary'] ?? [])),
                array_keys(self::DIETARY)
            )),
            'calories' => isset($item['calories']) && is_numeric($item['calories'])
                ? (int)round((float)$item['calories']) : null,
            'spicy' => isset($item['spicy']) ? max(0, min(3, (int)$item['spicy'])) : 0,
            'chefPick' => !empty($item['chefPick']),
            'available' => !isset($item['available']) || (bool)$item['available'],
        ];
    }

    /** @return list<array{name:string,note:string,items:list<array>}> */
    public static function normaliseSections(array $config): array
    {
        $out = [];
        foreach ((array)($config['sections'] ?? []) as $section) {
            if (!is_array($section)) {
                continue;
            }
            $items = [];
            foreach ((array)($section['items'] ?? []) as $item) {
                if (is_array($item)) {
                    $items[] = self::normaliseItem($item);
                }
            }
            $out[] = [
                'name' => trim((string)($section['name'] ?? '')),
                'note' => trim((string)($section['note'] ?? '')),
                'items' => $items,
            ];
        }
        return $out;
    }

    /**
     * Filter the menu for a guest. Options:
     *  hideAllergens: list of allergen codes the guest must avoid
     *  hideMayContain: also hide may-contain traces (default true — safety)
     *  dietary: list of dietary tags a dish must ALL carry
     *  search: substring matched against name + description
     *  onlyAvailable: hide sold-out dishes (default false, shown as sold out)
     *  maxPrice: hide dishes whose lowest price is above this
     *
     * Returns sections (empty ones dropped) plus counts.
     */
    public static function filter(array $config, array $options = []): array
    {
        $hide = array_values(array_intersect(
            array_map('strval', (array)($options['hideAllergens'] ?? [])),
            array_keys(self::ALLERGENS)
        ));
        $hideMayContain = !isset($options['hideMayContain']) || (bool)$options['hideMayContain'];
        $dietary = array_values(array_intersect(
            array_map('strval', (array)($options['dietary'] ?? [])),
            array_keys(self::DIETARY)
        ));
        $search = mb_strtolower(trim((string)($options['search'] ?? '')));
        $onlyAvailable = !empty($options['onlyAvailable']);
        $maxPrice = isset($options['maxPrice']) && is_numeric($options['maxPrice'])
            ? (float)$options['maxPrice'] : null;

        $sections = [];
        $total = 0;
        $shown = 0;
        foreach (self::normaliseSections($config) as $section) {
            $kept = [];
            foreach ($section['items'] as $item) {
                $total++;
                if (array_intersect($hide, $item['allergens']) !== []) {
                    continue;
                }
                if ($hideMayContain && array_intersect($hide, $item['mayContain']) !== []) {
                    continue;
                }
                if (array_diff($dietary, $item['dietary']) !== []) {
                    continue;
                }
                if ($search !== '' && !str_contains(
                    mb_strtolower($item['name'] . ' ' . $item['description']),
                    $search
                )) {
                    continue;
                }
                if ($onlyAvailable && !$item['available']) {
                    continue;
                }
                if ($maxPrice !== null && $item['price'] > $maxPrice) {
                    continue;
                }
                $kept[] = $item;
                $shown++;
            }
            if ($kept !== []) {
                $sections[] = ['name' => $section['name'], 'note' => $section['note'], 'items' => $kept];
            }
        }
        return ['sections' => $sections, 'totalCount' => $total, 'shownCount' => $shown];
    }

    /** Counts for badges/filters: totals, per-dietary, allergens present. */
    public static function summary(array $config): array
    {
        $dietaryCounts = array_fill_keys(array_keys(self::DIETARY), 0);
        $allergensPresent = [];
        $total = 0;
        $available = 0;
        foreach (self::normaliseSections($config) as $section) {
            foreach ($section['items'] as $item) {
                $total++;
                if ($item['available']) {
                    $available++;
                }
                foreach ($item['dietary'] as $tag) {
                    $dietaryCounts[$tag]++;
                }
                foreach (array_merge($item['allergens'], $item['mayContain']) as $code) {
                    $allergensPresent[$code] = true;
                }
            }
        }
        $present = [];
        foreach (self::ALLERGENS as $code => $label) {
            if (isset($allergensPresent[$code])) {
                $present[$code] = $label;
            }
        }
        return [
            'totalCount' => $total,
            'availableCount' => $available,
            'dietaryCounts' => $dietaryCounts,
            'allergensPresent' => $present,
        ];
    }

    public static function formatPrice(float $price, string $symbol = '$'): string
    {
        $formatted = number_format($price, 2, '.', ',');
        if (str_ends_with($formatted, '.00')) {
            $formatted = substr($formatted, 0, -3);
        }
        return $symbol . $formatted;
    }

    /**
     * schema.org Menu JSON-LD (array; encode with json_encode). Sold-out
     * dishes are included with no offer, so search engines see the full menu
     * without a buyable price. Options: name, url, currencyCode.
     */
    public static function schemaJsonLd(array $config, array $options = []): array
    {
        $currency = strtoupper(trim((string)($options['currencyCode'] ?? $config['currencyCode'] ?? 'USD'))) ?: 'USD';
        $sections = [];
        foreach (self::normaliseSections($config) as $section) {
            $items = [];
            foreach ($section['items'] as $item) {
                $node = ['@type' => 'MenuItem', 'name' => $item['name']];
                if ($item['description'] !== '') {
                    $node['description'] = $item['description'];
                }
                $diets = [];
                foreach ($item['dietary'] as $tag) {
                    if (isset(self::SCHEMA_DIET[$tag])) {
                        $diets[] = self::SCHEMA_DIET[$tag];
                    }
                }
                if ($diets !== []) {
                    $node['suitableForDiet'] = count($diets) === 1 ? $diets[0] : $diets;
                }
                if ($item['calories'] !== null) {
                    $node['nutrition'] = [
                        '@type' => 'NutritionInformation',
                        'calories' => $item['calories'] . ' calories',
                    ];
                }
                if ($item['available']) {
                    $node['offers'] = [
                        '@type' => 'Offer',
                        'price' => number_format($item['price'], 2, '.', ''),
                        'priceCurrency' => $currency,
                    ];
                }
                $items[] = $node;
            }
            $sections[] = [
                '@type' => 'MenuSection',
                'name' => $section['name'],
                'hasMenuItem' => $items,
            ];
        }
        $menu = [
            '@context' => 'https://schema.org',
            '@type' => 'Menu',
            'name' => trim((string)($options['name'] ?? $config['businessName'] ?? 'Menu')) ?: 'Menu',
            'hasMenuSection' => $sections,
        ];
        if (!empty($options['url'])) {
            $menu['url'] = (string)$options['url'];
        }
        return $menu;
    }
}
