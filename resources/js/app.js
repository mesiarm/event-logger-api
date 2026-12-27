const TOKEN_KEY = 'el_token';
const CLIENT_ID_KEY = 'el_client_id';

// Zdieľaný klient bez admin práv, len na vyskúšanie appky bez vlastných údajov.
const DEMO_CLIENT = { client_id: 2, secret: 'i6OIjB2CTofALO9Z6Rvnud9FoqfvLkY1jCzNAkyz' };

// Fiktívny e-shop na simuláciu reálnej integrácie — klik v UI posiela presne
// taký event, aký by poslala skutočná appka (produktová stránka, košík, objednávka).
const SHOP_PRODUCTS = [
    { id: 'sku-headphones', name: 'Bezdrôtové slúchadlá', price: 49.99, emoji: '🎧' },
    { id: 'sku-watch', name: 'Fitness náramok', price: 29.5, emoji: '⌚' },
    { id: 'sku-bottle', name: 'Termofľaša', price: 14.9, emoji: '🧴' },
];

// Posledné odoslané eventy v tejto relácii (len na zobrazenie, nič sa neukladá).
let recentEvents = [];
let cart = [];

const app = document.getElementById('app');

const getToken = () => localStorage.getItem(TOKEN_KEY);
const getClientId = () => localStorage.getItem(CLIENT_ID_KEY);

function setSession(token, clientId) {
    localStorage.setItem(TOKEN_KEY, token);
    localStorage.setItem(CLIENT_ID_KEY, clientId);
}

function clearSession() {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(CLIENT_ID_KEY);
}

async function api(path, options = {}) {
    const response = await fetch(`/api${path}`, {
        ...options,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...(getToken() ? { Authorization: `Bearer ${getToken()}` } : {}),
            ...options.headers,
        },
    });

    if (response.status === 401) {
        clearSession();
        renderLogin('Relácia vypršala, prihlás sa znova.');
        throw new Error('unauthenticated');
    }

    const data = await response.json().catch(() => ({}));

    return { ok: response.ok, status: response.status, data };
}

function card(contentHtml, extraClasses = '') {
    return `<div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm ${extraClasses}">${contentHtml}</div>`;
}

function renderLogin(notice = '') {
    app.innerHTML = `
        <div class="flex min-h-full items-center justify-center px-4 py-16">
            <div class="w-full max-w-sm">
                <div class="mb-8 text-center">
                    <h1 class="text-2xl font-semibold text-slate-900">Event Logger</h1>
                    <p class="mt-1 text-sm text-slate-500">Prihlás sa ako API klient</p>
                </div>
                ${card(`
                    <form id="login-form" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700" for="client_id">Client ID</label>
                            <input id="client_id" name="client_id" type="number" required
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700" for="secret">Secret</label>
                            <input id="secret" name="secret" type="password" required
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        </div>
                        <div id="login-error" class="hidden rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700"></div>
                        <button type="submit"
                            class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
                            Prihlásiť sa
                        </button>
                    </form>
                    <div class="mt-4 border-t border-slate-200 pt-4 text-center">
                        <button id="demo-login" type="button"
                            class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                            Vyskúšať ako demo (bez registrácie)
                        </button>
                    </div>
                `)}
            </div>
        </div>
    `;

    const errorBox = document.getElementById('login-error');
    if (notice) {
        errorBox.textContent = notice;
        errorBox.classList.remove('hidden');
    }

    const performLogin = async (clientId, secret) => {
        errorBox.classList.add('hidden');

        const { ok, data } = await api('/login', {
            method: 'POST',
            body: JSON.stringify({ client_id: Number(clientId), secret }),
        });

        if (!ok) {
            errorBox.textContent = data.message || 'Prihlásenie zlyhalo.';
            errorBox.classList.remove('hidden');
            return;
        }

        setSession(data.token, clientId);
        renderDashboard();
    };

    document.getElementById('login-form').addEventListener('submit', (event) => {
        event.preventDefault();
        performLogin(document.getElementById('client_id').value, document.getElementById('secret').value);
    });

    document.getElementById('demo-login').addEventListener('click', () => {
        performLogin(DEMO_CLIENT.client_id, DEMO_CLIENT.secret);
    });
}

function barList(counts) {
    const entries = Object.entries(counts || {});

    if (entries.length === 0) {
        return '<p class="text-sm text-slate-400">Žiadne dáta.</p>';
    }

    const max = Math.max(...entries.map(([, count]) => count));

    return `
        <ul class="space-y-2">
            ${entries.map(([type, count]) => `
                <li>
                    <div class="flex items-center justify-between text-sm">
                        <span class="truncate font-mono text-slate-700">${escapeHtml(type)}</span>
                        <span class="ml-2 shrink-0 font-medium text-slate-900">${count}</span>
                    </div>
                    <div class="mt-1 h-1.5 w-full rounded-full bg-slate-100">
                        <div class="h-1.5 rounded-full bg-indigo-500" style="width: ${(count / max) * 100}%"></div>
                    </div>
                </li>
            `).join('')}
        </ul>
    `;
}

function escapeHtml(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function statTile(label, value) {
    return `
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">${label}</p>
            <p class="mt-1 text-2xl font-semibold text-slate-900">${value}</p>
        </div>
    `;
}

async function renderDashboard() {
    app.innerHTML = `
        <div class="mx-auto max-w-4xl px-4 py-10">
            <header class="mb-8 flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-slate-900">Event Logger</h1>
                    <p class="text-sm text-slate-500">Klient #${escapeHtml(getClientId())}</p>
                </div>
                <div class="flex items-center gap-3">
                    <a href="/docs/api" target="_blank" rel="noopener"
                        class="text-sm font-medium text-slate-500 hover:text-slate-700">
                        API dokumentácia
                    </a>
                    <a href="https://github.com/mesiarm/event-logger-api" target="_blank" rel="noopener"
                        class="text-sm font-medium text-slate-500 hover:text-slate-700">
                        GitHub
                    </a>
                    <button id="logout" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-100">
                        Odhlásiť sa
                    </button>
                </div>
            </header>

            <div id="notice" class="mb-6 hidden rounded-lg px-3 py-2 text-sm"></div>

            <section class="mb-8">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Moje štatistiky</h2>
                    <button id="refresh" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Obnoviť</button>
                </div>
                <div id="my-stats"></div>
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Simulácia reálneho e-shopu</h2>
                ${card(`
                    <p class="mb-4 text-sm text-slate-500">
                        Klikaním simuluješ návštevníka e-shopu — každá akcia pošle reálny event cez API presne tak,
                        ako by to urobila skutočná appka integrovaná s Event Loggerom.
                    </p>
                    <div class="grid gap-3 sm:grid-cols-3">
                        ${SHOP_PRODUCTS.map((product) => `
                            <div class="rounded-lg border border-slate-200 p-3 text-center">
                                <div class="text-3xl">${product.emoji}</div>
                                <p class="mt-1 text-sm font-medium text-slate-700">${escapeHtml(product.name)}</p>
                                <p class="text-xs text-slate-400">${product.price.toFixed(2)} €</p>
                                <button type="button" data-product="${product.id}"
                                    class="shop-add mt-2 w-full rounded-lg bg-slate-900 px-2 py-1.5 text-xs font-medium text-white hover:bg-slate-700">
                                    Pridať do košíka
                                </button>
                            </div>
                        `).join('')}
                    </div>
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-4">
                        <p class="text-sm text-slate-600">Košík: <span id="cart-summary">prázdny</span></p>
                        <div class="flex gap-2">
                            <button type="button" id="burst-send"
                                class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100">
                                simulovať 5 návštevníkov naraz
                            </button>
                            <button type="button" id="checkout" disabled
                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-sm font-medium text-white shadow-sm hover:bg-emerald-500 disabled:cursor-not-allowed disabled:opacity-40">
                                Dokončiť objednávku
                            </button>
                        </div>
                    </div>
                `)}
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Odoslať vlastný event (pokročilé)</h2>
                ${card(`
                    <form id="event-form" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700" for="event_type">Event type</label>
                            <input id="event_type" name="event_type" type="text" required placeholder="page.view"
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700" for="payload">Payload (JSON)</label>
                            <textarea id="payload" name="payload" rows="4" required
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">{"foo": "bar"}</textarea>
                        </div>
                        <div id="event-error" class="hidden rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700"></div>
                        <button type="submit"
                            class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
                            Odoslať
                        </button>
                    </form>
                `)}
            </section>

            <section class="mb-8">
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Posledné odoslané (táto relácia)</h2>
                ${card('<ul id="recent-events" class="space-y-1 text-sm"><li class="text-slate-400">Zatiaľ nič.</li></ul>')}
            </section>

            <section id="admin-section" class="hidden">
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Globálne štatistiky (admin)</h2>
                <div id="admin-stats"></div>
            </section>
        </div>
    `;

    recentEvents = [];
    cart = [];

    document.getElementById('logout').addEventListener('click', () => {
        clearSession();
        renderLogin();
    });

    document.getElementById('refresh').addEventListener('click', loadStats);

    const errorBox = document.getElementById('event-error');
    const notice = document.getElementById('notice');

    const sendEvent = async (eventType, payload) => {
        errorBox.classList.add('hidden');

        const { ok, status, data } = await api('/events', {
            method: 'POST',
            body: JSON.stringify({ event_type: eventType, payload }),
        });

        recentEvents.unshift({ eventType, ok, info: ok ? `prijaté (${status})` : (data.message || 'chyba'), at: new Date() });
        recentEvents.length = Math.min(recentEvents.length, 8);
        renderRecentEvents();

        if (!ok) {
            const message = data.errors
                ? Object.values(data.errors).flat().join(' ')
                : data.message || 'Event sa nepodarilo odoslať.';
            errorBox.textContent = message;
            errorBox.classList.remove('hidden');
            return false;
        }

        notice.textContent = `Event prijatý na spracovanie (status ${status}). Štatistiky sa aktualizujú po spracovaní na pozadí.`;
        notice.className = 'mb-6 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700';
        return true;
    };

    document.getElementById('event-form').addEventListener('submit', async (event) => {
        event.preventDefault();

        const eventType = document.getElementById('event_type').value;
        const payloadRaw = document.getElementById('payload').value;

        let payload;
        try {
            payload = JSON.parse(payloadRaw);
        } catch {
            errorBox.textContent = 'Payload musí byť platný JSON objekt.';
            errorBox.classList.remove('hidden');
            return;
        }

        await sendEvent(eventType, payload);
        await loadStats();
    });

    document.querySelectorAll('.shop-add').forEach((button) => {
        button.addEventListener('click', async () => {
            const product = SHOP_PRODUCTS.find((p) => p.id === button.dataset.product);
            cart.push(product);
            updateCartSummary();
            await sendEvent('shop.cart_item_added', { product_id: product.id, name: product.name, price: product.price });
            await loadStats();
        });
    });

    document.getElementById('checkout').addEventListener('click', async () => {
        const total = Math.round(cart.reduce((sum, p) => sum + p.price, 0) * 100) / 100;

        await sendEvent('shop.order_completed', {
            order_id: `demo-${Date.now()}`,
            items: cart.length,
            total,
            currency: 'EUR',
        });

        cart = [];
        updateCartSummary();
        await loadStats();
    });

    document.getElementById('burst-send').addEventListener('click', async (event) => {
        event.target.disabled = true;

        for (let i = 0; i < 5; i++) {
            const product = SHOP_PRODUCTS[Math.floor(Math.random() * SHOP_PRODUCTS.length)];
            const action = Math.random() < 0.5 ? 'shop.product_viewed' : 'shop.cart_item_added';
            await sendEvent(action, { product_id: product.id, name: product.name, price: product.price });
        }

        await loadStats();
        event.target.disabled = false;
    });

    // Simuluje, že návštevník si už pri príchode pozrel úvodnú stránku.
    sendEvent('shop.product_viewed', { product_id: SHOP_PRODUCTS[0].id, name: SHOP_PRODUCTS[0].name, price: SHOP_PRODUCTS[0].price })
        .then(loadStats);

    await loadStats();
}

function updateCartSummary() {
    const summary = document.getElementById('cart-summary');
    const checkoutButton = document.getElementById('checkout');
    if (!summary || !checkoutButton) return;

    if (cart.length === 0) {
        summary.textContent = 'prázdny';
    } else {
        const total = cart.reduce((sum, p) => sum + p.price, 0);
        summary.textContent = `${cart.length} ${cart.length === 1 ? 'položka' : 'položky'} · ${total.toFixed(2)} €`;
    }

    checkoutButton.disabled = cart.length === 0;
}

function renderRecentEvents() {
    const list = document.getElementById('recent-events');
    if (!list) return;

    if (recentEvents.length === 0) {
        list.innerHTML = '<li class="text-slate-400">Zatiaľ nič.</li>';
        return;
    }

    list.innerHTML = recentEvents.map((entry) => `
        <li class="flex items-center justify-between border-b border-slate-100 py-1 last:border-0">
            <span class="font-mono text-slate-700">${escapeHtml(entry.eventType)}</span>
            <span class="text-xs ${entry.ok ? 'text-slate-400' : 'text-red-500'}">
                ${entry.at.toLocaleTimeString('sk-SK')} · ${escapeHtml(entry.info)}
            </span>
        </li>
    `).join('');
}

async function loadStats() {
    const myStats = document.getElementById('my-stats');
    const { ok, data } = await api('/stats');

    if (ok) {
        myStats.innerHTML = `
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                ${statTile('Celkom eventov', data.total_events)}
                ${statTile('Za posledných 24h', data.events_last_24h)}
            </div>
            <div class="mt-4">
                ${card(barList(data.events_by_type))}
            </div>
        `;
    }

    const adminResult = await api('/admin/stats').catch(() => null);
    const adminSection = document.getElementById('admin-section');

    if (adminResult && adminResult.ok) {
        const admin = adminResult.data;
        adminSection.classList.remove('hidden');
        document.getElementById('admin-stats').innerHTML = `
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                ${statTile('Celkom eventov', admin.total_events)}
                ${statTile('Aktívni klienti', `${admin.total_clients.active} / ${admin.total_clients.total}`)}
                ${statTile('Za posledných 24h', admin.events_last_24h)}
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                ${card(`<h3 class="mb-2 text-sm font-medium text-slate-600">Eventy podľa typu</h3>${barList(admin.events_by_type)}`)}
                ${card(`
                    <h3 class="mb-2 text-sm font-medium text-slate-600">Top klienti</h3>
                    <ul class="space-y-1 text-sm">
                        ${admin.events_by_client.map((row) => `
                            <li class="flex items-center justify-between">
                                <span class="truncate text-slate-700">${escapeHtml(row.client_name || `Klient #${row.client_id}`)}</span>
                                <span class="font-medium text-slate-900">${row.count}</span>
                            </li>
                        `).join('') || '<li class="text-slate-400">Žiadne dáta.</li>'}
                    </ul>
                `)}
            </div>
        `;
    } else {
        adminSection.classList.add('hidden');
    }
}

if (getToken()) {
    renderDashboard();
} else {
    renderLogin();
}
