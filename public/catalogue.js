const byId = id => document.getElementById(id);
const catalogueRoot = document.documentElement;
const catalogueFeedUrl = catalogueRoot.dataset.catalogueFeed || 'catalogue-feed.php';
const catalogueSeedUrl = catalogueRoot.dataset.catalogueSeed || 'catalogue-seed.js';
const catalogueMediaBase = catalogueRoot.dataset.mediaBase || document.baseURI;
const mediaUrl = path => new URL(path, catalogueMediaBase).href;
const inlineData = byId('catalogue-data');
if (inlineData) {
  document.querySelector('.wordmark').href = location.href.split('#', 1)[0];
  startCatalogue(JSON.parse(inlineData.textContent));
} else {
  loadCatalogueData().then(data => {
    if (data) {
      startCatalogue(data);
    } else {
      byId('catalogue-loading')?.remove();
      byId('catalogue').insertAdjacentHTML('afterbegin', '<div class="category-panel" role="status">بارگذاری کاتالوگ انجام نشد. صفحه را دوباره باز کنید.</div>');
    }
  });
}

function loadCatalogueData() {
  const local = location.protocol === 'file:';
  return new Promise(resolve => {
    const source = document.createElement('script');
    source.src = local ? catalogueSeedUrl : catalogueFeedUrl;
    source.async = true;
    source.onload = () => resolve(local ? window.catalogueSeed : window.catalogueData);
    source.onerror = () => resolve(null);
    document.head.append(source);
  });
}

function startCatalogue(data) {
  byId('catalogue-loading')?.remove();
  const {brands, categories, images, products: records} = data;
  const directory = byId('catalogue');
  directory.insertAdjacentHTML('afterbegin', `
    <div class="category-panel">
      <header class="brands-header"><h2 id="brands-title" data-i18n>برندها</h2></header>
      <form id="brand-tools" class="brand-tools" role="search" aria-label="جست‌وجوی کاتالوگ" data-i18n-label>
        <label class="brand-field" for="brand-search"><span data-i18n>جست‌وجو</span><input id="brand-search" type="search" placeholder="نام برند، دسته یا محصول" data-i18n-placeholder autocomplete="off" enterkeyhint="search" maxlength="120" aria-controls="search-suggestions"></label>
        <button type="submit" class="search-submit" data-i18n>جست‌وجو</button>
        <button type="button" class="clear-brand" id="clear-search" data-i18n hidden>پاک کردن</button>
        <div id="search-suggestions" class="search-suggestions" aria-label="پیشنهادهای جست‌وجو" data-i18n-label hidden></div>
      </form>
      <p class="catalogue-status" id="brand-status" role="status"></p>
      <section class="search-product-results" id="search-product-results" aria-labelledby="search-product-title" hidden>
        <h3 id="search-product-title" data-i18n>محصولات</h3>
        <ul class="search-product-list" id="search-product-list"></ul>
      </section>
      <div class="brand-rail" id="brand-rail"></div>
    </div>`);
  directory.insertAdjacentHTML('afterend', `
    <section class="shelf shell" id="shelf" aria-labelledby="shelf-title" hidden>
      <header class="shelf-hero">
        <div class="shelf-brand-mark" id="shelf-logo"></div>
        <div class="shelf-identity">
          <h1 id="shelf-title" tabindex="-1"></h1>
          <span class="shelf-count" id="product-count"></span>
        </div>
      </header>
      <div class="shelf-header" id="shelf-header">
        <button class="shelf-back" id="shelf-back" type="button" aria-label="بازگشت به برندها" data-i18n data-i18n-label>برندها</button>
        <nav class="shelf-path" id="shelf-path" aria-label="مسیر دسته‌بندی" data-i18n-label></nav>
        <div class="shelf-search">
          <input id="shelf-search" type="search" placeholder="جست‌وجو در محصولات" data-i18n-placeholder aria-label="جست‌وجو در محصولات" data-i18n-label autocomplete="off" enterkeyhint="search" maxlength="120">
        </div>
      </div>
      <div id="shelf-products"></div>
    </section>`);
  document.body.insertAdjacentHTML('beforeend', `
    <dialog class="product-dialog" id="product-dialog" aria-labelledby="product-dialog-title">
      <div class="product-dialog-inner">
        <header class="product-dialog-header">
          <span data-i18n>جزئیات محصول</span>
          <form method="dialog">
            <button class="product-close" type="submit" aria-label="بستن جزئیات محصول" data-i18n-label autofocus>×</button>
          </form>
        </header>
        <div class="product-dialog-body">
          <div class="product-photo" id="detail-photo" role="img"></div>
          <div class="product-dialog-copy">
            <p class="product-path" id="detail-path"></p>
            <h2 id="product-dialog-title" dir="auto"></h2>
            <p class="product-availability" id="detail-availability" data-i18n hidden>ناموجود</p>
            <p class="detail-description" id="detail-description" dir="auto"></p>
            <dl class="product-specs">
              <div><dt data-i18n>برند</dt><dd id="detail-brand"></dd></div>
              <div id="detail-type-row"><dt data-i18n>گروه محصول</dt><dd id="detail-type"></dd></div>
              <div id="detail-model-row"><dt data-i18n>مدل یا کد کالا</dt><dd id="detail-model"></dd></div>
            </dl>
            <p class="sample-note" id="detail-sample" data-i18n>تصویر و مشخصات نمونهٔ کاتالوگ</p>
          </div>
        </div>
      </div>
    </dialog>`);

  const landing = document.querySelector('.landing');
  const shelf = byId('shelf');
  const shelfPath = byId('shelf-path');
  const shelfBack = byId('shelf-back');
  const products = byId('shelf-products');
  const search = byId('brand-search');
  const searchForm = byId('brand-tools');
  const suggestions = byId('search-suggestions');
  const productResults = byId('search-product-results');
  const productResultList = byId('search-product-list');
  const clearSearch = byId('clear-search');
  const productDialog = byId('product-dialog');
  const shelfSearch = byId('shelf-search');
  const productPlaceholder = mediaUrl('assets/product-placeholder.jpg');
  const numberFormats = {fa: new Intl.NumberFormat('fa-IR'), en: new Intl.NumberFormat('en')};
  const languagePicker = byId('language-picker');
  const languageTrigger = languagePicker.querySelector('summary');
  const languageOptions = [...languagePicker.querySelectorAll('[data-language]')];
  const languageKey = 'arsam-catalogue-language';
  const titleParts = document.title.split(' | ');
  const textLabels = [...document.querySelectorAll('[data-i18n]')].map(node => [node, node.textContent]);
  const attributeLabels = [['data-i18n-label', 'aria-label'], ['data-i18n-placeholder', 'placeholder']].flatMap(([marker, attribute]) =>
    [...document.querySelectorAll(`[${marker}]`)].map(node => [node, attribute, node.getAttribute(attribute)]));
  let language = 'fa';
  let visibleBrands;
  let visibleProducts = [];
  let shelfView;
  let selectedLabel = '';
  let openedCard;
  let returnScroll = 0;
  let formTapped = false;

  function element(tag, text, className) {
    const node = document.createElement(tag);
    if (text) node.textContent = text;
    if (className) node.className = className;
    return node;
  }

  function translate(text) {
    return language === 'en' ? englishCatalogueText.get(text) ?? text : text;
  }

  function translatePath(path) {
    return path.split(' › ').map(translate).join(' › ');
  }

  function formatCount(count, persian, english, plural = english + 's') {
    const unit = language === 'fa' ? persian : count === 1 ? english : plural;
    return `${numberFormats[language].format(count)} ${unit}`;
  }

  function normalize(value) {
    return value.normalize('NFKC')
      .replace(/[يى]/g, 'ی').replace(/ك/g, 'ک')
      .replace(/[۰-۹]/g, digit => String(digit.charCodeAt(0) - 1776))
      .replace(/[٠-٩]/g, digit => String(digit.charCodeAt(0) - 1632))
      .replace(/[\u064b-\u065f\u0670ـ\u200c\u200d]/g, '')
      .replace(/[^\p{L}\p{N}]+/gu, ' ').trim()
      .toLowerCase();
  }

  function searchableText(...values) {
    return normalize(values.flatMap(value => englishCatalogueText.has(value) ? [value, englishCatalogueText.get(value)] : [value]).join(' '));
  }

  function oneEditAway(word, query) {
    if (Math.abs(word.length - query.length) > 1) return false;
    if (word.length > query.length) [word, query] = [query, word];
    let i = 0;
    while (i < word.length && word[i] === query[i]) i++;
    if (word.length !== query.length) return word.slice(i) === query.slice(i + 1);
    return word.slice(i + 1) === query.slice(i + 1)
      || (word[i] === query[i + 1] && word[i + 1] === query[i] && word.slice(i + 2) === query.slice(i + 2));
  }

  function categoryInfo(id, group) {
    const trail = new Set();
    const names = [];
    let owner;
    for (let current = id; categories[current] && !trail.has(current); current = categories[current].parent) {
      const category = categories[current];
      trail.add(current);
      names.push(category.name);
      owner = category.brand;
    }
    names.reverse();
    return {...group, id, trail, owner, path: names.join(' › '), text: searchableText(...names)};
  }

  const categoryIndex = new Map(Object.entries(categories).map(([id, group]) => [id, categoryInfo(id, group)]));
  const brandIndex = new Map(Object.entries(brands).map(([id, brand]) => [id, {
    ...brand, id, text: searchableText(brand.name, id), items: [], categories: new Map(),
  }]));
  for (const [id, item] of Object.entries(records)) {
    const brand = brandIndex.get(item.brand);
    const group = categoryIndex.get(item.category);
    if (!brand || !group) continue;
    brand.items.push({...item, id, group, text: `${searchableText(item.name, item.type, item.model, item.code)} ${group.text}`});
    for (const categoryId of group.trail) brand.categories.set(categoryId, categoryIndex.get(categoryId));
  }
  for (const group of categoryIndex.values()) {
    brandIndex.get(group.owner)?.categories.set(group.id, group);
  }

  function findMatches(value) {
    const query = normalize(value);
    const result = {brands: [], categories: [], products: []};
    if (!query) return result;

    const words = query.split(' ');
    const compact = query.replaceAll(' ', '');
    const matches = text => text.replaceAll(' ', '').includes(compact)
      || words.every(word => text.includes(word) || (word.length >= 4 && text.split(' ').some(part => oneEditAway(part, word))));
    for (const brand of brandIndex.values()) {
      const wholeBrand = matches(brand.text);
      const inBrand = text => matches(wholeBrand ? text : `${brand.text} ${text}`);
      const groups = [...brand.categories.values()].filter(group => inBrand(group.text));
      const items = brand.items.filter(item => inBrand(item.text));
      if (wholeBrand || groups.length || items.length) {
        result.brands.push({brand, items: wholeBrand ? brand.items : items, wholeBrand});
      }
      for (const group of groups) result.categories.push({brand, group});
      for (const item of items) result.products.push({brand, item});
    }
    return result;
  }

  function renderBrands(entries = [...brandIndex.values()].map(brand => ({brand, items: brand.items})), label = '') {
    visibleBrands = {entries, label};
    const cards = [];
    for (const {brand, items} of entries) {
      const card = element('button', '', 'brand-card');
      card.type = 'button';
      card.dataset.brand = brand.id;
      const logo = element('span', '', 'brand-logo');
      logo.setAttribute('aria-hidden', 'true');
      if (images[brand.image]) setMedia(logo, images[brand.image]);
      else logo.textContent = translate(brand.name).slice(0, 1);
      const name = element('span', translate(brand.name));
      card.append(logo, name);
      card.addEventListener('click', () => openBrand(brand, items, card));
      cards.push(card);
    }
    byId('brand-rail').replaceChildren(...cards);
    const count = cards.length ? formatCount(cards.length, 'برند', 'brand') : translate('نتیجه‌ای پیدا نشد.');
    byId('brand-status').textContent = label ? `${translatePath(label)} · ${count}` : count;
    return cards;
  }

  function closeSuggestions() {
    suggestions.hidden = true;
  }

  function selectSuggestion(label, brand, items, item, category) {
    selectedLabel = label;
    search.value = translatePath(label);
    clearSearch.hidden = false;
    closeSuggestions();
    const [card] = renderBrands([{brand, items}], label);
    const firstResult = renderProductResults(items.map(item => ({brand, item})));
    if (item) {
      openBrand(brand, items, card, item.group);
      showProduct(brand, item.group, item);
    } else if (category) {
      openBrand(brand, brand.items, card, category);
    } else {
      (firstResult ?? card).focus();
    }
  }

  function renderSearchOptions(list, options) {
    list.replaceChildren(...options.map(({label, detail, action, media, product}) => {
      const row = element('li');
      const button = element('button', '', 'search-option');
      button.type = 'button';
      if (product) {
        const thumbnail = element('span', '', 'search-product-photo');
        thumbnail.setAttribute('aria-hidden', 'true');
        setProductPhoto(thumbnail, media);
        button.append(thumbnail);
        button.setAttribute('aria-haspopup', 'dialog');
      }
      const copy = element('span', '', 'search-option-copy');
      copy.append(element('span', label, 'search-option-name'));
      if (detail) copy.append(element('small', detail));
      button.append(copy);
      button.addEventListener('click', action);
      row.append(button);
      return row;
    }));
  }

  function productSearchOption(brand, item, action) {
    return {
      label: translate(item.name),
      detail: [
        translate(brand.name),
        item.model,
        translatePath(item.group.path),
        item.available === false ? translate('ناموجود') : '',
      ].filter(Boolean).join(' · '),
      media: images[item.image],
      product: true,
      action,
    };
  }

  function renderProductResults(results = visibleProducts) {
    visibleProducts = results;
    renderSearchOptions(productResultList, results.map(({brand, item}) =>
      productSearchOption(brand, item, () => showProduct(brand, item.group, item))));
    productResults.hidden = !results.length;
    return productResultList.querySelector('button');
  }

  function suggestionGroup(title, options) {
    if (!options.length) return;
    const list = element('ul');
    renderSearchOptions(list, options);
    suggestions.append(element('p', translate(title)), list);
  }

  function updateSuggestions() {
    clearSearch.hidden = !search.value;
    suggestions.replaceChildren();
    const searchResults = findMatches(search.value);
    suggestionGroup('دسته‌بندی‌ها', searchResults.categories.map(({brand, group}) => ({
      label: translatePath(group.path), detail: translate(brand.name),
      action: () => selectSuggestion(group.path, brand, brand.items.filter(item => item.group.trail.has(group.id)), null, group),
    })));
    suggestionGroup('محصولات', searchResults.products.map(({brand, item}) =>
      productSearchOption(brand, item, () => selectSuggestion(item.name, brand, [item], item))));
    suggestionGroup('برندها', searchResults.brands.filter(result => result.wholeBrand).map(({brand, items}) => ({
      label: translate(brand.name), action: () => selectSuggestion(brand.name, brand, items),
    })));
    suggestions.hidden = !suggestions.childElementCount;
  }

  function setMedia(container, media, fullSize = false) {
    container.replaceChildren();
    container.style.backgroundImage = '';
    container.style.backgroundSize = '';
    container.style.backgroundPosition = '';
    if (!media) return;

    const variant = fullSize ? media.detail : media.preview;
    if (media.rows && !variant) {
      container.style.backgroundImage = 'url("' + mediaUrl(media.path) + '")';
      container.style.backgroundSize = '400% ' + media.rows * 100 + '%';
      container.style.backgroundPosition = (100 * (media.slot % 4) / 3) + '% ' + (100 * Math.floor(media.slot / 4) / (media.rows - 1)) + '%';
      return;
    }

    const image = element('img', '', 'catalogue-image');
    image.alt = '';
    image.loading = fullSize ? 'eager' : 'lazy';
    image.decoding = 'async';
    if (fullSize) image.fetchPriority = 'high';
    image.src = mediaUrl(variant ?? media.path);
    container.append(image);
  }

  // Products without an uploaded photo fall back to the clinic placeholder image.
  function setProductPhoto(container, media, fullSize = false) {
    setMedia(container, media, fullSize);
    if (media) return;
    container.style.backgroundImage = 'url("' + productPlaceholder + '")';
    container.style.backgroundSize = 'contain';
    container.style.backgroundPosition = 'center';
  }

  function showProduct(brand, group, item) {
    const photo = byId('detail-photo');
    setProductPhoto(photo, images[item.image], true);
    photo.setAttribute('aria-label', (language === 'fa' ? 'تصویر ' : 'Image of ') + translate(item.name));
    byId('detail-path').textContent = translatePath(group.path);
    byId('product-dialog-title').textContent = translate(item.name);
    byId('detail-availability').hidden = item.available !== false;
    byId('detail-description').textContent = translate(item.description || '');
    byId('detail-brand').textContent = translate(brand.name);
    byId('detail-type').textContent = translate(item.type || '');
    byId('detail-type-row').hidden = !item.type;
    const model = item.model || item.code || '';
    byId('detail-model').textContent = model;
    byId('detail-model-row').hidden = !model;
    byId('detail-sample').hidden = !item.sample;
    productDialog.showModal();
  }

  function makeProductCard(brand, group, item) {
    const product = element('button', '', 'shelf-product');
    product.type = 'button';
    product.setAttribute('aria-haspopup', 'dialog');
    const photo = element('span', '', 'product-photo');
    photo.setAttribute('aria-hidden', 'true');
    setProductPhoto(photo, images[item.image]);
    const copy = element('span', '', 'shelf-product-copy');
    if (item.type) copy.append(element('small', translate(item.type)));
    copy.append(element('strong', translate(item.name) + (item.sample ? ' ' + translate(brand.name) : '')));
    if (item.available === false) copy.append(element('span', translate('ناموجود'), 'product-availability'));
    const action = element('span', translate('مشاهده جزئیات'), 'product-action');
    action.setAttribute('aria-hidden', 'true');
    copy.append(action);
    product.append(photo, copy);
    product.addEventListener('click', () => showProduct(brand, group, item));
    return product;
  }

  function goToCategory(category) {
    shelfView.category = category;
    shelfView.query = '';
    shelfSearch.value = '';
    renderShelf();
    byId('shelf-title').focus({preventScroll: true});
    window.scrollTo({top: 0, behavior: 'instant'});
  }

  function renderShelf() {
    const {brand, category, children, directItems, counts} = shelfView;
    shelfPath.replaceChildren();
    shelfBack.textContent = translate(category ? 'بازگشت' : 'برندها');
    shelfBack.setAttribute('aria-label', translate(category ? 'بازگشت به سطح قبل' : 'بازگشت به برندها'));

    const trail = category ? [...category.trail].reverse().map(id => categoryIndex.get(id)) : [];
    const levels = [null, ...trail];
    for (const [index, level] of levels.entries()) {
      const label = translate(level?.name ?? brand.name);
      if (index === levels.length - 1) {
        const current = element('span', label);
        current.setAttribute('aria-current', 'page');
        shelfPath.append(current);
      } else {
        const step = element('button', label);
        step.type = 'button';
        step.addEventListener('click', () => goToCategory(level));
        shelfPath.append(step);
        const divider = element('span', '›', 'shelf-path-divider');
        divider.setAttribute('aria-hidden', 'true');
        shelfPath.append(divider);
      }
    }
    shelfPath.scrollLeft = language === 'fa' ? -shelfPath.scrollWidth : shelfPath.scrollWidth;

    const query = normalize(shelfView.query ?? '');
    const subcategories = query ? [] : children.get(category?.id ?? '') ?? [];
    const items = query
      ? shelfView.brand.items.filter(item => item.text.includes(query))
      : directItems.get(category?.id) ?? [];
    products.replaceChildren();

    if (subcategories.length) {
      const section = element('section', '', 'product-group');
      const title = element('h2', translate(category ? 'زیرمجموعه‌ها' : 'دسته‌بندی‌ها'), 'shelf-section-title');
      const grid = element('div', '', 'shelf-category-grid');
      for (const group of subcategories) {
        const card = element('button', '', 'shelf-category');
        card.type = 'button';
        const media = images[group.image];
        if (media) {
          const photo = element('span', '', 'shelf-category-photo');
          photo.setAttribute('aria-hidden', 'true');
          setMedia(photo, media);
          card.append(photo);
        }
        const copy = element('span', '', 'shelf-category-copy');
        const childCount = children.get(group.id)?.length ?? 0;
        const count = counts.get(group.id) ?? 0;
        copy.append(
          element('strong', translate(group.name)),
          element('small', childCount
            ? formatCount(childCount, 'زیرمجموعه', 'subcategory', 'subcategories')
            : formatCount(count, 'محصول', 'product')),
        );
        const arrow = element('span', '›', 'shelf-category-arrow');
        arrow.setAttribute('aria-hidden', 'true');
        card.append(copy, arrow);
        card.addEventListener('click', () => goToCategory(group));
        grid.append(card);
      }
      section.append(title, grid);
      products.append(section);
    }

    if (items.length) {
      const section = element('section', '', 'product-group');
      const grid = element('div', '', 'product-grid');
      for (const item of items) grid.append(makeProductCard(brand, item.group, item));
      section.append(element('h2', translate(query ? 'نتایج جست‌وجو' : 'محصولات'), 'shelf-section-title'), grid);
      products.append(section);
    }

    if (!subcategories.length && !items.length) {
      products.append(element('p', translate(query
        ? 'محصولی با این عبارت پیدا نشد.'
        : category
          ? 'هنوز محصولی در این دسته ثبت نشده است.'
          : 'هنوز محصولی برای این برند ثبت نشده است.'), 'product-group'));
    }

    byId('shelf-logo').replaceChildren(openedCard.firstElementChild.cloneNode(true));
    byId('shelf-title').textContent = translate(category?.name ?? brand.name);
    byId('product-count').textContent = formatCount(query ? items.length : category ? counts.get(category.id) ?? 0 : shelfView.total, 'محصول', 'product');
  }

  function openBrand(brand, items, card, category = null) {
    openedCard = card;
    returnScroll = window.scrollY;
    const groups = items === brand.items ? new Set(brand.categories.keys()) : new Set();
    const directItems = new Map();
    const counts = new Map();
    for (const item of items) {
      if (!directItems.has(item.group.id)) directItems.set(item.group.id, []);
      directItems.get(item.group.id).push(item);
      for (const id of item.group.trail) {
        groups.add(id);
        counts.set(id, (counts.get(id) ?? 0) + 1);
      }
    }
    const children = new Map();
    for (const group of categoryIndex.values()) {
      if (!groups.has(group.id)) continue;
      const parent = groups.has(group.parent) ? group.parent : '';
      if (!children.has(parent)) children.set(parent, []);
      children.get(parent).push(group);
    }
    shelfView = {brand, children, directItems, counts, total: items.length, query: ''};
    directory.hidden = true;
    landing.hidden = true;
    shelf.hidden = false;
    goToCategory(category);
  }

  function applyLanguage(nextLanguage) {
    language = nextLanguage;
    document.documentElement.lang = language;
    document.documentElement.dir = language === 'fa' ? 'rtl' : 'ltr';
    document.title = titleParts.map(translate).join(' | ');
    byId('language-code').textContent = language.toUpperCase();
    for (const option of languageOptions) option.setAttribute('aria-pressed', String(option.dataset.language === language));
    for (const [node, text] of textLabels) {
      const translated = translate(text);
      if (node.textContent !== translated) node.textContent = translated;
    }
    for (const [node, attribute, text] of attributeLabels) node.setAttribute(attribute, translate(text));
    if (selectedLabel) search.value = translatePath(selectedLabel);
    const cards = renderBrands(visibleBrands?.entries, visibleBrands?.label);
    renderProductResults();
    if (shelfView) {
      openedCard = cards.find(card => card.dataset.brand === shelfView.brand.id);
      renderShelf();
    }
  }

  for (const option of languageOptions) {
    option.addEventListener('click', () => {
      const nextLanguage = option.dataset.language;
      if (nextLanguage !== language) {
        closeSuggestions();
        applyLanguage(nextLanguage);
        try {
          localStorage.setItem(languageKey, language);
        } catch {
          // Language switching still works when storage is unavailable.
        }
      }
      languagePicker.open = false;
      languageTrigger.focus();
    });
  }
  document.addEventListener('click', event => {
    if (languagePicker.open && !languagePicker.contains(event.target)) languagePicker.open = false;
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && languagePicker.open) {
      languagePicker.open = false;
      languageTrigger.focus();
    }
  });

  shelfBack.addEventListener('click', () => {
    if (shelfView.category) {
      goToCategory(categoryIndex.get(shelfView.category.parent) ?? null);
      return;
    }
    shelf.hidden = true;
    shelfView = null;
    landing.hidden = false;
    directory.hidden = false;
    openedCard.focus({preventScroll: true});
    window.scrollTo({top: returnScroll, behavior: 'instant'});
  });

  productDialog.addEventListener('click', event => {
    if (event.target === productDialog) productDialog.close();
  });

  searchForm.addEventListener('submit', event => {
    event.preventDefault();
    const query = search.value.trim();
    // Close the mobile keyboard so the results are visible right after searching.
    search.blur();
    closeSuggestions();
    if (normalize(query)) {
      const results = findMatches(query);
      renderBrands(results.brands, query);
      renderProductResults(results.brands.flatMap(({brand, items}) => items.map(item => ({brand, item}))));
    } else {
      renderBrands();
      renderProductResults([]);
    }
  });
  shelfSearch.addEventListener('input', () => {
    if (!shelfView) return;
    shelfView.query = shelfSearch.value;
    renderShelf();
  });
  search.addEventListener('input', () => {
    selectedLabel = '';
    if (!search.value && visibleBrands?.label) {
      renderBrands();
      renderProductResults([]);
    }
    updateSuggestions();
  });
  searchForm.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !suggestions.hidden) {
      event.preventDefault();
      closeSuggestions();
      search.focus();
    }
    if (!['ArrowDown', 'ArrowUp'].includes(event.key) || suggestions.hidden) return;
    const buttons = [...suggestions.querySelectorAll('button')];
    const index = buttons.indexOf(event.target);
    if (event.target !== search && index === -1) return;
    event.preventDefault();
    const next = index === -1 ? (event.key === 'ArrowDown' ? 0 : buttons.length - 1) : index + (event.key === 'ArrowDown' ? 1 : -1);
    (buttons[next] ?? search).focus();
  });
  searchForm.addEventListener('pointerdown', () => {
    formTapped = true;
    setTimeout(() => {
      formTapped = false;
    }, 400);
  });
  searchForm.addEventListener('focusout', event => {
    // Related target is null when the mobile keyboard is dismissed. Only keep the
    // suggestions when the tap is landing on an option inside the form; otherwise
    // closing the keyboard would leave the panel open over the search results.
    if (event.relatedTarget ? searchForm.contains(event.relatedTarget) : formTapped) return;
    closeSuggestions();
  });
  document.addEventListener('pointerdown', event => {
    if (!searchForm.contains(event.target)) closeSuggestions();
  });
  clearSearch.addEventListener('click', () => {
    search.value = '';
    selectedLabel = '';
    clearSearch.hidden = true;
    closeSuggestions();
    renderBrands();
    renderProductResults([]);
    search.focus();
  });
  try {
    if (localStorage.getItem(languageKey) === 'en') language = 'en';
  } catch {
    // Use Persian when storage is unavailable.
  }
  applyLanguage(language);
  languagePicker.hidden = false;
}
