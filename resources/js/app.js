// Theme switch: any element with data-theme-toggle flips dark/light and remembers it
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-theme-toggle]');
    if (!button) return;

    const root = document.documentElement;
    const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
    root.dataset.theme = next;
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', next === 'light' ? '#fff4e0' : '#0b0920');

    try {
        localStorage.setItem('theme', next);
    } catch (e) {
        // private mode: theme still switches, just not saved
    }
});

// ---------- Transaction form: quick amounts + live "new balance" ----------

// "1 250,50" -> 1250.5 (accepts comma or dot, ignores spaces)
const parseAmount = (value) => {
    const number = parseFloat(String(value).replace(/[\s  ]/g, '').replace(',', '.'));
    return Number.isFinite(number) ? number : 0;
};

// 1250.5 -> "1 250,50" (same look as App\Support\Money::format)
const formatAmount = (number) => {
    const [whole, cents] = Math.abs(number).toFixed(2).split('.');
    const grouped = whole.replace(/\B(?=(\d{3})+$)/g, ' ');
    return (number < 0 ? '-' : '') + grouped + ',' + cents;
};

const updateBalancePreview = (form) => {
    const preview = form.querySelector('[data-balance-preview]');
    if (!preview) return;

    const amount = parseAmount(form.querySelector('#amount')?.value);
    const type = form.querySelector('input[name="type"]:checked')?.value;
    const base = parseFloat(preview.dataset.base) || 0;
    const next = type === 'payment' ? base - amount : base + amount;

    preview.querySelector('[data-new-balance]').textContent = formatAmount(next);
};

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-add-amount]');
    if (!button) return;

    const input = button.form?.querySelector('#amount');
    if (!input) return;

    input.value = formatAmount(parseAmount(input.value) + Number(button.dataset.addAmount)).replace(/ /g, ' ');
    updateBalancePreview(button.form);
});

document.addEventListener('input', (event) => {
    if (event.target.form) updateBalancePreview(event.target.form);
});

document.addEventListener('change', (event) => {
    if (event.target.form) updateBalancePreview(event.target.form);
});

document.querySelectorAll('form').forEach(updateBalancePreview);

// ---------- Confirm before a risky action, print button ----------
// (no inline onclick/onsubmit: the Content-Security-Policy forbids inline scripts)
document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
}, true);

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-print]')) window.print();
});

// ---------- No double saves ----------
// After the first tap on Save, the form's buttons are disabled, so a slow
// connection can't record the same credit twice. Only POST forms: GET forms
// (search, sort) need their button's value, which a disabled button doesn't send.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || form.method.toLowerCase() !== 'post') return;
    if ('noLock' in form.dataset) return; // opens in a new tab (WhatsApp): the page stays usable

    if (form.dataset.submitting) {
        event.preventDefault();
        return;
    }

    form.dataset.submitting = 'true';

    // wait one tick so the browser has already read the clicked button
    setTimeout(() => {
        form.querySelectorAll('button[type="submit"]').forEach((button) => {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.classList.add('opacity-60');
        });
    }, 0);
});

// Coming back with the browser's Back button: make the form usable again
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;

    document.querySelectorAll('form[data-submitting]').forEach((form) => {
        delete form.dataset.submitting;
        form.querySelectorAll('button[type="submit"]').forEach((button) => {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            button.classList.remove('opacity-60');
        });
    });
});

// ---------- Computer: press "/" to jump to the customer search ----------
document.addEventListener('keydown', (event) => {
    if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) return;
    if (event.target.closest('input, textarea, select, [contenteditable="true"]')) return;

    const search = document.querySelector('[data-search-shortcut]');
    if (!search) return;

    event.preventDefault();
    search.focus();
    search.select();
});

// ---------- Dashboard chart: hover/touch shows the day's numbers ----------
document.querySelectorAll('[data-area-chart]').forEach((chart) => {
    const points = JSON.parse(chart.dataset.points || '[]');
    if (points.length === 0) return;

    const guide = chart.querySelector('[data-guide]');
    const tip = chart.querySelector('[data-tip]');
    const dotC = chart.querySelector('[data-dot-c]');
    const dotP = chart.querySelector('[data-dot-p]');

    const show = (clientX) => {
        const box = chart.getBoundingClientRect();
        const ratio = Math.min(1, Math.max(0, (clientX - box.left) / box.width));
        const index = Math.round(ratio * (points.length - 1));
        const point = points[index];
        const left = points.length > 1 ? (index / (points.length - 1)) * box.width : box.width / 2;

        guide.style.left = left + 'px';
        dotC.style.top = point.yc + '%';
        dotP.style.top = point.yp + '%';
        tip.querySelector('[data-tip-d]').textContent = point.d;
        tip.querySelector('[data-tip-c]').textContent = point.c;
        tip.querySelector('[data-tip-p]').textContent = point.p;

        guide.classList.remove('hidden');
        tip.classList.remove('hidden');
        tip.classList.add('flex');

        // keep the tooltip inside the chart
        const width = tip.offsetWidth;
        tip.style.left = Math.min(box.width - width, Math.max(0, left + 12 > box.width - width ? left - width - 12 : left + 12)) + 'px';
    };

    const hide = () => {
        guide.classList.add('hidden');
        tip.classList.add('hidden');
        tip.classList.remove('flex');
    };

    chart.addEventListener('pointermove', (event) => show(event.clientX));
    chart.addEventListener('pointerdown', (event) => show(event.clientX));
    chart.addEventListener('pointerleave', hide);
});

// ---------- Copy a link to the clipboard ----------
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy]');
    if (!button) return;

    try {
        await navigator.clipboard.writeText(button.dataset.copy);
        const label = button.textContent;
        button.textContent = button.dataset.copiedLabel || '✓';
        setTimeout(() => { button.textContent = label; }, 1500);
    } catch (e) {
        // no clipboard (old browser, http): select the field so the user can copy by hand
        button.parentElement.querySelector('input')?.select();
    }
});

document.addEventListener('focusin', (event) => {
    if (event.target.matches('[data-select-on-focus]')) event.target.select();
});
