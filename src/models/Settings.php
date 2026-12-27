<?php

namespace georgecstead\allergenmenuboard\models;

use craft\base\Model;
use georgecstead\allergenmenuboard\services\MenuBoard;

/**
 * Allergen Menu Board settings, edited in Settings → Plugins.
 * The menu is stored as validated JSON so agencies can version it in
 * project config; validation reuses MenuBoard::validateConfig(), the same
 * rules the widget uses, including mislabelling cross-checks.
 */
class Settings extends Model
{
    public string $businessName = '';
    public string $currencySymbol = '$';
    public string $currencyCode = 'USD';
    public bool $showCalories = true;
    public bool $showAllergenKey = true;
    public string $disclaimer = 'Allergen information is provided by the kitchen and may change with ingredients and suppliers. Dishes are prepared in an environment that handles allergens, so traces cannot be ruled out. Please tell us about any allergy before ordering.';

    /** @var string JSON list of sections {name, note, items[]} */
    public string $menuJson = '[{"name":"Starters","items":[{"name":"Tomato Soup","description":"Slow-cooked tomatoes, basil oil, sourdough crisp","price":6.5,"allergens":["gluten"],"mayContain":["celery"],"dietary":["vegan"],"calories":240}]},{"name":"Mains","items":[{"name":"Grilled Salmon","description":"Charred lemon, seasonal greens","price":16,"allergens":["fish"],"dietary":["gluten-free","dairy-free"],"calories":520,"chefPick":true},{"name":"Mushroom Risotto","description":"Wild mushrooms, parmesan, truffle oil","price":13.5,"allergens":["milk","celery"],"dietary":["vegetarian","gluten-free"],"calories":610}]},{"name":"Desserts","items":[{"name":"Chocolate Brownie","description":"Warm brownie, vanilla ice cream","price":7,"allergens":["gluten","eggs","milk"],"mayContain":["nuts","peanuts"],"dietary":["vegetarian"],"calories":480}]}]';

    public function rules(): array
    {
        return [
            [['currencySymbol', 'currencyCode'], 'required'],
            [['currencyCode'], 'string', 'length' => 3],
            [['showCalories', 'showAllergenKey'], 'boolean'],
            [['menuJson'], 'validateMenuJson'],
        ];
    }

    public function validateMenuJson(string $attribute): void
    {
        $decoded = json_decode($this->menuJson, true);
        if (!is_array($decoded)) {
            $this->addError($attribute, 'Menu must be a JSON list of sections, each with name and items.');
            return;
        }
        foreach (MenuBoard::validateConfig($this->toConfig()) as $error) {
            $this->addError($attribute, $error);
        }
    }

    /** Config array consumed by MenuBoard and the frontend widget. */
    public function toConfig(): array
    {
        return [
            'businessName' => $this->businessName,
            'currencySymbol' => $this->currencySymbol,
            'currencyCode' => strtoupper($this->currencyCode),
            'showCalories' => $this->showCalories,
            'showAllergenKey' => $this->showAllergenKey,
            'disclaimer' => $this->disclaimer,
            'sections' => json_decode($this->menuJson, true) ?: [],
        ];
    }
}
