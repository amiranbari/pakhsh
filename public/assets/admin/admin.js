const normalize = text => text.toLowerCase().replace(/[يى]/g, 'ی').replace(/ك/g, 'ک').replace(/[\s\u200c]/g, '');

function searchable(inputId, listId, emptyId) {
  const input = document.getElementById(inputId);
  if (!input) return;
  const list = document.getElementById(listId);
  const empty = document.getElementById(emptyId);
  const update = () => {
    const query = normalize(input.value);
    const rows = [...list.children];
    for (const row of rows) row.hidden = !normalize(row.dataset.name).includes(query);
    empty.hidden = rows.some(row => !row.hidden);
  };
  input.addEventListener('input', update);
  update();
}

searchable('record-search', 'record-list', 'list-empty');
searchable('media-search', 'media-list', 'media-empty');

const parentCategory = document.getElementById('parent');
if (parentCategory) {
  const field = document.getElementById('category-brand-field');
  const brand = document.getElementById('category-brand');
  const updateRootBrand = () => {
    field.hidden = brand.disabled = Boolean(parentCategory.value);
  };
  parentCategory.addEventListener('change', updateRootBrand);
  updateRootBrand();
}

const productCategory = document.getElementById('category');
if (productCategory) {
  const brand = document.getElementById('brand');
  const updateCategoryOptions = () => {
    for (const option of productCategory.options) {
      option.hidden = option.disabled = Boolean(option.dataset.brand && option.dataset.brand !== brand.value);
    }
    if (productCategory.selectedOptions[0]?.disabled) productCategory.value = '';
  };
  brand.addEventListener('change', updateCategoryOptions);
  updateCategoryOptions();
}

const choicePicker = document.getElementById('choice-picker');
if (choicePicker && typeof choicePicker.showModal === 'function') {
  const title = document.getElementById('choice-title');
  const search = document.getElementById('choice-search');
  const list = document.getElementById('choice-options');
  const empty = document.getElementById('choice-empty');
  let current;

  function renderChoices() {
    const query = normalize(search.value);
    list.replaceChildren();
    for (const option of current.options) {
      if (option.disabled || option.hidden || (current.required && !option.value) || !normalize(option.text).includes(query)) continue;
      const button = document.createElement('button');
      button.type = 'button';
      button.dataset.value = option.value;
      button.setAttribute('aria-pressed', String(option.selected));
      const label = document.createElement('strong');
      label.textContent = option.dataset.title || option.text;
      button.append(label);
      if (option.dataset.title && option.text !== option.dataset.title) {
        const path = document.createElement('small');
        path.textContent = option.text;
        button.append(path);
      }
      list.append(button);
    }
    empty.hidden = Boolean(list.childElementCount);
    list.scrollTop = 0;
  }
  search.addEventListener('input', renderChoices);
  list.addEventListener('click', event => {
    const button = event.target.closest('button');
    if (!button) return;
    current.value = button.dataset.value;
    current.dispatchEvent(new Event('change', { bubbles: true }));
    choicePicker.close();
  });
  choicePicker.addEventListener('keydown', event => {
    const down = event.key === 'ArrowDown';
    if (!down && event.key !== 'ArrowUp') return;
    const active = document.activeElement;
    if (active !== search && !list.contains(active)) return;
    event.preventDefault();
    (active === search ? list.firstElementChild : down ? active.nextElementSibling : active.previousElementSibling || search)?.focus();
  });
  for (const select of document.querySelectorAll('.editor select')) {
    const label = select.labels[0];
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.id = select.id + '-trigger';
    trigger.className = 'choice-trigger';
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-controls', choicePicker.id);
    label.htmlFor = trigger.id;
    select.after(trigger);
    select.hidden = true;
    function sync() {
      trigger.textContent = select.selectedOptions[0]?.text || '';
      trigger.setAttribute('aria-label', label.textContent + '، ' + trigger.textContent);
      trigger.classList.toggle('has-value', Boolean(select.value));
    }
    sync();
    select.form.addEventListener('change', sync);
    function open() {
      current = select;
      title.textContent = label.textContent;
      search.value = '';
      renderChoices();
      choicePicker.showModal();
      search.focus();
    }
    trigger.addEventListener('click', open);
    select.addEventListener('invalid', event => {
      event.preventDefault();
      if (select.form.querySelector(':invalid') === select && !choicePicker.open) {
        trigger.focus();
        open();
      }
    });
  }
}

const distributionUrl = document.getElementById('distribution-url');
if (distributionUrl) {
  distributionUrl.value = new URL(distributionUrl.value, document.baseURI).href;
  distributionUrl.addEventListener('focus', () => distributionUrl.select());
}

for (const form of document.querySelectorAll('form[data-confirm]')) {
  form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  });
}

const copyFallback = document.getElementById('copy-fallback');
if (copyFallback) {
  const status = document.getElementById('copy-status');
  const input = document.getElementById('copy-url');
  for (const button of document.querySelectorAll('[data-copy-url]')) {
    button.addEventListener('click', async () => {
      const url = new URL(button.dataset.copyUrl, document.baseURI).href;
      copyFallback.hidden = true;
      let copied = false;
      if (navigator.clipboard) {
        try {
          await navigator.clipboard.writeText(url);
          copied = true;
        } catch {
          // The selectable link also works in browsers that block clipboard access.
        }
      }
      if (!copied) {
        input.value = url;
        copyFallback.hidden = false;
        input.focus();
        input.select();
        try {
          copied = document.execCommand('copy');
        } catch {
          // Keep the URL selected for manual copying.
        }
        if (copied) {
          copyFallback.hidden = true;
          button.focus();
        }
      }
      status.textContent = copied ? 'لینک کاتالوگ کپی شد.' : 'لینک انتخاب شد. آن را کپی کنید.';
    });
  }
}

const smsForm = document.getElementById('sms-form');
if (smsForm) {
  const button = smsForm.querySelector('button[type="submit"]');
  const initiallyDisabled = button.disabled;
  smsForm.addEventListener('submit', () => { button.disabled = true; });
  window.addEventListener('pageshow', () => { button.disabled = initiallyDisabled; });
}

const maxPhotoBytes = 8 * 1024 * 1024;

/**
 * Shrink a photo in the browser and convert it to WebP, so every upload
 * travels small even when the phone photo is huge.
 *
 * @returns {Promise<{file?: File, error?: string}>}
 */
async function preparePhoto(file) {
  const url = URL.createObjectURL(file);
  try {
    const img = new Image();
    img.src = url;
    await img.decode();
    if (img.naturalWidth * img.naturalHeight > 25000000) {
      return {error: 'اندازهٔ عکس باید حداکثر ۲۵ مگاپیکسل باشد.'};
    }
    const ratio = Math.min(1, 1600 / Math.max(img.naturalWidth, img.naturalHeight));
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(img.naturalWidth * ratio));
    canvas.height = Math.max(1, Math.round(img.naturalHeight * ratio));
    const ctx = canvas.getContext('2d');
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/webp', 0.82));
    if (blob?.type === 'image/webp' && blob.size && blob.size <= maxPhotoBytes &&
        (file.type !== 'image/webp' || ratio < 1 || blob.size < file.size)) {
      return {file: new File([blob], file.name.replace(/\.[^.]+$/, '') + '.webp', {type: blob.type})};
    }
    return {file};
  } catch {
    // PHP validates and converts the original when browser encoding is unavailable.
    return {file};
  } finally {
    URL.revokeObjectURL(url);
  }
}

const picker = document.getElementById('media-picker');
const uploadStatus = document.getElementById('upload-status');
let photoTarget = 'image';
if (uploadStatus && typeof uploadStatus.showModal === 'function') {
  const photo = document.getElementById('photo');
  const form = photo.form;
  const submit = form.querySelector('button[type="submit"]');
  const title = document.getElementById('upload-title');
  const detail = document.getElementById('upload-detail');
  const initialTitle = title.textContent;
  const initialDetail = detail.textContent;
  function resetUpload() {
    uploadStatus.close();
    submit.disabled = false;
    title.textContent = initialTitle;
    detail.textContent = initialDetail;
  }
  uploadStatus.addEventListener('cancel', event => event.preventDefault());
  window.addEventListener('pageshow', resetUpload);
  photo.addEventListener('change', () => photo.setCustomValidity(''));
  form.addEventListener('submit', async event => {
    const files = Array.from(photo.files || []);
    if (files.length === 0) return;
    event.preventDefault();
    if (uploadStatus.open) return;
    submit.disabled = true;
    uploadStatus.showModal();
    const transfer = new DataTransfer();
    for (const file of files) {
      const {file: prepared, error} = await preparePhoto(file);
      if (error || prepared.size > maxPhotoBytes) {
        resetUpload();
        photo.setCustomValidity(error || 'حجم عکس بعد از تبدیل به WebP باید حداکثر ۸ مگابایت باشد.');
        photo.reportValidity();
        return;
      }
      transfer.items.add(prepared);
    }
    photo.files = transfer.files;
    title.textContent = 'در حال بارگذاری عکس';
    detail.textContent = 'تصویر ارسال و در کتابخانه ذخیره می‌شود.';
    HTMLFormElement.prototype.submit.call(form);
  });
}

if (picker) {
  const pickPhoto = document.getElementById('pick-photo');
  const image = document.getElementById('image');
  const preview = document.getElementById('photo-preview');
  const name = document.getElementById('photo-name');
  const clear = document.getElementById('clear-photo');
  const settingsTriggers = [...document.querySelectorAll('[data-media-target]')];
  let target = null;

  const emptyThumb = () => {
    const placeholder = document.createElement('span');
    placeholder.className = 'thumb empty-thumb';
    placeholder.setAttribute('aria-hidden', 'true');
    return placeholder;
  };

  const reset = id => {
    const trigger = settingsTriggers.find(item => item.dataset.mediaTarget === id);
    const input = document.getElementById(id);
    const box = trigger && document.getElementById(trigger.dataset.mediaPreview);
    const label = trigger && document.getElementById(trigger.dataset.mediaName);
    if (input) input.value = '';
    if (box) box.replaceChildren(emptyThumb());
    if (label) label.textContent = trigger.dataset.mediaEmpty
      || (trigger.dataset.mediaTarget === 'site_logo' ? 'لوگویی انتخاب نشده است' : 'عکسی انتخاب نشده است');
    const clearButton = document.querySelector(`[data-media-clear="${id}"]`);
    if (clearButton) clearButton.hidden = true;
  };

  if (pickPhoto && image) {
    pickPhoto.addEventListener('click', () => {
      photoTarget = 'image';
      picker.showModal();
    });
    clear?.addEventListener('click', () => {
      if (photoTarget !== 'image') return;
      image.value = '';
      preview.replaceChildren(emptyThumb());
      name.textContent = 'عکسی انتخاب نشده است';
      clear.hidden = true;
      pickPhoto.focus();
    });
  }

  for (const trigger of settingsTriggers) {
    trigger.addEventListener('click', () => {
      target = trigger;
      photoTarget = 'media';
      picker.showModal();
    });
    const clearButton = document.querySelector(`[data-media-clear="${trigger.dataset.mediaTarget}"]`);
    clearButton?.addEventListener('click', () => reset(trigger.dataset.mediaTarget));
  }

  picker.addEventListener('click', event => {
    const choice = event.target.closest('[data-image]');
    if (!choice) return;

    if (photoTarget === 'image' && pickPhoto && image) {
      image.value = choice.dataset.image;
      preview.replaceChildren(choice.firstElementChild.cloneNode(true));
      name.textContent = choice.dataset.name;
      if (clear) clear.hidden = false;
      picker.close();
      return;
    }

    if (photoTarget !== 'media' || !target) return;
    const input = document.getElementById(target.dataset.mediaTarget);
    const box = document.getElementById(target.dataset.mediaPreview);
    const label = document.getElementById(target.dataset.mediaName);
    if (input) input.value = choice.dataset.image;
    if (box) box.replaceChildren(choice.firstElementChild.cloneNode(true));
    if (label) label.textContent = choice.dataset.name;
    const clearButton = document.querySelector(`[data-media-clear="${target.dataset.mediaTarget}"]`);
    if (clearButton) clearButton.hidden = false;
    picker.close();
  });

  const upload = picker.querySelector('[data-media-upload]');
  const list = document.getElementById('media-list');

  if (upload && list) {
    const fileInput = upload.querySelector('input[type="file"]');
    const status = upload.querySelector('[data-upload-status]');
    const search = document.getElementById('media-search');
    const empty = document.getElementById('media-empty');

    const addChoice = data => {
      const choice = document.createElement('button');
      choice.type = 'button';
      choice.className = 'media-item';
      choice.dataset.image = data.id;
      choice.dataset.name = data.name;
      const thumb = document.createElement('img');
      thumb.className = 'thumb';
      thumb.src = data.url;
      thumb.alt = '';
      thumb.loading = 'lazy';
      thumb.decoding = 'async';
      const caption = document.createElement('span');
      caption.textContent = data.name;
      choice.append(thumb, caption);
      list.prepend(choice);
      if (empty) empty.hidden = true;
      if (search) {
        search.value = '';
        search.dispatchEvent(new Event('input'));
      }
      choice.click();
    };

    fileInput?.addEventListener('change', async () => {
      const files = Array.from(fileInput.files || []);
      if (files.length === 0 || upload.classList.contains('busy')) return;

      upload.classList.add('busy');
      fileInput.disabled = true;
      status.classList.remove('error');
      status.textContent = 'در حال بارگذاری عکس…';

      let failed = 0;

      for (const file of files) {
        try {
          const prepared = await preparePhoto(file);
          if (prepared.error) throw new Error(prepared.error);
          const body = new FormData();
          body.append('photo', prepared.file ?? file);
          const response = await fetch(upload.dataset.uploadUrl, {
            method: 'POST',
            headers: {
              Accept: 'application/json',
              'X-CSRF-TOKEN': upload.dataset.uploadToken,
            },
            body,
          });
          const data = await response.json().catch(() => ({}));

          if (!response.ok) {
            throw new Error(data.message || data.errors?.photo?.[0] || 'بارگذاری عکس انجام نشد.');
          }

          status.textContent = '';
          addChoice(data);
        } catch (error) {
          failed++;
          status.textContent = error.message || 'بارگذاری عکس انجام نشد.';
          status.classList.add('error');
        }
      }

      if (failed === 0) {
        status.textContent = '';
      }

      fileInput.value = '';
      fileInput.disabled = false;
      upload.classList.remove('busy');
    });
  }
}

const sidebar = document.getElementById('admin-sidebar');
const sidebarToggle = document.querySelector('.sidebar-toggle');
const sidebarBackdrop = document.getElementById('sidebar-backdrop');

function closeSidebar() {
  sidebar?.classList.remove('open');
  sidebarBackdrop?.classList.remove('open');
  if (sidebarBackdrop) sidebarBackdrop.hidden = true;
  sidebarToggle?.setAttribute('aria-expanded', 'false');
}

function openSidebar() {
  sidebar?.classList.add('open');
  sidebarBackdrop?.classList.add('open');
  if (sidebarBackdrop) sidebarBackdrop.hidden = false;
  sidebarToggle?.setAttribute('aria-expanded', 'true');
}

sidebarToggle?.addEventListener('click', () => {
  if (sidebar?.classList.contains('open')) closeSidebar();
  else openSidebar();
});

sidebarBackdrop?.addEventListener('click', closeSidebar);

sidebar?.querySelectorAll('a').forEach(link => {
  link.addEventListener('click', () => {
    if (window.matchMedia('(max-width: 760px)').matches) closeSidebar();
  });
});

document.addEventListener('keydown', event => {
  if (event.key === 'Escape') closeSidebar();
});
