# Release Notes for Allergen Menu Board

## 1.0.0 - 2026-12-27

### Added
- Menu board widget (`craft.allergenMenuBoard.render()`) for restaurants,
  cafés and bakeries: sections and dishes with prices or size variants,
  descriptions, calories, spice level, chef's-pick and sold-out states.
- The 14 allergens that must be declared under EU/UK food law, plus
  may-contain traces, shown per dish with an allergen key.
- Guest filtering with no page reload: hide dishes containing (or that may
  contain) chosen allergens, show only dietary tags (vegetarian, vegan,
  gluten-free, dairy-free, halal, kosher), search, available-only, and a
  print view. Dependency-free JS mirrors the tested PHP logic; no visitor
  data stored and no external requests.
- Control-panel settings with validated menu JSON, including mislabelling
  cross-checks (a gluten-free dish cannot list gluten, a vegan dish cannot
  list egg/milk/fish, and similar).
- Server-side `craft.allergenMenuBoard.filter()`, `summary()` and
  `schemaJsonLd()` (schema.org Menu/MenuSection/MenuItem with offers,
  suitableForDiet and calories) for custom templates.
