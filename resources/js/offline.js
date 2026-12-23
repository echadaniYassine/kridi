/*
 * Offline notebook.
 *
 * With internet, every page keeps a copy of the shop's clients (balance and status) in this
 * browser. Without internet, the /offline page uses that copy: the user can add a credit, a
 * payment or a new client. Those go into an "outbox" and are sent to /sync as soon as the
 * connection comes back. Each item has its own id (uuid), so sending twice never saves twice,
 * and the server checks every rule again.
 *
 * Everything is stored per user and deleted on logout or when another user logs in.
 */
import { formatAmount, toCents } from './money';

const userId = document.querySelector('meta[name="kridi-user"]')?.content;
const key = (name) => `kridi:${userId}:${name}`;

const read = (name, fallback) => {
    try {
        return JSON.parse(localStorage.getItem(key(name))) ?? fallback;
    } catch (e) {
        return fallback;
    }
};

const write = (name, value) => {
    try {
        localStorage.setItem(key(name), JSON.stringify(value));
    } catch (e) {
        // storage full or private mode: the outbox can't be saved
    }
};

const emptyBox = () => ({ customers: [], operations: [] });
const outbox = () => read('outbox', emptyBox());
const pendingCount = () => {
    const box = outbox();
    return box.customers.length + box.operations.length;
};

const uuid = () => {
    if (crypto.randomUUID) return crypto.randomUUID();
    const b = crypto.getRandomValues(new Uint8Array(16));
    b[6] = (b[6] & 0x0f) | 0x40;
    b[8] = (b[8] & 0x3f) | 0x80;
    const h = [...b].map((x) => x.toString(16).padStart(2, '0')).join('');
    return `${h.slice(0, 8)}-${h.slice(8, 12)}-${h.slice(12, 16)}-${h.slice(16, 20)}-${h.slice(20)}`;
};

const today = () => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const changed = () => window.dispatchEvent(new CustomEvent('kridi:sync'));
let state = 'idle'; // idle | syncing | error | login
const setState = (next) => {
    state = next;
    changed();
};

// ---------- talking to the server ----------

const SNAPSHOT_MAX_AGE = 60 * 1000;

async function refreshSnapshot(force = false) {
    const current = read('snapshot', null);
    const fresh = current && current.locale === document.documentElement.lang && Date.now() - current.fetched_at < SNAPSHOT_MAX_AGE;
    if (!navigator.onLine || (!force && fresh)) return current;

    const response = await fetch('/sync/snapshot', { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
    if (response.status === 401 || response.status === 419) {
        setState('login');
        return current;
    }
    if (!response.ok) throw new Error(`snapshot ${response.status}`);

    const snapshot = { ...(await response.json()), fetched_at: Date.now() };
    write('snapshot', snapshot);
    changed();
    return snapshot;
}

const CHUNK = 100;
let flushing = false;

export async function flush() {
    if (!userId || flushing || !navigator.onLine) return;
    flushing = true;

    try {
        const box = outbox();
        if (box.customers.length + box.operations.length === 0) {
            await refreshSnapshot();
            if (state !== 'login') setState('idle');
            return;
        }

        setState('syncing');
        const snapshot = await refreshSnapshot(true); // also gives a fresh CSRF token
        if (state === 'login' || !snapshot) return;

        const batch = { customers: box.customers.slice(0, CHUNK), operations: box.operations.slice(0, CHUNK) };
        const response = await fetch('/sync', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': snapshot.csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(batch),
        });
        if (response.status === 401 || response.status === 419) {
            setState('login');
            return;
        }
        if (!response.ok) throw new Error(`sync ${response.status}`);

        const { results } = await response.json();
        const sent = new Map([...batch.customers, ...batch.operations].map((item) => [item.uuid, item]));
        const rejected = read('rejected', []);
        results.filter((r) => r.status === 'rejected').forEach((r) => rejected.push({ item: sent.get(r.uuid), reason: r.reason }));
        write('rejected', rejected);

        // read the outbox again: the user may have added something while we were sending
        const now = outbox();
        write('outbox', {
            customers: now.customers.filter((item) => !sent.has(item.uuid)),
            operations: now.operations.filter((item) => !sent.has(item.uuid)),
        });

        await refreshSnapshot(true);
        setState('idle');
        flushing = false;
        if (pendingCount() > 0) await flush(); // more than one chunk
    } catch (e) {
        setState('error');
    } finally {
        flushing = false;
    }
}

// ---------- every page: badge, offline bar, cache, logout ----------

const paintBadges = () => {
    const count = pendingCount();
    document.querySelectorAll('[data-sync-badge]').forEach((el) => {
        el.textContent = count;
        el.hidden = count === 0;
    });
    document.querySelectorAll('[data-offline-bar]').forEach((el) => {
        el.hidden = navigator.onLine;
    });
};

const forgetEverything = () => {
    try {
        Object.keys(localStorage).filter((k) => k.startsWith('kridi:')).forEach((k) => localStorage.removeItem(k));
    } catch (e) {
        // nothing stored
    }
    if ('caches' in window) caches.delete('kridi-pages');
};

if (userId) {
    // another person logged in on this phone: drop the previous person's copy
    try {
        if (localStorage.getItem('kridi:user') !== userId) {
            forgetEverything();
            localStorage.setItem('kridi:user', userId);
        }
    } catch (e) {
        // storage unavailable
    }

    window.addEventListener('kridi:sync', paintBadges);
    window.addEventListener('online', () => {
        paintBadges();
        flush();
    });
    window.addEventListener('offline', paintBadges);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') flush();
    });
    paintBadges();
    flush();

    // logging out: warn about unsent items, then delete this person's copy
    document.addEventListener('submit', (event) => {
        if (!event.target.matches('[data-logout]')) return;
        const count = pendingCount();
        if (count > 0 && !window.confirm(event.target.dataset.pendingWarning.replace(':count', count))) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }
        forgetEverything();
        localStorage.removeItem('kridi:user');
    }, true);
}

if ('serviceWorker' in navigator && window.isSecureContext) {
    navigator.serviceWorker.register('/sw.js').then(async () => {
        if (!userId || !navigator.onLine) return;
        // keep a fresh copy of the offline notebook page and of this page's CSS/JS
        const assets = [...document.querySelectorAll('link[rel="stylesheet"], script[src]')]
            .map((el) => el.href || el.src)
            .filter((url) => url.includes('/build/') || url.includes('fonts.googleapis.com'));
        const registration = await navigator.serviceWorker.ready;
        registration.active?.postMessage({ type: 'warm', assets });
    }).catch(() => {});
}

// ---------- the /offline page ----------

const app = document.getElementById('offline-app');
if (app && userId) {
    const t = JSON.parse(document.getElementById('offline-i18n').textContent);
    const $ = (selector) => app.querySelector(selector);
    const el = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text; // never innerHTML: names are typed by users
        return node;
    };

    const toneOf = (status) => ({ late: 'text-late', blocked: 'text-late', due: 'text-debt' }[status] || 'text-pay');

    // clients from the snapshot + clients created offline, with balances that include unsent items
    const clients = () => {
        const snapshot = read('snapshot', null);
        const box = outbox();
        const list = (snapshot?.customers || []).map((c) => ({ ...c, cents: toCents(c.balance), pending: false }));
        box.customers.forEach((c) => list.push({
            uuid: c.uuid, name: `${c.first_name} ${c.last_name}`, phone: c.phone, cents: 0,
            status: 'settled', blocked: false, label: t.new_client_pending, pending: true,
        }));
        box.operations.forEach((op) => {
            const client = list.find((c) => c.uuid === op.customer_uuid);
            if (!client) return;
            client.cents += op.type === 'credit' ? toCents(op.amount) : -toCents(op.amount);
            client.pending = true;
        });
        return list;
    };

    let selected = null;

    const render = () => {
        const snapshot = read('snapshot', null);
        const online = navigator.onLine;
        const count = pendingCount();

        $('[data-net]').textContent = online ? t.online : t.offline;
        $('[data-net]').className = `rounded-full px-2.5 py-1 text-xs font-bold ${online ? 'bg-pay/15 text-pay' : 'bg-late/15 text-late'}`;
        $('[data-updated]').textContent = snapshot
            ? t.updated.replace(':time', new Date(snapshot.fetched_at).toLocaleString(document.documentElement.lang, { dateStyle: 'short', timeStyle: 'short' }))
            : t.never_synced;
        $('[data-pending]').textContent = count === 0
            ? t.all_sent
            : (state === 'syncing' ? t.sending : t.pending.replace(':count', count));
        $('[data-login]').hidden = state !== 'login';
        $('[data-sync-now]').disabled = !online || state === 'syncing';
        $('[data-inactive]').hidden = !snapshot || snapshot.shop.active;

        // rejected items, with the reason from the server
        const rejected = read('rejected', []);
        const rejectedBox = $('[data-rejected]');
        rejectedBox.hidden = rejected.length === 0;
        const rejectedList = $('[data-rejected-list]');
        rejectedList.replaceChildren(...rejected.map((r) => {
            const what = r.item?.type
                ? `${r.item.type === 'credit' ? t.credit : t.payment} ${formatAmount(toCents(r.item.amount) / 100)} ${t.dh}`
                : `${r.item?.first_name || ''} ${r.item?.last_name || ''}`;
            return el('li', 'py-1', `${what} : ${r.reason}`);
        }));

        // client list
        const query = $('[data-search]').value.trim().toLowerCase();
        const digits = query.replace(/\D/g, '');
        const list = clients()
            .filter((c) => !query || c.name.toLowerCase().includes(query) || (digits && (c.phone || '').replace(/\D/g, '').includes(digits)))
            .sort((a, b) => b.cents - a.cents || a.name.localeCompare(b.name));

        $('[data-empty]').hidden = list.length > 0;
        $('[data-empty]').textContent = snapshot ? t.no_match : t.never_synced;
        $('[data-list]').replaceChildren(...list.map((c) => {
            const row = el('button', 'flex w-full items-center gap-3 border-b border-line px-4 py-3 text-start last:border-b-0 hover:bg-chip');
            row.type = 'button';
            const left = el('span', 'flex min-w-0 flex-1 flex-col');
            left.append(el('span', 'truncate font-semibold', c.name));
            left.append(el('span', `truncate text-xs ${toneOf(c.status)}`, c.label + (c.pending ? ` · ${t.not_sent}` : '')));
            row.append(left, el('span', 'font-bold tabular-nums', formatAmount(c.cents / 100)));
            row.addEventListener('click', () => openClient(c));
            return row;
        }));
    };

    // ---------- credit / payment for one client ----------
    const dialog = $('[data-client-dialog]');
    const form = $('[data-op-form]');

    const openClient = (client) => {
        selected = client;
        const snapshot = read('snapshot', null);
        const noCredit = client.blocked || (snapshot && !snapshot.shop.active) || (snapshot && !snapshot.can.credit);
        $('[data-client-name]').textContent = client.name;
        $('[data-client-balance]').textContent = `${formatAmount(client.cents / 100)} ${t.dh}`;
        $('[data-client-status]').textContent = client.label;
        $('[data-client-status]').className = `text-sm ${toneOf(client.status)}`;
        $('[data-credit-btn]').disabled = !!noCredit;
        $('[data-credit-btn]').hidden = !!noCredit;
        $('[data-payment-btn]').disabled = client.cents <= 0;
        $('[data-op-error]').textContent = '';
        form.reset();
        dialog.showModal();
        form.amount.focus();
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const type = event.submitter?.value;
        const cents = toCents(form.amount.value);
        const error = $('[data-op-error]');

        if (cents <= 0) return (error.textContent = t.amount_required);
        if (type === 'payment' && cents > selected.cents) {
            return (error.textContent = t.no_advance.replace(':max', formatAmount(selected.cents / 100)));
        }

        const box = outbox();
        box.operations.push({
            uuid: uuid(),
            customer_uuid: selected.uuid,
            type,
            amount: (cents / 100).toFixed(2),
            date: today(),
            at: new Date().toISOString(),
            note: form.note.value.trim() || null,
        });
        write('outbox', box);
        dialog.close();
        changed();
        flush();
    });

    // ---------- new client ----------
    const newDialog = $('[data-new-dialog]');
    const newForm = $('[data-new-form]');
    $('[data-new-btn]').addEventListener('click', () => {
        newForm.reset();
        $('[data-new-error]').textContent = '';
        newDialog.showModal();
        newForm.first_name.focus();
    });

    newForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const clean = (v) => v.replace(/\s+/g, ' ').trim();
        const item = {
            uuid: uuid(),
            first_name: clean(newForm.first_name.value),
            last_name: clean(newForm.last_name.value),
            phone: newForm.phone.value.replace(/\D/g, ''),
            address: clean(newForm.address.value) || null,
        };
        const error = $('[data-new-error]');
        if (!item.first_name || !item.last_name) return (error.textContent = t.name_required);
        if (item.phone.length < 8 || item.phone.length > 15) return (error.textContent = t.phone_invalid);

        const box = outbox();
        box.customers.push(item);
        write('outbox', box);
        newDialog.close();
        changed();
        flush();
    });

    app.querySelectorAll('[data-close]').forEach((b) => b.addEventListener('click', () => b.closest('dialog').close()));
    $('[data-search]').addEventListener('input', render);
    $('[data-sync-now]').addEventListener('click', () => flush());
    $('[data-clear-rejected]').addEventListener('click', () => {
        write('rejected', []);
        changed();
    });
    window.addEventListener('kridi:sync', render);
    window.addEventListener('online', render);
    window.addEventListener('offline', render);
    render();
}
