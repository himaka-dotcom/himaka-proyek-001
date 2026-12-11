export function clampQuantity(value, min = 1, max = 50) {
    const parsed = Number.parseInt(value, 10);
    if (Number.isNaN(parsed)) return min;
    return Math.min(max, Math.max(min, parsed));
}

export function formatRupiah(amount) {
    return (
        "Rp " +
        new Intl.NumberFormat("id-ID", { maximumFractionDigits: 0 }).format(
            amount,
        )
    );
}

export function lineTotal(unitPrice, quantity) {
    clampQuantity(quantity);
    return unitPrice;
}

export function checkoutUrl(base, quantity, sessionId, paperTypeId = null) {
    const url = new URL(base, "http://localhost");
    url.searchParams.delete("session");
    url.searchParams.delete("paper_type_id");
    url.searchParams.set("qty", String(clampQuantity(quantity)));
    if (sessionId) url.searchParams.set("session", String(sessionId));
    if (paperTypeId) url.searchParams.set("paper_type_id", String(paperTypeId));
    return url.toString();
}

export function initDetailProduk(root = document) {
    const qtyInput = root.querySelector("#qtyInput");
    const btnPlus = root.querySelector("#btnPlus");
    const btnMinus = root.querySelector("#btnMinus");
    const unitPriceEl = root.querySelector("#unitPriceDisplay");
    const subtotalEl = root.querySelector("#subtotalDisplay");
    const orderLink = root.querySelector("#btnOrder");
    const sessionInputs = root.querySelectorAll('input[name="pickup_session"]');

    if (!qtyInput || !btnPlus || !btnMinus || !unitPriceEl || !subtotalEl)
        return;

    const unitPrice = Number(unitPriceEl.dataset.basePrice);

    function render() {
        const quantity = clampQuantity(qtyInput.value);
        qtyInput.value = String(quantity);
        subtotalEl.textContent = formatRupiah(lineTotal(unitPrice, quantity));

        if (orderLink) {
            const sessionId =
                root.querySelector('input[name="pickup_session"]:checked')
                    ?.value ?? null;
            orderLink.href = checkoutUrl(
                orderLink.dataset.checkoutUrl,
                quantity,
                sessionId,
                orderLink.dataset.paperTypeId ?? null,
            );
        }
    }

    btnPlus.addEventListener("click", () => {
        qtyInput.value = String(clampQuantity(Number(qtyInput.value) + 1));
        render();
    });

    btnMinus.addEventListener("click", () => {
        qtyInput.value = String(clampQuantity(Number(qtyInput.value) - 1));
        render();
    });

    sessionInputs.forEach((input) => input.addEventListener("change", render));

    render();
}

if (typeof document !== "undefined") {
    document.addEventListener("DOMContentLoaded", () => initDetailProduk());
}
