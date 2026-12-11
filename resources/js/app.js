// Landing page interactions (moved from inline Blade scripts).

import qrcode from "qrcode-generator";

function renderQrCode() {
    const holder = document.getElementById("qr-code");
    if (!holder || holder.dataset.rendered === "true" || !holder.dataset.qrPayload) {
        return;
    }

    const qr = qrcode(0, "M");
    qr.addData(holder.dataset.qrPayload);
    qr.make();
    holder.innerHTML = qr.createSvgTag(4, 0);

    const svg = holder.querySelector("svg");
    if (svg) svg.setAttribute("class", "w-48 h-48 text-text-primary");
    holder.dataset.rendered = "true";
}

window.toggleFaq = function (button) {
    const content = button.nextElementSibling;
    const icon = button.querySelector(".material-symbols-outlined");
    if (
        content.style.display === "none" ||
        content.classList.contains("hidden")
    ) {
        content.style.display = "block";
        content.classList.remove("hidden");
        icon.style.transform = "rotate(180deg)";
    } else {
        content.style.display = "none";
        content.classList.add("hidden");
        icon.style.transform = "rotate(0deg)";
    }
};

document.addEventListener("DOMContentLoaded", function () {
    const toggles = document.querySelectorAll(".faq-toggle");
    toggles.forEach((toggle) => {
        toggle.addEventListener("click", function () {
            const content = this.nextElementSibling;
            const icon = this.querySelector(".faq-icon");
            const isExpanded = this.getAttribute("aria-expanded") === "true";

            toggles.forEach((otherToggle) => {
                if (otherToggle !== toggle) {
                    otherToggle.setAttribute("aria-expanded", "false");
                    otherToggle.nextElementSibling.classList.add("hidden");
                    const otherIcon = otherToggle.querySelector(".faq-icon");
                    if (otherIcon) otherIcon.classList.remove("rotate-180");
                }
            });

            if (isExpanded) {
                this.setAttribute("aria-expanded", "false");
                content.classList.add("hidden");
                if (icon) icon.classList.remove("rotate-180");
            } else {
                this.setAttribute("aria-expanded", "true");
                content.classList.remove("hidden");
                if (icon) icon.classList.add("rotate-180");
            }
        });
    });
});

window.toggleMobileNav = function (id, button) {
    const panel = document.getElementById(id);
    if (!panel) return;

    const willOpen = panel.classList.contains("hidden");
    panel.classList.toggle("hidden", !willOpen);
    button?.setAttribute("aria-expanded", String(willOpen));

    const icon = button?.querySelector(".material-symbols-outlined");
    if (icon) icon.textContent = willOpen ? "close" : "menu";
};

window.toggleQRModal = function (show, trigger) {
    const modal = document.getElementById("qr-modal");
    if (!modal) return;
    if (show) {
        const holder = document.getElementById("qr-code");
        const codeEl = document.getElementById("qr-order-code");

        if (holder && trigger) {
            holder.dataset.qrPayload = trigger.dataset.qrPayload ?? "";
            holder.dataset.rendered = "false";
        }
        if (codeEl && trigger?.dataset.orderCode) {
            codeEl.textContent = trigger.dataset.orderCode;
        }

        renderQrCode();
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    } else {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
};

window.showToast = function (message) {
    const toast = document.getElementById("toast-notification");
    const toastText = document.getElementById("toast-text");
    if (!toast || !toastText) return;

    toastText.textContent = message;
    toast.classList.remove("translate-y-24", "opacity-0");
    toast.classList.add("translate-y-0", "opacity-100");

    setTimeout(() => {
        toast.classList.remove("translate-y-0", "opacity-100");
        toast.classList.add("translate-y-24", "opacity-0");
    }, 3200);
};

window.triggerDownloadSimulation = function () {
    const code = document.getElementById("qr-order-code")?.textContent.trim();
    window.showToast(code
        ? `E-Tiket ${code} berhasil disimpan dalam format PNG.`
        : "E-Tiket berhasil disimpan dalam format PNG.");
};

window.simulateSearch = function () {
    const code = document.getElementById("bookingCode").value.trim();
    const nim = document.getElementById("nimCode").value.trim();
    const btn = document.getElementById("search-btn");

    if (btn) {
        btn.innerHTML =
            '<span class="material-symbols-outlined animate-spin text-[18px]">progress_activity</span><span>Memeriksa...</span>';

        setTimeout(() => {
            btn.innerHTML =
                '<span>Lacak Pesanan</span><span class="material-symbols-outlined text-[18px]">arrow_forward</span>';
            window.showToast("Data tiket terkini berhasil diperbarui secara langsung.");

            const resultSec = document.getElementById("result-section");
            if (resultSec) {
                resultSec.scrollIntoView({ behavior: "smooth", block: "start" });
            }
        }, 500);
    }
};