// Node tests for the frontend filter mirror (parity with MenuBoard.php):
// node tests/run.js
'use strict';
const { filterMenu, formatPrice } = require('../src/assets/dist/allergen-menu-board.js');

let pass = 0, fail = 0;
function check(name, ok, extra) {
  if (ok) { pass++; } else { fail++; console.log('FAIL: ' + name, extra ?? ''); }
}

const config = {
  businessName: 'Test Kitchen', currencySymbol: '$', currencyCode: 'USD',
  sections: [
    { name: 'Starters', items: [
      { name: 'Tomato Soup', description: 'Basil oil', price: 6.5,
        allergens: ['gluten'], mayContain: ['celery'], dietary: ['vegan'], calories: 240 },
      { name: 'Prawn Cocktail', price: 9, allergens: ['crustaceans', 'eggs'], dietary: [] }
    ]},
    { name: 'Mains', note: 'Served all day', items: [
      { name: 'Grilled Salmon', price: 16, allergens: ['fish'],
        dietary: ['gluten-free', 'dairy-free'], calories: 520, chefPick: true },
      { name: 'Mushroom Risotto', price: 13.5, allergens: ['milk', 'celery'],
        dietary: ['vegetarian', 'gluten-free'], spicy: 1 },
      { name: 'Sold Out Stew', price: 11, allergens: [],
        dietary: ['vegan', 'gluten-free'], available: false }
    ]},
    { name: 'Drinks', items: [
      { name: 'Flat White', variants: [
          { label: 'Regular', price: 3.6 }, { label: 'Large', price: 4.2 }],
        allergens: ['milk'], dietary: ['vegetarian'] }
    ]}
  ]
};

const all = filterMenu(config);
check('no filter shows all', all.shownCount === 6 && all.totalCount === 6, all);
check('all sections kept', all.sections.length === 3);

const noMilk = filterMenu(config, { hideAllergens: ['milk'] });
check('hide milk removes risotto + flat white', noMilk.shownCount === 4, noMilk.shownCount);
check('empty Drinks section dropped', noMilk.sections.length === 2);

check('may-contain hidden by default',
  filterMenu(config, { hideAllergens: ['celery'] }).shownCount === 4);
check('hideMayContain=false keeps soup',
  filterMenu(config, { hideAllergens: ['celery'], hideMayContain: false }).shownCount === 5);

check('vegan filter', filterMenu(config, { dietary: ['vegan'] }).shownCount === 2);
check('dietary requires ALL tags',
  filterMenu(config, { dietary: ['vegan', 'gluten-free'] }).shownCount === 1);

check('search case-insensitive', filterMenu(config, { search: 'SOUP' }).shownCount === 1);
check('search matches description', filterMenu(config, { search: 'basil' }).shownCount === 1);
const none = filterMenu(config, { search: 'pizza' });
check('search no match', none.shownCount === 0 && none.sections.length === 0);

check('onlyAvailable hides sold out',
  filterMenu(config, { onlyAvailable: true }).shownCount === 5);
check('maxPrice uses lowest variant',
  filterMenu(config, { maxPrice: 10 }).shownCount === 3);
check('maxPrice boundary inclusive',
  filterMenu(config, { maxPrice: 6.5 }).shownCount === 2);
check('unknown filter codes ignored',
  filterMenu(config, { hideAllergens: ['kiwi'], dietary: ['keto'] }).shownCount === 6);
check('combined filters',
  filterMenu(config, { hideAllergens: ['milk'], dietary: ['gluten-free'] }).shownCount === 2);

check('format whole price', formatPrice(16, '$') === '$16');
check('format decimal price', formatPrice(6.5, '£') === '£6.50');
check('format thousands', formatPrice(1234.5, '$') === '$1,234.50');

console.log(`JS: ${pass} passed, ${fail} failed`);
process.exit(fail > 0 ? 1 : 0);
