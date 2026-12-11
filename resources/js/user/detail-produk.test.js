import { test } from 'node:test';
import assert from 'node:assert/strict';
import { clampQuantity, checkoutUrl, formatRupiah, initDetailProduk, lineTotal } from './detail-produk.js';

test('clampQuantity menjepit 1..50 dan menangani input bukan angka', () => {
    assert.equal(clampQuantity('3'), 3);
    assert.equal(clampQuantity(0), 1);
    assert.equal(clampQuantity('99'), 50);
    assert.equal(clampQuantity('abc'), 1);
    assert.equal(clampQuantity(''), 1);
});

test('lineTotal mengalikan harga satuan dengan kuantitas terjepit', () => {
    assert.equal(lineTotal(50000, 1), 50000);
    assert.equal(lineTotal(50000, 3), 150000);
    assert.equal(lineTotal(50000, 99), 2500000);
});

test('formatRupiah memakai pemisah ribuan dan tanpa desimal', () => {
    assert.equal(formatRupiah(150000), 'Rp 150.000');
    assert.equal(formatRupiah(50000.5), 'Rp 50.001');
});

test('checkoutUrl membawa qty terjepit dan sesi terpilih', () => {
    assert.equal(checkoutUrl('http://localhost/checkout', 3, 7), 'http://localhost/checkout?qty=3&session=7');
    assert.equal(checkoutUrl('http://localhost/checkout', 99, null), 'http://localhost/checkout?qty=50');
    assert.equal(checkoutUrl('http://localhost/checkout?session=9', 1, 7), 'http://localhost/checkout?qty=1&session=7');
});

test('checkoutUrl membawa produk terpilih', () => {
    assert.equal(
        checkoutUrl('http://localhost/checkout', 3, 7, 4),
        'http://localhost/checkout?qty=3&session=7&paper_type_id=4'
    );
});

test('render meneruskan id produk ke checkout', () => {
    const orderLink = {
        dataset: { checkoutUrl: 'http://localhost/checkout', paperTypeId: '4' },
        href: '',
    };
    const elements = {
        '#qtyInput': { value: '1' },
        '#btnPlus': { addEventListener() {} },
        '#btnMinus': { addEventListener() {} },
        '#unitPriceDisplay': { dataset: { basePrice: '50000' } },
        '#subtotalDisplay': { textContent: '' },
        '#btnOrder': orderLink,
        'input[name="pickup_session"]:checked': null,
    };
    const root = {
        querySelector(selector) { return elements[selector] ?? null; },
        querySelectorAll() { return []; },
    };

    initDetailProduk(root);

    assert.equal(orderLink.href, 'http://localhost/checkout?qty=1&paper_type_id=4');
});
