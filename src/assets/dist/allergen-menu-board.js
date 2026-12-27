/* Allergen Menu Board widget. Mirrors MenuBoard.php filter logic exactly;
   no network calls, no tracking, nothing stored. */
(function () {
  'use strict';

  var ALLERGENS = {
    celery: 'Celery', gluten: 'Cereals containing gluten',
    crustaceans: 'Crustaceans', eggs: 'Eggs', fish: 'Fish', lupin: 'Lupin',
    milk: 'Milk', molluscs: 'Molluscs', mustard: 'Mustard', nuts: 'Tree nuts',
    peanuts: 'Peanuts', sesame: 'Sesame', soya: 'Soya',
    sulphites: 'Sulphur dioxide / sulphites'
  };
  var DIETARY = {
    vegetarian: 'Vegetarian', vegan: 'Vegan', 'gluten-free': 'Gluten-free',
    'dairy-free': 'Dairy-free', halal: 'Halal', kosher: 'Kosher'
  };

  function round2(n) {
    var sign = n < 0 ? -1 : 1;
    return sign * Math.round(Math.abs(n) * 100 + 1e-6) / 100;
  }
  function known(list, table) {
    return (Array.isArray(list) ? list : []).filter(function (code) {
      return Object.prototype.hasOwnProperty.call(table, code);
    });
  }
  function normaliseItem(item) {
    var variants = (Array.isArray(item.variants) ? item.variants : []).map(function (v) {
      return { label: String(v.label || '').trim(), price: round2(+v.price || 0) };
    });
    var price = typeof item.price === 'number' || (typeof item.price === 'string' && item.price !== '' && !isNaN(+item.price))
      ? round2(+item.price)
      : (variants.length ? Math.min.apply(null, variants.map(function (v) { return v.price; })) : 0);
    return {
      name: String(item.name || '').trim(),
      description: String(item.description || '').trim(),
      price: price,
      variants: variants,
      allergens: known(item.allergens, ALLERGENS),
      mayContain: known(item.mayContain, ALLERGENS),
      dietary: known(item.dietary, DIETARY),
      calories: typeof item.calories === 'number' ? Math.round(item.calories) : null,
      spicy: Math.max(0, Math.min(3, parseInt(item.spicy, 10) || 0)),
      chefPick: !!item.chefPick,
      available: item.available === undefined ? true : !!item.available
    };
  }
  function normaliseSections(config) {
    return (Array.isArray(config.sections) ? config.sections : []).map(function (section) {
      return {
        name: String(section.name || '').trim(),
        note: String(section.note || '').trim(),
        items: (Array.isArray(section.items) ? section.items : []).map(normaliseItem)
      };
    });
  }
  function intersects(a, b) {
    return a.some(function (x) { return b.indexOf(x) !== -1; });
  }

  /* Same options and result shape as MenuBoard::filter() in PHP. */
  function filterMenu(config, options) {
    options = options || {};
    var hide = known(options.hideAllergens, ALLERGENS);
    var hideMayContain = options.hideMayContain === undefined ? true : !!options.hideMayContain;
    var dietary = known(options.dietary, DIETARY);
    var search = String(options.search || '').trim().toLowerCase();
    var onlyAvailable = !!options.onlyAvailable;
    var maxPrice = typeof options.maxPrice === 'number' ? options.maxPrice : null;

    var sections = [], total = 0, shown = 0;
    normaliseSections(config).forEach(function (section) {
      var kept = [];
      section.items.forEach(function (item) {
        total++;
        if (intersects(hide, item.allergens)) return;
        if (hideMayContain && intersects(hide, item.mayContain)) return;
        if (!dietary.every(function (tag) { return item.dietary.indexOf(tag) !== -1; })) return;
        if (search && (item.name + ' ' + item.description).toLowerCase().indexOf(search) === -1) return;
        if (onlyAvailable && !item.available) return;
        if (maxPrice !== null && item.price > maxPrice) return;
        kept.push(item);
        shown++;
      });
      if (kept.length) sections.push({ name: section.name, note: section.note, items: kept });
    });
    return { sections: sections, totalCount: total, shownCount: shown };
  }

  function formatPrice(price, symbol) {
    var parts = (+price).toFixed(2).split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    var formatted = parts[1] === '00' ? parts[0] : parts.join('.');
    return (symbol || '$') + formatted;
  }

  function esc(text) {
    return String(text).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function renderMenu(config, result) {
    if (!result.sections.length) {
      return '<p class="amb-empty">No dishes match those filters. Try removing one.</p>';
    }
    return result.sections.map(function (section) {
      var items = section.items.map(function (item) {
        var price = item.variants.length
          ? item.variants.map(function (v) {
              return esc(v.label) + ' ' + esc(config.currencySymbol) + v.price.toFixed(2);
            }).join(' · ')
          : esc(config.currencySymbol) + item.price.toFixed(2);
        var meta = [];
        if (config.showCalories && item.calories !== null) meta.push(item.calories + ' kcal');
        if (item.spicy) meta.push('🌶'.repeat(item.spicy));
        item.dietary.forEach(function (tag) { meta.push(DIETARY[tag]); });
        return '<li class="amb-item' + (item.available ? '' : ' amb-sold-out') + '">'
          + '<div class="amb-item-head"><strong>' + esc(item.name) + '</strong>'
          + (item.chefPick ? ' <span class="amb-badge">Chef’s pick</span>' : '')
          + (item.available ? '' : ' <span class="amb-badge amb-badge-out">Sold out</span>')
          + ' <span class="amb-price">' + price + '</span></div>'
          + (item.description ? '<p>' + esc(item.description) + '</p>' : '')
          + (meta.length ? '<p class="amb-meta">' + esc(meta.join(' · ')) + '</p>' : '')
          + (item.allergens.length
              ? '<p class="amb-allergens">Contains: '
                + esc(item.allergens.map(function (c) { return ALLERGENS[c]; }).join(', ')) + '</p>' : '')
          + (item.mayContain.length
              ? '<p class="amb-may-contain">May contain: '
                + esc(item.mayContain.map(function (c) { return ALLERGENS[c]; }).join(', ')) + '</p>' : '')
          + '</li>';
      }).join('');
      return '<h3>' + esc(section.name) + '</h3>'
        + (section.note ? '<p class="amb-note">' + esc(section.note) + '</p>' : '')
        + '<ul class="amb-items">' + items + '</ul>';
    }).join('');
  }

  function init(root) {
    var config;
    try { config = JSON.parse(root.getAttribute('data-amb-config')); } catch (e) { return; }
    var form = root.querySelector('.amb-filters');
    var menuEl = root.querySelector('[data-amb-menu]');
    var countEl = root.querySelector('[data-amb-count]');
    var printBtn = root.querySelector('[data-amb-print]');
    if (!form || !menuEl) return;

    function checked(name) {
      return Array.prototype.map.call(
        form.querySelectorAll('input[name="' + name + '"]:checked'),
        function (input) { return input.value; }
      );
    }
    function render() {
      var result = filterMenu(config, {
        hideAllergens: checked('hideAllergens'),
        dietary: checked('dietary'),
        search: form.querySelector('input[name="search"]').value,
        onlyAvailable: !!form.querySelector('input[name="onlyAvailable"]:checked')
      });
      menuEl.innerHTML = renderMenu(config, result);
      if (countEl) {
        countEl.textContent = 'Showing ' + result.shownCount + ' of ' + result.totalCount + ' dishes';
      }
    }
    form.addEventListener('input', render);
    form.addEventListener('submit', function (e) { e.preventDefault(); render(); });
    if (printBtn) printBtn.addEventListener('click', function () { window.print(); });
  }

  if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-amb-root]').forEach(init);
  }
  if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
      filterMenu: filterMenu, formatPrice: formatPrice,
      normaliseSections: normaliseSections, ALLERGENS: ALLERGENS, DIETARY: DIETARY
    };
  }
})();
