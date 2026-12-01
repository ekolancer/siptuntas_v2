import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';
import { parse } from '@vue/compiler-sfc';
import { baseParse } from '@vue/compiler-dom';

test('notification live region does not create an extra auth centering grid row', () => {
    const { descriptor } = parse(read('resources/js/layouts/auth/LoginLayout.vue'));
    const root = baseParse(descriptor.template.content);
    const main = root.children.find(node => node.tag === 'main');
    const elements = main.children.filter(node => node.type === 1);
    assert.equal(elements.length, 1);
    assert.equal(elements[0].tag, 'div');
    assert.ok(root.children.some(node => node.tag === 'Toaster'));
});

test('auth step transitions cancel previous motion without remounting forms and respect reduced motion', () => {
    const source = read('resources/js/layouts/auth/LoginLayout.vue');
    const body = source.match(/watch\(\[\(\) => page.component, \(\) => props.title\], \(\) => \{([\s\S]*?)\n\}, \{ flush: 'post' \}\);/)[1];
    let reduced = false, cancelled = 0;
    const calls = [];
    const element = {
        getAnimations: () => [{ cancel: () => cancelled++ }],
        animate: (...args) => calls.push(args),
    };
    const formBody = { value: element };
    const transition = runInNewContext(`() => {${body}}`, {
        formBody, window: { matchMedia: () => ({ matches: reduced }) },
    });
    transition();
    transition();
    assert.equal(calls.length, 2);
    assert.equal(cancelled, 2);
    assert.equal(calls[0][1].duration, 220);
    reduced = true;
    transition();
    assert.equal(calls.length, 2);
    assert.equal(formBody.value, element);
});

const read = path => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8');

test('all auth pages share LoginLayout while settings retain application layouts', () => {
    const source = read('resources/js/app.ts');
    const body = source.slice(source.indexOf('layout: (name) => {') + 'layout: '.length, source.indexOf('    withApp:'));
    const LoginLayout = {}, AppLayout = {}, SettingsLayout = {};
    const resolve = runInNewContext(`(${body.trim().replace(/,$/, '')})`, { LoginLayout, AppLayout, SettingsLayout });
    for (const name of ['Login', 'ForgotPassword', 'ResetPassword', 'TwoFactorChallenge', 'ConfirmPassword']) {
        assert.equal(resolve(`auth/${name}`), LoginLayout);
    }
    assert.equal(resolve('Error'), undefined);
    assert.equal(resolve('Dashboard'), AppLayout);
    assert.deepEqual(Array.from(resolve('Settings/Security')), [AppLayout, SettingsLayout]);
});

test('shared heading preserves login branding and reactive OTP/recovery titles', () => {
    const source = read('resources/js/layouts/auth/LoginLayout.vue');
    const expression = source.match(/const heading = computed\(([\s\S]*?)\);/)[1];
    const page = { component: 'auth/Login', props: { name: 'Portal Pengawasan' } };
    const props = { title: 'Masuk' };
    const heading = runInNewContext(`(${expression})`, { page, props });
    assert.equal(heading(), 'Masuk ke Portal Pengawasan');
    for (const title of ['Lupa password?', 'Buat password baru', 'Verifikasi dua faktor', 'Kode pemulihan', 'Konfirmasi password']) {
        page.component = 'auth/TwoFactorChallenge';
        props.title = title;
        assert.equal(heading(), title);
    }
    assert.match(source, /aria-labelledby="auth-title"/);
    assert.match(source, /<h1 id="auth-title">/);
});
