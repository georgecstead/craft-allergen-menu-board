# Deep testing proof — Allergen Menu Board 1.0.0 (2026-12-27)

- Unit tests: PHP `tests/run.php` 52/52 pass (validation edge cases,
  mislabelling cross-checks, filter incl. may-contain default-hide,
  dietary ALL-tags, search, maxPrice boundary, summary, price format,
  schema JSON-LD incl. sold-out no-offer). JS `tests/run.js` 19/19 pass
  (same fixture, parity with PHP filter).
- `php -l` clean on all 6 PHP files.
- Live install: real Craft CMS 5 + MariaDB harness
  (~/workspace/live-test/craft-site), composer path repo,
  `php craft plugin/install allergen-menu-board` success, listed
  Installed/Enabled v1.0.0 alongside Servings Quote 1.1.1 /
  Preorder Slots 1.0.1.
- Settings: validate=yes, savePluginSettings=ok, CP settings template
  rendered 6,119 bytes with businessName field.
- BUG FOUND by live test: widget used Twig `repeat` filter (does not
  exist) → HTTP 500. Fixed to a for-loop before any publish; retest
  HTTP 200, 21,851 bytes.
- Front end after fix: widget rendered (4 dishes, "Showing 4 of 4",
  Contains/May contain lines, chef's pick, prices), CSS+JS assets
  enqueued from cpresources, server-side filter hide-milk shown=2/4,
  summary total=4 vegan=1, schema.org Menu JSON-LD present with offers.
  Existing plugins unaffected (Servings Quote calc ok=1 total=1050).
- Security/privacy: no external requests, no visitor data stored, JS
  escapes all dish text, JSON-LD encoded with HEX_TAG/HEX_AMP, config
  JSON attribute-escaped in widget.
- Not tested: real browser click-through of JS filters (logic covered by
  Node parity tests + server render), Craft 4 (declared ^5.0.0 only),
  screenshots (none claimed in listing).
