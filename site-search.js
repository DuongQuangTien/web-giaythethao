const siteSearch = document.querySelector('.site-search');
const searchForm = siteSearch.querySelector('form');
const searchInput = searchForm.elements.q;
const searchButton = searchForm.querySelector('button');
const suggestionsPanel = siteSearch.querySelector('.site-search-suggestions');
const searchStatus = siteSearch.querySelector('.site-search-status');
const searchResults = siteSearch.querySelector('.site-search-results');
const allResultsLink = siteSearch.querySelector('.site-search-all');
let searchRequest;

function closeSuggestions() {
    searchRequest?.abort();
    suggestionsPanel.hidden = true;
    searchButton.setAttribute('aria-expanded', 'false');
}

function createSuggestion(product) {
    const item = document.createElement('li');
    const link = document.createElement('a');
    link.href = 'products_detail.php?id=' + product.id;

    if (product.image) {
        const image = document.createElement('img');
        image.src = product.image;
        image.alt = '';
        link.append(image);
    }

    const details = document.createElement('span');
    const name = document.createElement('strong');
    const price = document.createElement('span');
    name.textContent = product.name;
    price.textContent = product.price;
    details.append(name, price);
    link.append(details);
    item.append(link);
    return item;
}

searchForm.addEventListener('submit', async event => {
    event.preventDefault();
    searchRequest?.abort();
    const request = new AbortController();
    searchRequest = request;

    const resultsUrl = new URL(searchForm.action);
    const term = searchInput.value.trim();
    if (term) {
        resultsUrl.searchParams.set('q', term);
    }
    const suggestionsUrl = new URL(resultsUrl);
    suggestionsUrl.searchParams.set('format', 'suggestions');

    searchStatus.textContent = 'Đang tìm sản phẩm…';
    searchResults.replaceChildren();
    allResultsLink.hidden = true;
    suggestionsPanel.hidden = false;
    searchButton.setAttribute('aria-expanded', 'true');

    try {
        const response = await fetch(suggestionsUrl, { signal: request.signal });
        if (!response.ok) {
            window.location.assign(resultsUrl);
            return;
        }
        const products = await response.json();
        if (request.signal.aborted) {
            return;
        }

        searchResults.replaceChildren(...products.map(createSuggestion));
        searchStatus.textContent = products.length ? 'Sản phẩm gợi ý' : 'Không tìm thấy sản phẩm phù hợp.';
        allResultsLink.href = resultsUrl;
        allResultsLink.hidden = products.length === 0;
    } catch {
        if (!request.signal.aborted) {
            window.location.assign(resultsUrl);
        }
    }
});

searchInput.addEventListener('input', closeSuggestions);
siteSearch.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !suggestionsPanel.hidden) {
        closeSuggestions();
        searchInput.focus();
    }
});
document.addEventListener('click', event => {
    if (!siteSearch.contains(event.target)) {
        closeSuggestions();
    }
});
