// Theme switch: any element with data-theme-toggle flips dark/light and remembers it
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-theme-toggle]');
    if (!button) return;

    const root = document.documentElement;
    const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
    root.dataset.theme = next;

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
