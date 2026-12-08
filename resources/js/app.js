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