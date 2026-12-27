const member = document.body.dataset.member;
const basePath = document.body.dataset.base || '';
const prefix = 'cinematch:' + (basePath ? basePath + ':' : '') + member + ':';
const preferences = document.querySelector('#preferences');
const feedback = preferences?.querySelector('[role=status]');

function store(key, value, temporary = false) {
    if (!member) return;
    try {
        const storage = temporary ? sessionStorage : localStorage;
        if (value === undefined) return JSON.parse(storage.getItem(prefix + key));
        if (value === null) storage.removeItem(prefix + key);
        else storage.setItem(prefix + key, JSON.stringify(value));
    } catch {
        if (feedback) feedback.textContent = 'Browser storage is unavailable. You can still browse and search.';
    }
}

function clearPersonalData() {
    for (const key of ['theme', 'genres', 'searches', 'titles']) store(key, null);
    store('filters', null, true);
}

if (member) {
    document.querySelector('[data-logout]')?.addEventListener('submit', clearPersonalData);
    document.body.classList.toggle('midnight', store('theme') === 'midnight');
}

if (preferences) {
    preferences.hidden = false;
    if (location.hash === '#preferences') preferences.open = true;
    const theme = preferences.querySelector('[data-theme]');
    theme.value = document.body.classList.contains('midnight') ? 'midnight' : 'cinema';
    theme.addEventListener('change', () => {
        document.body.classList.toggle('midnight', theme.value === 'midnight');
        store('theme', theme.value);
    });

    const choices = [...preferences.querySelectorAll('input[type=checkbox]')];
    const favourites = document.querySelector('[data-favourites]');
    const saved = store('genres');
    function renderGenres() {
        favourites.replaceChildren();
        for (const choice of choices.filter(item => item.checked)) {
            const link = document.createElement('a');
            link.textContent = choice.value;
            const url = new URL(document.getElementById('filters').action);
            url.searchParams.set('genre', choice.value);
            link.href = url;
            favourites.append(link);
        }
        favourites.hidden = !favourites.childElementCount;
    }
    for (const choice of choices) {
        choice.checked = Array.isArray(saved) && saved.includes(choice.value);
        choice.addEventListener('change', () => {
            renderGenres();
            store('genres', choices.filter(item => item.checked).map(item => item.value));
        });
    }
    renderGenres();
}

function recent(key) {
    const items = store(key);
    return Array.isArray(items) ? items.slice(0, 5) : [];
}

function rememberSearch(value) {
    const term = value.trim();
    if (term.length < 2) return;
    const older = recent('searches').filter(item =>
        typeof item === 'string' && item.toLowerCase() !== term.toLowerCase());
    store('searches', [term, ...older].slice(0, 5));
}

const title = document.querySelector('.feature.details h1');
if (member && title) {
    const item = { name: title.textContent.trim(), path: location.pathname.slice(basePath.length) };
    const older = recent('titles').filter(entry => entry?.path !== item.path);
    store('titles', [item, ...older].slice(0, 5));
}

if (preferences) {
    const filters = document.getElementById('filters');
    const historyPanel = document.getElementById('recent');
    const searches = historyPanel.querySelector('[data-searches]');
    const titles = historyPanel.querySelector('[data-titles]');
    const restore = historyPanel.querySelector('[data-restore]');
    const selects = [...filters.querySelectorAll('select')];

    function addLink(parent, label, url) {
        const link = document.createElement('a');
        link.textContent = label;
        link.href = url;
        parent.append(link);
    }

    function renderHistory() {
        searches.replaceChildren();
        titles.replaceChildren();
        for (const term of recent('searches')) {
            if (typeof term !== 'string' || !term || term.length > 100) continue;
            const url = new URL(filters.action);
            url.searchParams.set('q', term);
            addLink(searches, term, url);
        }
        for (const item of recent('titles')) {
            if (typeof item?.name !== 'string' || typeof item.path !== 'string') continue;
            if (!/^\/(movies|tv-series|anime)\/[a-z0-9_-]+$/i.test(item.path)) continue;
            addLink(titles, item.name, basePath + item.path);
        }
        searches.parentElement.hidden = !searches.childElementCount;
        titles.parentElement.hidden = !titles.childElementCount;
        const previous = store('filters', undefined, true);
        const url = new URL(filters.action);
        for (const select of selects) {
            const value = previous?.[select.name];
            if (value && [...select.options].some(option => option.value === value)) {
                url.searchParams.set(select.name, value);
            }
        }
        restore.hidden = !url.search || url.href === location.href;
        restore.href = url;
        historyPanel.hidden = !titles.childElementCount && !searches.childElementCount && restore.hidden;
    }

    function rememberFilters() {
        const active = selects.filter(select => select.value);
        if (active.length) {
            store('filters', Object.fromEntries(active.map(select => [select.name, select.value])), true);
        }
        renderHistory();
    }

    rememberSearch(filters.elements.q.value);
    rememberFilters();
    filters.addEventListener('submit', () => {
        rememberSearch(filters.elements.q.value);
        renderHistory();
    });
    filters.addEventListener('results-updated', rememberFilters);
    filters.querySelector('a').addEventListener('click', () => store('filters', null, true));
    historyPanel.querySelector('button').addEventListener('click', () => {
        store('searches', null);
        store('titles', null);
        store('filters', null, true);
        renderHistory();
        filters.elements.q.focus();
    });
}
