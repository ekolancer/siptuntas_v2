import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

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
