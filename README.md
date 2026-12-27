# Allergen Menu Board for Craft CMS

Publish a restaurant, café or bakery menu that guests can filter by the
allergens they must avoid — with the 14 allergens that must be declared
under EU/UK food law, may-contain traces, dietary tags, and schema.org
Menu structured data for search engines. No Craft Commerce, no visitor
data stored, no external requests.

> **Allergen responsibility:** this plugin displays the allergen and
> dietary information you enter. It does not verify recipes, suppliers or
> kitchen practice, and it is not legal advice. Keep the menu accurate,
> review it whenever ingredients change, and keep the disclaimer shown
> under the menu accurate for your kitchen.

## Requirements

- Craft CMS 5.0.0+
- PHP 8.2+

## Installation

Install from the Craft Plugin Store (search "Allergen Menu Board"), or:

```bash
composer require georgecstead/craft-allergen-menu-board
php craft plugin/install allergen-menu-board
```

## Quick start

1. Go to **Settings → Plugins → Allergen Menu Board** and edit the menu
   JSON (a worked example is pre-filled).
2. Add the widget to a template:

```twig
{{ craft.allergenMenuBoard.render() }}
```

3. Optional but recommended — add the structured data to the same page's
   `<head>`:

```twig
<script type="application/ld+json">
{{ craft.allergenMenuBoard.schemaJsonLd({ url: entry.url }) }}
</script>
```

Guests can then hide dishes that contain — or may contain — the allergens
they avoid, show only vegetarian/vegan/gluten-free (etc.) dishes, search,
hide sold-out dishes, and print the menu. Filtering happens in the
browser; nothing is sent anywhere or stored.

## Menu JSON format

```json
[
  {
    "name": "Mains",
    "note": "Served 12–3 and 5–10",
    "items": [
      {
        "name": "Grilled Salmon",
        "description": "Charred lemon, seasonal greens",
        "price": 16,
        "allergens": ["fish"],
        "mayContain": ["nuts"],
        "dietary": ["gluten-free", "dairy-free"],
        "calories": 520,
        "spicy": 0,
        "chefPick": true,
        "available": true
      },
      {
        "name": "Flat White",
        "variants": [
          { "label": "Regular", "price": 3.6 },
          { "label": "Large", "price": 4.2 }
        ],
        "allergens": ["milk"],
        "dietary": ["vegetarian"]
      }
    ]
  }
]
```

- **Allergen codes** (the 14 EU/UK allergens): `celery`, `gluten`
  (cereals containing gluten), `crustaceans`, `eggs`, `fish`, `lupin`,
  `milk`, `molluscs`, `mustard`, `nuts` (tree nuts), `peanuts`, `sesame`,
  `soya`, `sulphites`.
- **Dietary tags:** `vegetarian`, `vegan`, `gluten-free`, `dairy-free`,
  `halal`, `kosher`.
- `price` or `variants` (size options) is required; `description`,
  `allergens`, `mayContain`, `dietary`, `calories`, `spicy` (0–3),
  `chefPick` and `available` (set `false` for sold out) are optional.
- Settings validation blocks common mislabelling: a dish tagged
  gluten-free cannot list gluten, dairy-free cannot list milk, vegan
  cannot list egg/milk/fish/crustaceans/molluscs, and an allergen cannot
  be both "contains" and "may contain".

### Worked example — bakery counter

```json
[
  {
    "name": "Bakes",
    "items": [
      { "name": "Sourdough Loaf", "price": 5.5, "allergens": ["gluten"],
        "mayContain": ["sesame", "soya"], "dietary": ["vegan"] },
      { "name": "Almond Croissant", "price": 4.25,
        "allergens": ["gluten", "eggs", "milk", "nuts"],
        "dietary": ["vegetarian"], "calories": 410, "chefPick": true },
      { "name": "Flourless Chocolate Cake", "price": 4.75,
        "allergens": ["eggs", "milk"], "mayContain": ["nuts"],
        "dietary": ["vegetarian", "gluten-free"] }
    ]
  }
]
```

## Twig API

```twig
{# Full config for custom templates #}
{% set config = craft.allergenMenuBoard.config() %}

{# Filter server-side — same rules as the widget #}
{% set safe = craft.allergenMenuBoard.filter({
    hideAllergens: ['nuts', 'peanuts'],
    dietary: ['vegan'],
    search: 'soup',
    onlyAvailable: true,
    maxPrice: 12
}) %}
{# safe.sections, safe.shownCount, safe.totalCount #}

{# Counts for badges: totalCount, availableCount, dietaryCounts,
   allergensPresent #}
{% set summary = craft.allergenMenuBoard.summary() %}

{# schema.org Menu JSON-LD #}
{{ craft.allergenMenuBoard.schemaJsonLd({ url: entry.url }) }}
```

Filter options: `hideAllergens` (codes), `hideMayContain` (default
`true` — may-contain traces are hidden too; set `false` only if you
understand the risk), `dietary` (dish must carry **all** listed tags),
`search`, `onlyAvailable`, `maxPrice` (against the lowest variant price).

## FAQ

**Does it need Craft Commerce?** No. It is a menu display and filtering
plugin, not ordering or payment. Pair it with your own ordering/enquiry
flow if you take orders online.

**Can guests order from the menu?** Not in this plugin — deliberately.
It answers "what can I safely eat here?" and gives search engines a
structured menu. Online ordering needs payments, stock and fulfilment,
which belong in Commerce or a dedicated ordering system.

**QR code for tables?** Point any QR generator at the page where you
render the widget; the menu is mobile-friendly and printable. The plugin
does not generate QR images itself.

**Is the allergen list complete for my country?** It uses the 14
allergens that must be declared under EU/UK law (Regulation (EU)
No 1169/2011), which covers the major allergens recognised in most
jurisdictions. You remain responsible for compliance where you trade.

**Does it store visitor data or call external services?** No. Filtering
runs locally in the browser with dependency-free JS; there are no
cookies, analytics or network requests.

**Can I style it?** Yes — the widget uses plain `amb-` prefixed classes
and a small stylesheet you can override or replace.

## Support

Issues: https://github.com/georgecstead/craft-allergen-menu-board/issues

## License

Proprietary — see LICENSE.md (Craft License). One production environment
per licensed copy.

---

*AI assistance disclosure: this plugin was developed with AI assistance,
then unit-tested (PHP + JS parity tests), linted, and live-install
tested on Craft CMS 5 before release. Allergen data shown on a site is
entered and owned by that site's operator.*
