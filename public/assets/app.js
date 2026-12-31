'use strict';

const menu = document.querySelector('#nav');
const menuTrigger = document.querySelector('.nav-trigger');
const account = document.querySelector('.account-menu');

function setMenu(open) {
  menuTrigger.setAttribute('aria-expanded', String(open));
  menu.classList.toggle('open', open);
}

menuTrigger.addEventListener('click', () => setMenu(!menu.classList.contains('open')));
document.addEventListener('click', event => {
  if (!event.target.closest('#nav, .nav-trigger')) setMenu(false);
  if (account && !account.contains(event.target)) account.open = false;
});
document.addEventListener('keydown', event => {
  if (event.key === 'Escape') {
    setMenu(false);
    if (account) account.open = false;
  }
});

for (const control of document.querySelectorAll('[data-submit]')) {
  control.addEventListener('change', () => control.form.requestSubmit());
}
for (const trigger of document.querySelectorAll('[data-dialog]')) {
  const dialog = document.getElementById(trigger.dataset.dialog);
  trigger.addEventListener('click', () => dialog.showModal());
  dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', event => {
    if (event.target === dialog && !dialog.matches(':hover')) dialog.close();
  });
}
const filters = document.querySelector('#filters form');
if (filters) {
  const min = filters.elements.min;
  const max = filters.elements.max;
  filters.addEventListener('input', () => {
    const inverted = min.value && max.value && min.valueAsNumber > max.valueAsNumber;
    max.setCustomValidity(inverted ? 'Maximum price must be at least the minimum price.' : '');
  });
}
const activeChip = document.querySelector('.category-strip .selected, .tabs .selected');
if (activeChip) {
  const strip = activeChip.parentElement;
  if (activeChip.getBoundingClientRect().right > strip.getBoundingClientRect().right) {
    strip.scrollLeft = activeChip.offsetLeft - strip.offsetLeft - 15;
  }
}
let toastTimer;
function notify(message) {
  const toast = document.querySelector('#toast');
  toast.textContent = message;
  toast.classList.add('visible');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toast.classList.remove('visible'), 2200);
}

for (const form of document.querySelectorAll('.favorite')) {
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const button = form.querySelector('button');
    const body = new FormData(form);
    body.set('action', 'favorite');
    button.disabled = true;
    try {
      const response = await fetch(window.location.href, {method:'POST', body, headers:{Accept:'application/json'}});
      if (!response.ok) throw new Error('Save failed');
      const {saved} = await response.json();
      button.setAttribute('aria-pressed', String(saved));
      form.elements.save.value = saved ? '0' : '1';
      if (!saved && document.querySelector('.saved-header')) {
        location.reload();
      } else {
        notify(saved ? 'Saved to your picks' : 'Removed from saved listings');
      }
    } catch {
      notify('Could not update saved listings. Refresh and try again.');
    } finally {
      button.disabled = false;
    }
  });
}

for (const input of document.querySelectorAll('input[name="role"]')) {
  input.addEventListener('change', () => {
    document.querySelector('#farmer-hint').hidden = input.value !== 'farmer';
  });
}

const verificationMethod = document.querySelector('#verification-method');
if (verificationMethod) {
  const label = document.querySelector('#evidence-label');
  const hint = document.querySelector('#evidence-hint');
  const evidence = verificationMethod.form.elements.evidence;
  const drafts = new Map();
  let method = verificationMethod.value;
  const instructions = {
    '': [label.textContent, hint.textContent],
    cooperative: ['Cooperative name and membership number', 'We’ll check your membership with the cooperative.'],
    registration: ['Issuing office and farm registration number', 'We’ll check your registration with the issuing office.'],
    visit: ['When can we visit your farm?', 'Suggest a day and time. An administrator will call to arrange the visit.'],
  };
  function showEvidenceInstructions() {
    drafts.set(method, evidence.value);
    method = verificationMethod.value;
    evidence.value = drafts.get(method) ?? '';
    [label.textContent, hint.textContent] = instructions[method];
  }
  verificationMethod.addEventListener('change', showEvidenceInstructions);
  showEvidenceInstructions();
}

const quantity = document.querySelector('input[data-price]');
if (quantity) {
  const offer = quantity.form.elements.offer;
  const total = document.querySelector('#total');
  const formatter = new Intl.NumberFormat('en-IN', {maximumFractionDigits: 2});
  function updateTotal() {
    const cost = quantity.valueAsNumber * Number(offer.value || quantity.dataset.price);
    total.textContent = quantity.validity.valid && offer.validity.valid ? 'Rs. ' + formatter.format(cost) : '—';
  }
  quantity.form.addEventListener('input', updateTotal);
  updateTotal();
}

const photo = document.querySelector('input[name="photo"]');
if (photo) {
  const preview = document.querySelector('#preview');
  const original = preview.getAttribute('src');
  photo.addEventListener('change', () => {
    const file = photo.files[0];
    const tooLarge = file && file.size > 5 * 1024 * 1024;
    photo.setCustomValidity(tooLarge ? 'Choose an image up to 5 MB.' : '');
    if (preview.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
    const source = file && !tooLarge ? URL.createObjectURL(file) : original;
    preview.hidden = !source;
    if (source) preview.src = source;
    photo.reportValidity();
  });
  const form = photo.form;
  const stock = form.elements.quantity;
  function setStep() {
    const whole = !['kg','litre'].includes(form.elements.unit.value);
    stock.step = whole ? '1' : '0.01';
    if (stock.min !== '0') stock.min = stock.step;
  }
  form.elements.unit.addEventListener('change', setStep);
  const category = form.elements.category;
  const unit = form.elements.unit;
  function updateLivestock() {
    const livestock = category.selectedOptions[0]?.text === 'Livestock';
    form.querySelector('.animal-fields').hidden = !livestock;
    form.elements.species.required = livestock;
    form.querySelector('.price-link').hidden = livestock;
    for (const option of unit.options) {
      option.disabled = livestock !== ['animal', 'bird'].includes(option.value);
    }
    if (!unit.disabled && unit.selectedOptions[0]?.disabled) unit.value = livestock ? 'animal' : 'kg';
    setStep();
  }
  if (unit.disabled) {
    const livestock = ['animal', 'bird'].includes(unit.value);
    for (const option of category.options) {
      if (option.value) option.disabled = (option.text === 'Livestock') !== livestock;
    }
  }
  category.addEventListener('change', updateLivestock);
  updateLivestock();
}

const commodity = document.querySelector('#commodity');
if (commodity) {
  const table = document.querySelector('.prices table');
  const rows = [...table.tBodies[0].rows];
  const switcher = document.querySelector('.board-switch');
  const unitPicker = document.querySelector('#compare-unit');
  const unit = unitPicker.querySelector('select');
  switcher.hidden = false;
  function updateBoard() {
    const term = commodity.value.trim().toLowerCase();
    const chart = table.classList.contains('compare');
    let count = 0;
    let largest = 1;
    for (const row of rows) {
      row.hidden = (chart && row.dataset.unit !== unit.value) || !row.cells[0].textContent.toLowerCase().includes(term);
      if (row.hidden) continue;
      count++;
      largest = Math.max(largest, Number(row.dataset.average));
    }
    if (chart) {
      for (const row of rows) row.querySelector('meter').max = largest;
    }
    document.querySelector('#matches').textContent = count + (count === 1 ? ' commodity' : ' commodities');
    document.querySelector('.prices .empty').hidden = count > 0;
  }
  for (const button of switcher.querySelectorAll('button')) {
    button.addEventListener('click', () => {
      const chart = button.dataset.display === 'chart';
      table.classList.toggle('compare', chart);
      unitPicker.hidden = !chart;
      for (const choice of switcher.querySelectorAll('button')) {
        choice.setAttribute('aria-pressed', String(choice === button));
      }
      updateBoard();
    });
  }
  commodity.addEventListener('input', updateBoard);
  unit.addEventListener('change', updateBoard);
  updateBoard();
}

const historyPanel = document.querySelector('#history');
const inbox = document.querySelector('#inbox');
function showUnread(count) {
  for (const badge of document.querySelectorAll('#unread, #mobile-unread')) {
    badge.textContent = count;
    badge.hidden = !count;
  }
}

if (historyPanel || inbox) {
  if (historyPanel) historyPanel.scrollTop = historyPanel.scrollHeight;
  // Refresh only the conversation, leaving the draft and keyboard focus intact.
  async function refreshMessages() {
    if (document.hidden) return;
    try {
      const response = await fetch(location.href, {cache: 'no-store'});
      if (!response.ok || response.redirected) return;
      const next = new DOMParser().parseFromString(await response.text(), 'text/html');
      showUnread(Number(next.querySelector('#unread')?.textContent || 0));
      const panel = historyPanel || inbox;
      const updated = next.getElementById(panel.id);
      if (!updated) return;
      if (historyPanel && updated.dataset.last === panel.dataset.last) return;
      if (inbox && (inbox.matches(':focus-within') || inbox.innerHTML === updated.innerHTML)) return;
      const atBottom = panel.scrollHeight - panel.clientHeight - panel.scrollTop < 60;
      panel.replaceChildren(...updated.childNodes);
      if (historyPanel) {
        panel.dataset.last = updated.dataset.last;
        if (atBottom) panel.scrollTop = panel.scrollHeight;
      }
    } catch {
      // A brief interruption will be retried on the next poll.
    }
  }
  setInterval(refreshMessages, 5000);
} else if (document.querySelector('#unread')) {
  async function refreshUnread() {
    if (document.hidden) return;
    try {
      const response = await fetch('?page=messages&unread=1', {cache: 'no-store'});
      if (response.ok && !response.redirected) showUnread((await response.json()).count);
    } catch {
      // Keep the previous count until the next refresh.
    }
  }
  setInterval(refreshUnread, 15000);
  document.addEventListener('visibilitychange', refreshUnread);
}
