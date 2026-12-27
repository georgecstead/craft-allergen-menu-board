<?php

namespace georgecstead\allergenmenuboard;

use Craft;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterTemplateRootsEvent;
use craft\web\twig\variables\CraftVariable;
use craft\web\View;
use georgecstead\allergenmenuboard\models\Settings;
use georgecstead\allergenmenuboard\variables\AllergenMenuBoardVariable;
use yii\base\Event;

/**
 * Allergen Menu Board — restaurant/café/bakery menu with the 14 EU
 * allergens, may-contain traces, dietary tags, guest filtering and
 * schema.org Menu JSON-LD, without Craft Commerce. No visitor data is
 * stored and the widget makes no external requests.
 */
class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';
    public bool $hasCpSettings = true;
    public bool $hasCpSection = false;

    public static function config(): array
    {
        return ['components' => []];
    }

    public function init(): void
    {
        parent::init();

        // Site template root so the widget renders on the front end
        // (Craft only auto-registers the CP template root for plugins).
        Event::on(
            View::class,
            View::EVENT_REGISTER_SITE_TEMPLATE_ROOTS,
            function (RegisterTemplateRootsEvent $event): void {
                $event->roots['allergen-menu-board'] = $this->getBasePath() . DIRECTORY_SEPARATOR . 'templates';
            }
        );

        Event::on(
            CraftVariable::class,
            CraftVariable::EVENT_INIT,
            static function (Event $event): void {
                /** @var CraftVariable $variable */
                $variable = $event->sender;
                $variable->set('allergenMenuBoard', AllergenMenuBoardVariable::class);
            }
        );
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate(
            'allergen-menu-board/settings',
            ['settings' => $this->getSettings()]
        );
    }
}
