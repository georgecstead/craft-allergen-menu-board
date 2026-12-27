<?php

namespace georgecstead\allergenmenuboard\variables;

use Craft;
use georgecstead\allergenmenuboard\assets\AllergenMenuBoardAsset;
use georgecstead\allergenmenuboard\Plugin;
use georgecstead\allergenmenuboard\services\MenuBoard;
use Twig\Markup;

class AllergenMenuBoardVariable
{
    /** Full plugin config (menu sections, currency, disclaimer). */
    public function config(): array
    {
        return Plugin::getInstance()->getSettings()->toConfig();
    }

    /**
     * Filtered menu, same logic as the frontend widget:
     *
     * {{ craft.allergenMenuBoard.filter({hideAllergens: ['nuts','peanuts'],
     *    dietary: ['vegan'], search: 'soup'}) }}
     */
    public function filter(array $options = []): array
    {
        return MenuBoard::filter($this->config(), $options);
    }

    /** Totals, per-dietary counts and allergens present, for badges. */
    public function summary(): array
    {
        return MenuBoard::summary($this->config());
    }

    /**
     * schema.org Menu JSON-LD ready for a <script type="application/ld+json">
     * tag: {{ craft.allergenMenuBoard.schemaJsonLd({url: entry.url}) }}
     */
    public function schemaJsonLd(array $options = []): Markup
    {
        $json = json_encode(
            MenuBoard::schemaJsonLd($this->config(), $options),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
        );
        return new Markup($json === false ? '{}' : $json, Craft::$app->charset);
    }

    /**
     * Render the menu board widget. Options: heading, intro, idPrefix.
     *
     * {{ craft.allergenMenuBoard.render() }}
     */
    public function render(array $options = []): Markup
    {
        $view = Craft::$app->getView();
        $view->registerAssetBundle(AllergenMenuBoardAsset::class);
        $config = $this->config();

        $html = $view->renderTemplate('allergen-menu-board/widget', [
            'config' => $config,
            'menu' => MenuBoard::filter($config),
            'summary' => MenuBoard::summary($config),
            'allergens' => MenuBoard::ALLERGENS,
            'dietary' => MenuBoard::DIETARY,
            'heading' => $options['heading'] ?? 'Menu',
            'intro' => $options['intro'] ?? 'Filter by the allergens you avoid or the diet you follow.',
            'idPrefix' => $options['idPrefix'] ?? 'allergen-menu-board',
        ]);

        return new Markup($html, Craft::$app->charset);
    }
}
