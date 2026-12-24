/*
 * Kridi without internet.
 *
 * With internet, every page keeps a copy of the shop's clients, balances and history in this
 * browser. Without internet, the service worker shows the /offline page at whatever address is
 * opened, and this file draws that screen (home, clients, one client, reminders, the two forms).
 * New clients, credits and payments go into an "outbox" and are sent to /sync by themselves as
 * soon as the connection comes back. Each item has its own id (uuid), so sending twice never
 * saves twice, and the server checks every rule again.
 *
 * A shop that has not paid is locked here too: the phone knows the "paid until" date and checks
 * it every minute, with no internet needed.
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
        return true;
    } catch (e) {
        return false; // storage full or private mode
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

// ---------- subscription lock (works with no internet) ----------

const CLOCK_SLACK = 36 * 60 * 60 * 1000;

// null = open, 'unpaid' = subscription over, 'clock' = the phone's date was moved back
function lockReason() {
    const snapshot = read('snapshot', null);
    if (!snapshot) return null;

    const seen = read('seen', 0);
    if (Date.now() < seen - CLOCK_SLACK) return 'clock';
    write('seen', Math.max(seen, Date.now()));

    const { active, paid_until: paidUntil } = snapshot.shop;
    return !active || (paidUntil && today() > paidUntil) ? 'unpaid' : null;
}

// ---------- talking to the server ----------

let state = 'idle'; // idle | syncing | error | login
const changed = () => window.dispatchEvent(new CustomEvent('kridi:sync'));
const setState = (next) => {
    state = next;
    changed();
};

const SNAPSHOT_MAX_AGE = 60 * 1000;
const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

async function refreshSnapshot(force = false) {
    const current = read('snapshot', null);
    const fresh = current && current.locale === document.documentElement.lang && Date.now() - current.fetched_at < SNAPSHOT_MAX_AGE;
    if (!navigator.onLine || (!force && fresh)) return current;

    const response = await fetch('/sync/snapshot', { credentials: 'same-origin', headers });
    if (response.status === 401 || response.status === 419) {
        setState('login');
        return current;
    }
    if (!response.ok) throw new Error(`snapshot ${response.status}`);

    const snapshot = { ...(await response.json()), fetched_at: Date.now() };
    write('snapshot', snapshot);
    write('seen', snapshot.now); // the server's time is the reference
    changed();
    return snapshot;
}

const CHUNK = 100;
let flushing = null;

/** Sends the outbox. Returns how many items the server answered for. */
export function flush() {
    if (!userId || !navigator.onLine) return Promise.resolve(0);
    flushing ??= send().finally(() => { flushing = null; });
    return flushing;
}

async function send() {
    let sentTotal = 0;
    try {
        if (pendingCount() === 0) {
            await refreshSnapshot();
            if (state !== 'login') setState('idle');
            return 0;
        }

        setState('syncing');
        while (pendingCount() > 0) {
            const snapshot = await refreshSnapshot(true); // also gives a fresh CSRF token
            if (state === 'login' || !snapshot) return sentTotal;

            const box = outbox();
            const batch = { customers: box.customers.slice(0, CHUNK), operations: box.operations.slice(0, CHUNK) };
            const response = await fetch('/sync', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { ...headers, 'Content-Type': 'application/json', 'X-CSRF-TOKEN': snapshot.csrf },
                body: JSON.stringify(batch),
            });
            if (response.status === 401 || response.status === 419) {
                setState('login');
                return sentTotal;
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
            sentTotal += sent.size;
        }

        await refreshSnapshot(true);
        setState('idle');
    } catch (e) {
        setState('error');
    }
    return sentTotal;
}

// After sending, show the server's version of the page (unless the user is typing)
const flushAndShow = async () => {
    const sent = await flush();
    if (sent > 0 && !document.querySelector('form[data-offline]') && !document.activeElement?.matches('input, textarea')) {
        window.location.reload();
    }
};

// ---------- the data as the user sees it: server copy + items not sent yet ----------

function localData() {
    const snapshot = read('snapshot', null);
    const box = outbox();
    const clients = (snapshot?.customers || []).map((c) => ({
        ...c, cents: toCents(c.balance), pending: false, operations: [...(c.operations || [])],
    }));
    box.customers.forEach((c) => clients.push({
        uuid: c.uuid, id: null, name: `${c.first_name} ${c.last_name}`, phone: c.phone, address: c.address, note: c.note,
        cents: 0, status: 'settled', blocked: false, label: '', operations: [], pending: true,
    }));

    let collected = toCents(snapshot?.totals?.payment_month || 0);
    box.operations.forEach((op) => {
        const client = clients.find((c) => c.uuid === op.customer_uuid);
        if (!client) return;
        client.cents += op.type === 'credit' ? toCents(op.amount) : -toCents(op.amount);
        client.pending = true;
        client.operations.unshift({ ...op, mine: true, pending: true });
        if (op.type === 'payment' && op.date.slice(0, 7) === today().slice(0, 7)) collected += toCents(op.amount);
    });

    return { snapshot, clients, collected };
}

const clientUrl = (c) => (c.id ? `/customers/${c.id}` : `/offline?c=${c.uuid}`);
const operationUrl = (c, type) => (c.id
    ? `/customers/${c.id}/transactions/create?type=${type}`
    : `/offline?c=${c.uuid}&type=${type}`);

// ---------- saving what is typed without internet ----------

const clean = (value) => String(value || '').replace(/\s+/g, ' ').trim();

// short messages needed on every page (the offline page has its own full list of texts)
const WORDS = {
    fr: { amount: 'Saisissez un montant.', advance: 'Le client doit :balance DH : le paiement ne peut pas dépasser ce montant.', blocked: 'Client bloqué : il peut seulement payer.', client: 'Client introuvable.', denied: 'Action non autorisée.', name: 'Prénom et nom sont obligatoires.', phone: 'Numéro de téléphone invalide.', locked: 'Abonnement terminé.', storage: 'Impossible d’enregistrer sur ce téléphone.' },
    ar: { amount: 'أدخل المبلغ.', advance: 'الزبون عليه :balance درهم: الأداء لا يمكن أن يتجاوز هذا المبلغ.', blocked: 'الزبون موقوف: يمكنه الأداء فقط.', client: 'الزبون غير موجود.', denied: 'عملية غير مسموح بها.', name: 'الاسم والنسب إجباريان.', phone: 'رقم الهاتف غير صحيح.', locked: 'انتهى الاشتراك.', storage: 'تعذر الحفظ في هذا الهاتف.' },
};
const word = (name) => WORDS[document.documentElement.lang === 'ar' ? 'ar' : 'fr'][name];

/** Puts a new client or an operation in the outbox. Returns the address to show next, or throws a message. */
function queue(form) {
    if (lockReason()) throw word('locked');
    const box = outbox();
    const { snapshot, clients } = localData();

    if (form.dataset.offline === 'customer') {
        const field = (name) => clean(form.querySelector(`[name="${name}"]`)?.value);
        const item = {
            uuid: uuid(),
            first_name: field('first_name'),
            last_name: field('last_name'),
            phone: field('phone').replace(/\D/g, ''),
            address: field('address') || null,
            note: field('note') || null,
            date: today(),
        };
        if (!item.first_name || !item.last_name) throw word('name');
        if (item.phone.length < 8 || item.phone.length > 15) throw word('phone');
        box.customers.push(item);
        if (!write('outbox', box)) throw word('storage');
        changed();
        return `/offline?c=${item.uuid}`;
    }

    const client = clients.find((c) => (form.dataset.customerUuid
        ? c.uuid === form.dataset.customerUuid
        : String(c.id) === form.dataset.customer));
    if (!client) throw word('client');

    const type = form.querySelector('input[name="type"]:checked')?.value;
    const cents = toCents(form.querySelector('[name="amount"]').value);
    if (cents <= 0) throw word('amount');
    if (!snapshot.can[type]) throw word('denied');
    if (type === 'credit' && client.blocked) throw word('blocked');
    if (type === 'payment' && cents > client.cents) throw word('advance').replace(':balance', formatAmount(client.cents / 100));

    const date = form.querySelector('[name="date"]').value || today();
    box.operations.push({
        uuid: uuid(),
        customer_uuid: client.uuid,
        type,
        amount: (cents / 100).toFixed(2),
        date,
        at: date === today() ? new Date().toISOString() : `${date}T12:00:00`,
        note: clean(form.querySelector('[name="note"]')?.value) || null,
    });
    if (!write('outbox', box)) throw word('storage');
    changed();
    return clientUrl(client);
}

const showError = (form, message) => {
    let box = form.querySelector('[data-form-error]');
    if (!box) {
        box = document.createElement('p');
        box.dataset.formError = '';
        box.setAttribute('role', 'alert');
        box.className = 'text-sm font-medium text-late';
        form.querySelector('button[type="submit"]').before(box);
    }
    box.textContent = message;
};

const reachable = async () => {
    if (!navigator.onLine) return false;
    try {
        return (await fetch('/up', { cache: 'no-store', signal: AbortSignal.timeout(4000) })).ok;
    } catch (e) {
        return false;
    }
};

async function submitOfflineCapable(form) {
    // on a normal page with a working connection, the form goes to the server as usual
    if (!form.closest('#offline-app') && (await reachable())) {
        HTMLFormElement.prototype.submit.call(form);
        return;
    }
    try {
        const next = queue(form);
        await Promise.race([flush(), new Promise((resolve) => setTimeout(resolve, 4000))]);
        window.location.assign(next);
    } catch (message) {
        delete form.dataset.checking;
        showError(form, String(message));
    }
}

// ---------- every page: bars, badge, sync, logout ----------

const paintBars = () => {
    const count = pendingCount();
    document.querySelectorAll('[data-sync-badge]').forEach((el) => {
        el.textContent = count;
        el.hidden = count === 0;
    });
    document.querySelectorAll('[data-offline-bar]').forEach((el) => { el.hidden = navigator.onLine; });
    // the live light next to the user's name
    document.querySelectorAll('[data-net-dot]').forEach((el) => el.toggleAttribute('data-off', !navigator.onLine));
    document.querySelectorAll('[data-net-label]').forEach((el) => {
        el.textContent = !navigator.onLine ? el.dataset.offline : (count ? el.dataset.pending.replace(':count', count) : el.dataset.online);
    });
    document.querySelectorAll('[data-pending-bar]').forEach((el) => {
        el.hidden = count === 0 && state !== 'login';
        const text = el.querySelector('[data-pending-text]');
        text.textContent = count ? text.dataset.text.replace(':count', count) : '';
        el.querySelector('[data-login-link]').hidden = state !== 'login';
    });

    const box = document.querySelector('[data-rejected]');
    if (box) {
        const rejected = read('rejected', []);
        box.hidden = rejected.length === 0;
        const list = box.querySelector('[data-rejected-list]');
        list.replaceChildren(...rejected.map((r) => {
            const li = document.createElement('li');
            const what = r.item?.type
                ? `${list.dataset[r.item.type]} ${formatAmount(toCents(r.item.amount) / 100)} ${list.dataset.dh}`
                : `${r.item?.first_name || ''} ${r.item?.last_name || ''}`;
            li.textContent = `${what} : ${r.reason}`;
            return li;
        }));
    }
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

    // registered before app.js's own submit handlers
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (form.dataset.offline) {
            event.preventDefault();
            if (form.dataset.checking) return;
            form.dataset.checking = '1';
            submitOfflineCapable(form);
            return;
        }
        if (form.method.toLowerCase() !== 'post') return;

        // everything else needs the server
        if (!navigator.onLine) {
            event.preventDefault();
            event.stopImmediatePropagation();
            window.alert(document.querySelector('[data-offline-bar]')?.dataset.needsNet || 'Offline');
            return;
        }

        // logging out: warn about unsent items, then delete this person's copy
        if (form.matches('[data-logout]')) {
            const count = pendingCount();
            if (count > 0 && !window.confirm(form.dataset.pendingWarning.replace(':count', count))) {
                event.preventDefault();
                event.stopImmediatePropagation();
                return;
            }
            forgetEverything();
            localStorage.removeItem('kridi:user');
        }
    }, true);

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-clear-rejected]')) {
            write('rejected', []);
            changed();
        }
    });

    window.addEventListener('kridi:sync', paintBars);
    window.addEventListener('online', () => {
        paintBars();
        flushAndShow();
    });
    window.addEventListener('offline', paintBars);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') flush();
    });
    paintBars();
    flushAndShow();
}

if ('serviceWorker' in navigator && window.isSecureContext) {
    navigator.serviceWorker.register('/sw.js').then(async () => {
        if (!userId || !navigator.onLine) return;
        // keep a fresh copy of the offline app and of this page's CSS/JS
        const assets = [...document.querySelectorAll('link[rel="stylesheet"], script[src]')]
            .map((el) => el.href || el.src)
            .filter((url) => url.includes('/build/') || url.includes('fonts.googleapis.com'));
        const registration = await navigator.serviceWorker.ready;
        registration.active?.postMessage({ type: 'warm', assets });
    }).catch(() => {});
}

// ---------- the screens without internet ----------

const app = document.getElementById('offline-app');

if (app && userId) {
    const t = JSON.parse(document.getElementById('offline-i18n').textContent);

    // names and notes are typed by users: text only, never innerHTML
    const el = (tag, className = '', ...children) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        node.append(...children.filter((c) => c !== null && c !== undefined && c !== false));
        return node;
    };
    const link = (href, className, ...children) => {
        const node = el('a', className, ...children);
        node.href = href;
        return node;
    };

    const tone = (status) => ({ late: 'text-late', blocked: 'text-late', due: 'text-debt' }[status] || 'text-pay');
    const money = (cents) => `${formatAmount(cents / 100)} ${t.dh}`;
    const when = (iso) => new Date(iso).toLocaleDateString(document.documentElement.lang, { day: 'numeric', month: 'short', year: 'numeric' });
    const heading = (text) => el('h1', 'text-2xl leading-tight', text);
    const card = (...children) => el('section', 'card flex flex-col overflow-hidden rounded-xl', ...children);
    const emptyLine = (text) => el('p', 'px-4 py-8 text-center text-sm text-muted', text);
    const isLate = (c) => c.status === 'late' || c.status === 'blocked';
    const labelOf = (c) => [c.cents > 0 ? c.label : t.settled, c.pending ? t.not_sent : ''].filter(Boolean).join(' · ');

    const clientRow = (c) => link(clientUrl(c), 'flex items-center gap-3 border-b border-line px-4 py-3 last:border-b-0 hover:bg-chip',
        el('span', 'flex min-w-0 flex-1 flex-col',
            el('span', 'truncate font-bold', c.name),
            el('span', `truncate text-xs ${c.cents > 0 ? tone(c.status) : 'text-muted'}`, labelOf(c))),
        el('span', `font-bold tabular-nums ${c.cents > 0 ? 'text-debt' : 'text-pay'}`, money(c.cents)));

    const operationRow = (op, title) => {
        const credit = op.type === 'credit';
        const meta = [op.note, when(op.at), op.pending ? t.not_sent : (op.by ? t.by.replace(':name', op.mine ? t.you : op.by) : '')];
        return el('div', 'flex items-center gap-3 border-b border-line px-4 py-2.5 last:border-b-0',
            el('span', `flex size-10 shrink-0 items-center justify-center rounded-xl bg-chip text-lg font-bold ${credit ? 'text-debt' : 'text-pay'}`, credit ? '+' : '−'),
            el('span', 'flex min-w-0 flex-1 flex-col',
                el('span', 'truncate font-bold', title || (credit ? t.credit : t.payment)),
                el('span', 'truncate text-sm text-muted', meta.filter(Boolean).join(' · '))),
            el('span', `font-bold tabular-nums ${credit ? 'text-debt' : 'text-pay'}`, `${credit ? '+' : '−'} ${formatAmount(toCents(op.amount) / 100)}`));
    };

    const screens = {
        dashboard({ snapshot, clients, collected }) {
            const total = clients.reduce((sum, c) => sum + Math.max(0, c.cents), 0);
            const kpi = (label, value) => el('div', 'card flex min-w-0 flex-col gap-1 rounded-xl p-4',
                el('span', 'truncate text-xs font-medium text-muted', label),
                el('span', 'text-xl font-bold tabular-nums', value));
            const recent = clients
                .flatMap((c) => c.operations.filter((op) => snapshot.can.reports || op.mine).map((op) => ({ op, name: c.name })))
                .sort((a, b) => new Date(b.op.at) - new Date(a.op.at))
                .slice(0, 8);
            return [
                heading(t.dashboard),
                snapshot.can.reports && el('div', 'grid grid-cols-2 gap-3', kpi(t.total, money(total)), kpi(t.collected, money(collected))),
                card(el('h2', 'border-b border-line px-4 py-3 font-semibold', t.recent),
                    ...(recent.length ? recent.map(({ op, name }) => operationRow(op, name)) : [emptyLine(t.no_operations)])),
            ];
        },

        clients({ clients }) {
            let filter = new URLSearchParams(location.search).get('status') || '';
            const list = card();
            const search = el('input', 'h-12 min-w-0 flex-1 rounded-2xl border border-line bg-surface px-4 text-base outline-none focus:border-accent');
            search.type = 'search';
            search.placeholder = t.search;
            const chips = el('div', 'flex gap-2');

            const draw = () => {
                const query = search.value.trim().toLowerCase();
                const digits = query.replace(/\D/g, '');
                const rows = clients
                    .filter((c) => !query || c.name.toLowerCase().includes(query) || (digits && (c.phone || '').replace(/\D/g, '').includes(digits)))
                    .filter((c) => (filter === 'late' ? isLate(c) : filter === 'blocked' ? c.blocked : true))
                    .sort((a, b) => b.cents - a.cents || a.name.localeCompare(b.name));
                list.replaceChildren(...(rows.length ? rows.map(clientRow) : [emptyLine(t.no_match)]));
                chips.replaceChildren(...[['', t.all], ['late', t.late], ['blocked', t.blocked_filter]].map(([value, label]) => {
                    const chip = el('button', `h-9 rounded-lg border px-3 text-sm font-medium ${filter === value ? 'border-accent bg-accent text-on-accent' : 'border-line'}`, label);
                    chip.type = 'button';
                    chip.addEventListener('click', () => { filter = value; draw(); });
                    return chip;
                }));
            };
            search.addEventListener('input', draw);
            draw();

            return [
                el('header', 'flex items-center justify-between gap-3', heading(t.clients),
                    link('/customers/create', 'flex h-11 items-center rounded-2xl bg-accent px-4 text-sm font-bold text-on-accent', `+ ${t.new_client}`)),
                el('div', 'flex', search),
                chips,
                list,
            ];
        },

        client({ snapshot }, c) {
            const canCredit = snapshot.can.credit && !c.blocked;
            const actions = el('div', 'grid grid-cols-2 gap-2.5',
                canCredit && link(operationUrl(c, 'credit'), 'flex h-13 items-center justify-center rounded-2xl bg-accent font-bold text-on-accent', `+ ${t.credit}`),
                snapshot.can.payment && link(operationUrl(c, 'payment'), `${canCredit ? '' : 'col-span-2 '}flex h-13 items-center justify-center rounded-2xl border border-line bg-surface font-bold`, `− ${t.payment}`));
            return [
                el('div', 'flex flex-col', heading(c.name),
                    el('span', 'text-sm text-muted', [c.phone, c.address].filter(Boolean).join(' · '))),
                el('section', 'card flex flex-col gap-1 p-5',
                    el('span', 'text-sm font-medium text-muted', c.cents > 0 ? t.owes : t.balance),
                    el('p', `font-display text-4xl font-extrabold ${c.cents > 0 ? 'text-debt' : 'text-pay'}`, money(c.cents)),
                    el('span', `text-sm font-bold ${c.cents > 0 ? tone(c.status) : 'text-muted'}`, labelOf(c))),
                c.blocked && el('div', 'flex flex-col gap-1 rounded-2xl border border-late/40 bg-late/10 p-4 text-sm',
                    el('span', 'font-bold text-late', t.blocked), el('span', '', t.blocked_text)),
                actions,
                c.note && el('p', 'card p-4 text-sm text-muted', c.note),
                card(el('h2', 'border-b border-line px-4 py-3 font-semibold', t.history),
                    ...(c.operations.length ? c.operations.map((op) => operationRow(op)) : [emptyLine(t.no_operations)])),
            ];
        },

        operation(data, c, type) {
            const node = document.getElementById('screen-operation').content.cloneNode(true);
            const form = node.querySelector('form');
            form.dataset.customerUuid = c.uuid;
            node.querySelector('[data-name]').textContent = c.name;
            node.querySelector('[data-back]').href = clientUrl(c);
            const credit = form.querySelector('input[value="credit"]');
            const canCredit = data.snapshot.can.credit && !c.blocked;
            credit.disabled = !canCredit;
            credit.closest('label').classList.toggle('opacity-40', !canCredit);
            form.querySelector(`input[value="${type === 'payment' || !canCredit ? 'payment' : 'credit'}"]`).checked = true;
            const date = form.querySelector('[name="date"]');
            date.value = today();
            date.max = today();
            form.querySelector('[data-balance-preview]').dataset.base = (c.cents / 100).toFixed(2);
            form.querySelector('[data-new-balance]').textContent = formatAmount(c.cents / 100);
            return [...node.children];
        },

        newClient() {
            return [...document.getElementById('screen-customer-form').content.cloneNode(true).children];
        },

        reminders({ clients }) {
            const late = clients.filter(isLate).sort((a, b) => b.cents - a.cents);
            return [heading(t.reminders), card(...(late.length ? late.map(clientRow) : [emptyLine(t.no_late)]))];
        },
    };

    // which screen is this address?
    const route = (data) => {
        const path = location.pathname.replace(/\/+$/, '') || '/';
        const params = new URLSearchParams(location.search);
        const missing = [emptyLine(t.client_missing)];
        let match;

        if (path === '/offline' && params.get('c')) {
            const client = data.clients.find((c) => c.uuid === params.get('c'));
            if (!client) return ['customers', missing];
            // it has been sent: the server's own page exists now
            if (client.id && navigator.onLine) location.replace(clientUrl(client));
            return ['customers', params.get('type') ? screens.operation(data, client, params.get('type')) : screens.client(data, client)];
        }
        if (path === '/customers/create') return ['new', screens.newClient()];
        if ((match = path.match(/^\/customers\/(\d+)(\/transactions\/create)?$/))) {
            const client = data.clients.find((c) => String(c.id) === match[1]);
            if (!client) return ['customers', missing];
            return ['customers', match[2] ? screens.operation(data, client, params.get('type')) : screens.client(data, client)];
        }
        if (path === '/customers') return ['customers', screens.clients(data)];
        if (path === '/reminders') return ['reminders', screens.reminders(data)];
        if (['/', '/dashboard', '/offline'].includes(path)) return ['dashboard', screens.dashboard(data)];
        return ['', [emptyLine(t.needs_net)]];
    };

    // light up the right menu entry
    const highlight = (screen) => {
        const path = { dashboard: '/dashboard', customers: '/customers', new: '/customers/create', reminders: '/reminders' }[screen];
        document.querySelectorAll('nav a').forEach((a) => {
            if (new URL(a.href).pathname === path) a.setAttribute('aria-current', 'page');
            else a.removeAttribute('aria-current');
        });
    };

    let shownLock = null;

    const render = () => {
        const data = localData();
        shownLock = lockReason();

        if (!data.snapshot) return app.replaceChildren(emptyLine(t.never_synced));
        if (shownLock === 'clock') return app.replaceChildren(emptyLine(t.clock));
        if (shownLock === 'unpaid') return app.replaceChildren(document.getElementById('screen-locked').content.cloneNode(true));

        const [screen, nodes] = route(data);
        app.replaceChildren(...nodes.filter(Boolean));
        highlight(screen);
    };

    // redraw when new data arrives, but never wipe a form being filled
    const redraw = () => {
        if (!app.querySelector('form') || lockReason() !== shownLock) render();
    };
    window.addEventListener('kridi:sync', redraw);
    render();

    // the "local cron": the subscription date is checked every minute, internet or not
    setInterval(() => {
        if (lockReason() !== shownLock) render();
    }, 60 * 1000);
}
