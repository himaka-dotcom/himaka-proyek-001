export function matchesFilter(category, filter) {
    return filter === 'all' || category === filter;
}

export function nextCartCount(current, step = 1) {
    const parsed = Number.parseInt(current, 10);
    return (Number.isNaN(parsed) ? 0 : parsed) + step;
}

export function initKatalogProduk(root = document) {
    const chips = root.querySelectorAll('.filter-chip');
    const cards = root.querySelectorAll('.product-card');
    const cartBadge = root.querySelector('#cart-badge');
    const modal = root.querySelector('#detail-modal');
    const modalBody = root.querySelector('#modal-body');

    chips.forEach((chip) => {
        chip.addEventListener('click', () => {
            chips.forEach((other) => other.setAttribute('aria-pressed', String(other === chip)));
            const filter = chip.dataset.filter ?? 'all';
            cards.forEach((card) => {
                card.classList.toggle('hidden', !matchesFilter(card.dataset.category, filter));
            });
        });
    });

    root.querySelectorAll('.order-btn').forEach((button) => {
        button.addEventListener('click', () => {
            if (cartBadge) cartBadge.textContent = String(nextCartCount(cartBadge.textContent));
            window.showToast?.(`${button.dataset.product} ditambahkan ke keranjang`);
        });
    });

    root.querySelectorAll('.detail-btn').forEach((button) => {
        button.addEventListener('click', () => {
            if (!modal || !modalBody) return;
            modalBody.textContent = button.dataset.detail ?? '';
            modal.showModal();
        });
    });

    if (modal) {
        modal.querySelectorAll('[data-close-modal]').forEach((button) => {
            button.addEventListener('click', () => modal.close());
        });
        modal.addEventListener('click', (event) => {
            if (event.target === modal) modal.close();
        });
    }
}

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => initKatalogProduk());
}
