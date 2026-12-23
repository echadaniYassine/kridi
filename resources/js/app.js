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

// ---------- No double saves ----------
// After the first tap on Save, the form's buttons are disabled, so a slow
// connection can't record the same credit twice. Only POST forms: GET forms
// (search, sort) need their button's value, which a disabled button doesn't send.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || form.method.toLowerCase() !== 'post') return;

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

// ---------- Dashboard: numbers count up when the page opens ----------
// The final text always comes from the server; the animation only counts toward it.
document.querySelectorAll('[data-count-up]').forEach((element) => {
    const finalText = element.textContent.trim();
    const target = parseAmount(finalText.replace(/[^\d,.\-]/g, ''));
    const suffix = finalText.replace(/^[\d\s  ,.\-]+/, '');
    const decimals = finalText.includes(',') ? 2 : 0;
    if (!target || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const start = performance.now();
    const duration = 900;
    const step = (now) => {
        const t = Math.min(1, (now - start) / duration);
        const value = target * (1 - Math.pow(1 - t, 3));
        element.textContent = t < 1
            ? (decimals ? formatAmount(value) : Math.round(value).toString()) + suffix
            : finalText;
        if (t < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
});
