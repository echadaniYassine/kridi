// "1 250,50" -> 1250.5 (accepts comma or dot, ignores spaces)
export const parseAmount = (value) => {
    const number = parseFloat(String(value).replace(/[\s\u00a0\u202f]/g, '').replace(',', '.'));
    return Number.isFinite(number) ? number : 0;
};

// 1250.5 -> "1 250,50" (same look as App\Support\Money::format)
export const formatAmount = (number) => {
    const [whole, cents] = Math.abs(number).toFixed(2).split('.');
    const grouped = whole.replace(/\B(?=(\d{3})+$)/g, '\u202f');
    return (number < 0 ? '-' : '') + grouped + ',' + cents;
};

// money in whole cents, so 0.1 + 0.2 never becomes 0.30000000000000004
export const toCents = (value) => Math.round(parseAmount(value) * 100);
