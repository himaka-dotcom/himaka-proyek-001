export function clampQuantity(value, min = 1, max = 10) {
    const parsed = Number.parseInt(value, 10);
    if (Number.isNaN(parsed)) return min;
    return Math.min(max, Math.max(min, parsed));
}

export function formatRupiah(amount) {
    return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(amount);
}

export function lineTotal(unitPrice, quantity) {
    return unitPrice * clampQuantity(quantity);
}

export function initDetailProduk(root = document) {
    const qtyInput = root.querySelector('#qtyInput');
    const btnPlus = root.querySelector('#btnPlus');
    const btnMinus = root.querySelector('#btnMinus');
    const unitPriceEl = root.querySelector('#unitPriceDisplay');
    const subtotalEl = root.querySelector('#subtotalDisplay');
    const orderLink = root.querySelector('#btnOrder');

    if (!qtyInput || !btnPlus || !btnMinus || !unitPriceEl || !subtotalEl) return;

    const unitPrice = Number(unitPriceEl.dataset.basePrice);

    function render() {
        const quantity = clampQuantity(qtyInput.value);
        qtyInput.value = String(quantity);
        subtotalEl.textContent = formatRupiah(lineTotal(unitPrice, quantity));

        if (orderLink) {
            const url = new URL(orderLink.dataset.checkoutUrl, window.location.origin);
            url.searchParams.set('qty', String(quantity));
            orderLink.href = url.toString();
        }
    }

    btnPlus.addEventListener('click', () => {
        qtyInput.value = String(clampQuantity(Number(qtyInput.value) + 1));
        render();
    });

    btnMinus.addEventListener('click', () => {
        qtyInput.value = String(clampQuantity(Number(qtyInput.value) - 1));
        render();
    });

    render();
}

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => initDetailProduk());
}
