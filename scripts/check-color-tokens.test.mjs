import assert from 'node:assert/strict';
import { test } from 'node:test';
import { checkSource } from './check-color-tokens.mjs';

await test('accepts semantic consumers, layout values and inherited icon colors', () => {
    assert.deepEqual(
        checkSource(`
        .card { color: var(--foreground); background: var(--card); width: 3px; }
        <svg fill="currentColor" />
        <p class="text-link text-[12px] bg-primary/90" />
    `),
        [],
    );
});

await test('rejects independent colors in CSS, utilities, JS and SVG', () => {
    for (const source of [
        '.x { color: #123456; }',
        '.x { background: rgb(1 2 3); }',
        '.x { color: oklch(60% .2 260); }',
        '.x { color: navy; }',
        '.x { border: 1px solid red; }',
        '<svg fill="white" />',
        '<div class="dark:hover:bg-blue-600/40" />',
        '<div class="text-[rebeccapurple]" />',
        "const config = { backgroundColor: '#fff' };",
    ])
        assert.ok(checkSource(source).length > 0, source);
});

await test('accepts semantic color mixing and sidebar component tokens', () => {
    assert.deepEqual(
        checkSource(
            '.x { background: color-mix(in srgb, var(--primary) 50%, transparent); }',
        ),
        [],
    );
    assert.deepEqual(
        checkSource(
            '.x { --sidebar-width: 16rem; }',
            'resources/js/components/ui/sidebar/Sidebar.vue',
        ),
        [],
    );
    assert.deepEqual(
        checkSource(
            "const style = { '--sidebar-width': SIDEBAR_WIDTH };",
            'resources/js/components/ui/sidebar/SidebarProvider.vue',
        ),
        [],
    );
    assert.ok(
        checkSource(
            '.x { background: var(--palette-accent); }',
            'resources/js/components/ui/sidebar/SidebarProvider.vue',
        ).length > 0,
    );
});

await test('rejects local token overrides and palette bypasses', () => {
    for (const source of [
        '.page { --primary: var(--card); }',
        "const style = { '--primary': 'var(--card)' };",
        "root.style.setProperty('--primary', value);",
        '.x { color: var(--palette-blue); }',
        '.page { --page-color: var(--primary); }',
    ])
        assert.ok(checkSource(source).length > 0, source);
});

await test('allows global definitions and token-only toast adapters', () => {
    assert.deepEqual(
        checkSource(
            ':root { --primary: #3b82f6; }',
            'resources/css/tokens.css',
        ),
        [],
    );
    assert.deepEqual(
        checkSource(
            '.toast { --toast-bg: var(--success-surface); }',
            'resources/js/components/ui/sonner/Sonner.vue',
        ),
        [],
    );
    assert.ok(
        checkSource(
            '.toast { --toast-bg: #fff; }',
            'resources/js/components/ui/sonner/Sonner.vue',
        ).length > 0,
    );
});
