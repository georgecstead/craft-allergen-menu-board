<?php
// Unit tests for MenuBoard core logic: php tests/run.php
require __DIR__ . '/../src/services/MenuBoard.php';

use georgecstead\allergenmenuboard\services\MenuBoard;

$pass = 0;
$fail = 0;
function check(string $name, bool $ok, $extra = null): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
    } else {
        $fail++;
        echo "FAIL: $name" . ($extra !== null ? ' — ' . json_encode($extra) : '') . "\n";
    }
}

$config = [
    'businessName' => 'Test Kitchen',
    'currencySymbol' => '$',
    'currencyCode' => 'USD',
    'sections' => [
        ['name' => 'Starters', 'items' => [
            ['name' => 'Tomato Soup', 'description' => 'Basil oil', 'price' => 6.5,
             'allergens' => ['gluten'], 'mayContain' => ['celery'],
             'dietary' => ['vegan'], 'calories' => 240],
            ['name' => 'Prawn Cocktail', 'price' => 9,
             'allergens' => ['crustaceans', 'eggs'], 'dietary' => []],
        ]],
        ['name' => 'Mains', 'note' => 'Served all day', 'items' => [
            ['name' => 'Grilled Salmon', 'price' => 16, 'allergens' => ['fish'],
             'dietary' => ['gluten-free', 'dairy-free'], 'calories' => 520, 'chefPick' => true],
            ['name' => 'Mushroom Risotto', 'price' => 13.5, 'allergens' => ['milk', 'celery'],
             'dietary' => ['vegetarian', 'gluten-free'], 'spicy' => 1],
            ['name' => 'Sold Out Stew', 'price' => 11, 'allergens' => [],
             'dietary' => ['vegan', 'gluten-free'], 'available' => false],
        ]],
        ['name' => 'Drinks', 'items' => [
            ['name' => 'Flat White', 'variants' => [
                ['label' => 'Regular', 'price' => 3.6], ['label' => 'Large', 'price' => 4.2]],
             'allergens' => ['milk'], 'dietary' => ['vegetarian']],
        ]],
    ],
];

// Validation: happy path + edge cases
check('valid config passes', MenuBoard::validateConfig($config) === []);
check('empty sections rejected', MenuBoard::validateConfig(['sections' => []]) !== []);
check('missing sections rejected', MenuBoard::validateConfig([]) !== []);
check('section without items rejected', MenuBoard::validateConfig(
    ['sections' => [['name' => 'X', 'items' => []]]]) !== []);
check('duplicate section rejected', MenuBoard::validateConfig(['sections' => [
    ['name' => 'Mains', 'items' => [['name' => 'A', 'price' => 1]]],
    ['name' => 'mains', 'items' => [['name' => 'B', 'price' => 1]]],
]]) !== []);
check('duplicate dish rejected', MenuBoard::validateConfig(['sections' => [
    ['name' => 'Mains', 'items' => [['name' => 'A', 'price' => 1], ['name' => 'a', 'price' => 2]]],
]]) !== []);
check('negative price rejected', MenuBoard::validateConfig(['sections' => [
    ['name' => 'M', 'items' => [['name' => 'A', 'price' => -1]]]]]) !== []);
check('zero price allowed (free item)', MenuBoard::validateConfig(['sections' => [
    ['name' => 'M', 'items' => [['name' => 'Water', 'price' => 0]]]]]) === []);
check('missing price rejected', MenuBoard::validateConfig(['sections' => [
    ['name' => 'M', 'items' => [['name' => 'A']]]]]) !== []);
check('unknown allergen rejected', MenuBoard::validateConfig(['sections' => [
    ['name' => 'M', 'items' => [['name' => 'A', 'price' => 1, 'allergens' => ['kiwi']]]]]]) !== []);
check('unknown dietary rejected', MenuBoard::validateConfig(['sections' => [
    ['name' => 'M', 'items' => [['name' => 'A', 'price' => 1, 'dietary' => ['keto']]]]]]) !== []);
check('contains+mayContain overlap rejected', MenuBoard::validateConfig(['sections' => [
    ['name' => 'M', 'items' => [['name' => 'A', 'price' => 1,
        'allergens' => ['nuts'], 'mayContain' => ['nuts']]]]]]) !== []);
check('gluten-free mislabel rejected', MenuBoard::validateConfig(['sections' => [
    ['name' => 'M', 'items' => [['name' => 'A', 'price' => 1,
        'allergens' => ['gluten'], 'dietary' => ['gluten-free']]]]]]) !== []);
check('dairy-free mislabel rejected', MenuBoard::validateConfig(['sections' => [
    ['name' => 'M', 'items' => [['name' => 'A', 'price' => 1,
        'allergens' => ['milk'], 'dietary' => ['dairy-free']]]]]]) !== []);
check('vegan mislabel rejected', MenuBoard::validateConfig(['sections' => [
    ['name' => 'M', 'items' => [['name' => 'A', 'price' => 1,
        'allergens' => ['eggs'], 'dietary' => ['vegan']]]]]]) !== []);
check('spicy out of range rejected', MenuBoard::validateConfig(['sections' => [
    ['name' => 'M', 'items' => [['name' => 'A', 'price' => 1, 'spicy' => 4]]]]]) !== []);
check('negative calories rejected', MenuBoard::validateConfig(['sections' => [
    ['name' => 'M', 'items' => [['name' => 'A', 'price' => 1, 'calories' => -5]]]]]) !== []);
check('variant without price rejected', MenuBoard::validateConfig(['sections' => [
    ['name' => 'M', 'items' => [['name' => 'A', 'variants' => [['label' => 'S']]]]]]]) !== []);

// Filtering
$all = MenuBoard::filter($config);
check('no filter shows all', $all['shownCount'] === 6 && $all['totalCount'] === 6, $all);
check('all sections kept', count($all['sections']) === 3);

$noMilk = MenuBoard::filter($config, ['hideAllergens' => ['milk']]);
check('hide milk removes risotto + flat white', $noMilk['shownCount'] === 4, $noMilk['shownCount']);
check('empty Drinks section dropped', count($noMilk['sections']) === 2);

$noCelery = MenuBoard::filter($config, ['hideAllergens' => ['celery']]);
check('may-contain hidden by default (soup+risotto gone)', $noCelery['shownCount'] === 4, $noCelery['shownCount']);
$noCeleryLoose = MenuBoard::filter($config, ['hideAllergens' => ['celery'], 'hideMayContain' => false]);
check('hideMayContain=false keeps soup', $noCeleryLoose['shownCount'] === 5, $noCeleryLoose['shownCount']);

$vegan = MenuBoard::filter($config, ['dietary' => ['vegan']]);
check('vegan filter', $vegan['shownCount'] === 2, $vegan['shownCount']);
$veganGf = MenuBoard::filter($config, ['dietary' => ['vegan', 'gluten-free']]);
check('dietary requires ALL tags', $veganGf['shownCount'] === 1, $veganGf['shownCount']);

$search = MenuBoard::filter($config, ['search' => 'SOUP']);
check('search case-insensitive', $search['shownCount'] === 1);
$searchDesc = MenuBoard::filter($config, ['search' => 'basil']);
check('search matches description', $searchDesc['shownCount'] === 1);
$searchNone = MenuBoard::filter($config, ['search' => 'pizza']);
check('search no match', $searchNone['shownCount'] === 0 && $searchNone['sections'] === []);

$avail = MenuBoard::filter($config, ['onlyAvailable' => true]);
check('onlyAvailable hides sold out', $avail['shownCount'] === 5);

$cheap = MenuBoard::filter($config, ['maxPrice' => 10]);
check('maxPrice uses lowest variant', $cheap['shownCount'] === 3, $cheap['shownCount']);
$boundary = MenuBoard::filter($config, ['maxPrice' => 6.5]);
check('maxPrice boundary inclusive', $boundary['shownCount'] === 2, $boundary['shownCount']);

$unknown = MenuBoard::filter($config, ['hideAllergens' => ['kiwi'], 'dietary' => ['keto']]);
check('unknown filter codes ignored', $unknown['shownCount'] === 6);

// Normalisation
$flatWhite = MenuBoard::normaliseItem($config['sections'][2]['items'][0]);
check('variant lowest price', $flatWhite['price'] === 3.6, $flatWhite['price']);
check('available defaults true', $flatWhite['available'] === true);
check('calories null when absent', $flatWhite['calories'] === null);
$rounded = MenuBoard::normaliseItem(['name' => 'X', 'price' => 1.005]);
check('price rounds to 2dp', $rounded['price'] === 1.01 || $rounded['price'] === 1.0, $rounded['price']);

// Summary
$summary = MenuBoard::summary($config);
check('summary totals', $summary['totalCount'] === 6 && $summary['availableCount'] === 5, $summary);
check('summary vegan count', $summary['dietaryCounts']['vegan'] === 2);
check('summary gluten-free count', $summary['dietaryCounts']['gluten-free'] === 3);
check('summary allergens present incl may-contain celery',
    isset($summary['allergensPresent']['celery'], $summary['allergensPresent']['milk'])
    && !isset($summary['allergensPresent']['peanuts']));

// Price formatting
check('format whole price', MenuBoard::formatPrice(16, '$') === '$16');
check('format decimal price', MenuBoard::formatPrice(6.5, '£') === '£6.50');
check('format thousands', MenuBoard::formatPrice(1234.5, '$') === '$1,234.50');

// Schema JSON-LD
$schema = MenuBoard::schemaJsonLd($config, ['url' => 'https://example.com/menu']);
check('schema type Menu', $schema['@type'] === 'Menu' && $schema['@context'] === 'https://schema.org');
check('schema name from business', $schema['name'] === 'Test Kitchen');
check('schema sections', count($schema['hasMenuSection']) === 3);
$salmon = $schema['hasMenuSection'][1]['hasMenuItem'][0];
check('schema offer price/currency', $salmon['offers']['price'] === '16.00'
    && $salmon['offers']['priceCurrency'] === 'USD', $salmon);
check('schema diet mapping', in_array('https://schema.org/GlutenFreeDiet',
    (array)$salmon['suitableForDiet'], true));
check('schema calories', $salmon['nutrition']['calories'] === '520 calories');
$stew = $schema['hasMenuSection'][1]['hasMenuItem'][2];
check('sold-out dish has no offer', !isset($stew['offers']));
check('schema encodes to JSON', json_encode($schema) !== false);

echo "PHP: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
