import { test } from 'node:test';
import assert from 'node:assert/strict';
import { matchesFilter, nextCartCount } from './katalog-produk.js';

test('matchesFilter menampilkan semua kartu untuk filter "all"', () => {
    assert.equal(matchesFilter('bundel', 'all'), true);
    assert.equal(matchesFilter('isi-ulang', 'all'), true);
});

test('matchesFilter hanya meloloskan kategori yang dipilih', () => {
    assert.equal(matchesFilter('bundel', 'bundel'), true);
    assert.equal(matchesFilter('isi-ulang', 'bundel'), false);
    assert.equal(matchesFilter('isi-ulang', 'isi-ulang'), true);
});

test('nextCartCount menambah dari isi badge dan aman untuk nilai kosong', () => {
    assert.equal(nextCartCount('1'), 2);
    assert.equal(nextCartCount(''), 1);
    assert.equal(nextCartCount('abc'), 1);
    assert.equal(nextCartCount('3', 2), 5);
});
