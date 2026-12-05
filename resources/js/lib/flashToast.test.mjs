import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';
import ts from 'typescript';

function harness(pathname = '/login') {
    const handlers = {};
    const calls = [];
    const toast = Object.fromEntries(
        ['loading', 'success', 'warning', 'error', 'info', 'dismiss'].map(
            (type) => [type, (...args) => calls.push({ type, args })],
        ),
    );
    const router = {
        on: (name, handler) => {
            handlers[name] = handler;
        },
        visit: (url) => calls.push({ type: 'visit', url }),
    };
    const source = ts.transpileModule(
        readFileSync(new URL('./flashToast.ts', import.meta.url), 'utf8'),
        {
            compilerOptions: { module: ts.ModuleKind.CommonJS },
        },
    ).outputText;
    const exports = {};
    vm.runInNewContext(source, {
        exports,
        require: (id) => (id === '@inertiajs/vue3' ? { router } : { toast }),
        window: { location: { pathname, reload() {} } },
    });
    exports.initializeFlashToast();
    return { handlers, calls };
}

await test('login rate-limit validation shows warning instead of generic save error', () => {
    const { handlers, calls } = harness();
    handlers.error({
        detail: {
            errors: {
                email: 'Batas percobaan login tercapai. Tunggu 60 detik sebelum mencoba lagi.',
            },
        },
    });
    assert.equal(calls.length, 1);
    assert.equal(calls[0].type, 'warning');
    handlers.error({
        detail: { errors: { email: 'Kredensial tidak sesuai.' } },
    });
    assert.equal(calls.length, 1);
});

await test('redirect to login never reports unsaved mutation as successful', () => {
    const { handlers, calls } = harness('/settings/profile');
    handlers.start({
        detail: {
            visit: {
                method: 'put',
                url: new URL('https://app.test/settings/profile'),
            },
        },
    });
    handlers.success({
        detail: {
            page: {
                component: 'auth/Login',
                props: { status: 'Sesi login berakhir.' },
            },
        },
    });
    assert.equal(calls.at(-1).type, 'warning');
    assert.equal(
        calls.some((call) => call.type === 'success'),
        false,
    );
});

await test('CSRF error remains warning and does not trigger save success', () => {
    const { handlers, calls } = harness('/pengaturan/aplikasi');
    handlers.error({
        detail: { errors: { session: 'Sesi halaman sudah berakhir.' } },
    });
    assert.equal(calls.at(-1).type, 'warning');
    assert.equal(
        calls.some((call) => call.type === 'success'),
        false,
    );
});

await test('401 redirects automatically while 419 offers page recovery without retrying mutation', () => {
    for (const status of [401, 419]) {
        const { handlers, calls } = harness('/settings/profile');
        let prevented = false;
        handlers.httpException({
            detail: { response: { status } },
            preventDefault() {
                prevented = true;
            },
        });
        assert.equal(prevented, true);
        if (status === 401) {
            assert.equal(calls.at(-1).type, 'visit');
            assert.equal(calls.at(-1).url, '/login');
            assert.equal(
                calls.some((call) => call.type === 'success'),
                false,
            );
            continue;
        }
        assert.equal(calls.at(-1).type, 'warning');
        assert.equal(calls.at(-1).args[1].duration, Infinity);
        assert.equal(
            calls.at(-1).args[1].action.label,
            status === 401 ? 'Masuk kembali' : 'Muat ulang',
        );
    }
});
