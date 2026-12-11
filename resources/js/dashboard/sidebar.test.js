import { test } from 'node:test';
import assert from 'node:assert/strict';
import { clampSidebarWidth, SIDEBAR_DEFAULT, SIDEBAR_MAX, SIDEBAR_MIN } from './sidebar.js';

test('clampSidebarWidth menjepit lebar ke rentang sidebar', () => {
    assert.equal(clampSidebarWidth(100), SIDEBAR_MIN);
    assert.equal(clampSidebarWidth(320), 320);
    assert.equal(clampSidebarWidth('360'), 360);
    assert.equal(clampSidebarWidth(999), SIDEBAR_MAX);
    assert.equal(clampSidebarWidth('abc'), SIDEBAR_DEFAULT);
    assert.equal(clampSidebarWidth(null), SIDEBAR_DEFAULT);
});
