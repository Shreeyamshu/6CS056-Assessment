const member = document.body.dataset.member;
const prefix = 'cinematch:' + member + ':';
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
