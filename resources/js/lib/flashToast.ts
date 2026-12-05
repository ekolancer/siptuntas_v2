import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

const actionMessages: Record<string, { title: string; description: string }> = {
    'Data berhasil disimpan.': {
        title: 'Data tersimpan',
        description: 'Perubahan pada data berhasil dicatat.',
    },
    'Data berhasil dihapus permanen.': {
        title: 'Data dihapus',
        description: 'Data yang dipilih telah dihapus permanen.',
    },
    'Temuan dan seluruh transaksi turunannya dihapus permanen.': {
        title: 'Temuan dihapus',
        description:
            'Temuan beserta seluruh transaksi turunannya telah dihapus permanen.',
    },
    'Laporan dan seluruh transaksi turunannya dihapus permanen.': {
        title: 'Laporan dihapus',
        description:
            'Laporan beserta seluruh transaksi turunannya telah dihapus permanen.',
    },
    'Data dinonaktifkan.': {
        title: 'Data dinonaktifkan',
        description: 'Data tidak lagi tersedia sebagai data aktif.',
    },
    'Permission diperbarui.': {
        title: 'Permission diperbarui',
        description: 'Hak akses role telah menggunakan konfigurasi terbaru.',
    },
    'Penugasan akses diperbarui.': {
        title: 'Penugasan akses diperbarui',
        description: 'Cakupan akses baru telah diterapkan pada akun.',
    },
    'Password diperbarui dan sesi lama dicabut.': {
        title: 'Password diperbarui',
        description: 'Sesi lama telah dicabut. Masuk kembali jika diminta.',
    },
    'TOTP direset. Pengguna wajib mendaftar ulang jika kebijakan mewajibkan TOTP.':
        {
            title: 'TOTP direset',
            description:
                'Pengguna perlu mendaftarkan ulang autentikator jika kebijakan mewajibkan TOTP.',
        },
    'Temuan berhasil ditambahkan.': {
        title: 'Temuan dicatat',
        description: 'Temuan baru berhasil ditambahkan ke laporan.',
    },
    'Laporan dan temuan berhasil dicatat.': {
        title: 'Laporan dicatat',
        description: 'Laporan dan temuan berhasil disimpan.',
    },
    'Surat Pernyataan Tuntas tersimpan untuk kondisi penyelesaian laporan saat ini.':
        {
            title: 'Pernyataan tuntas disimpan',
            description:
                'Dokumen tersimpan untuk kondisi penyelesaian laporan saat ini.',
        },
    'Laporan ditutup. Perubahan bisnis sekarang dikunci.': {
        title: 'Laporan ditutup',
        description: 'Perubahan pada laporan sekarang terkunci.',
    },
    'Laporan dibuka kembali. Penilaian temuan terdampak harus diulang.': {
        title: 'Laporan dibuka kembali',
        description: 'Penilaian pada temuan yang terdampak perlu diulang.',
    },
    'Koreksi laporan dicatat; penilaian temuan perlu diulang.': {
        title: 'Koreksi laporan dicatat',
        description: 'Penilaian temuan terkait perlu dilakukan kembali.',
    },
    'Koreksi dicatat dan penilaian temuan ini perlu diulang.': {
        title: 'Koreksi temuan dicatat',
        description: 'Penilaian temuan ini perlu dilakukan kembali.',
    },
    'Penanggung jawab diperbarui. Penilaian tetap dipertahankan.': {
        title: 'Penanggung jawab diperbarui',
        description: 'Penilaian yang sudah ada tetap dipertahankan.',
    },
    'Review tersimpan. Keputusan final sebelumnya tidak lagi berlaku.': {
        title: 'Review tersimpan',
        description:
            'Keputusan final sebelumnya tidak lagi berlaku dan perlu ditetapkan kembali.',
    },
    'Penilaian Verifikator disetujui.': {
        title: 'Penilaian disetujui',
        description: 'Keputusan Verifikator berhasil dicatat.',
    },
    'Penilaian dikembalikan ke Verifikator.': {
        title: 'Penilaian dikembalikan',
        description: 'Verifikator perlu meninjau dan memperbaiki penilaian.',
    },
    'Pengajuan bukti tersimpan. Review dan finalisasi temuan ini harus diulang.':
        {
            title: 'Bukti diajukan',
            description:
                'Review dan finalisasi temuan perlu dilakukan kembali.',
        },
    'Pengaturan disimpan.': {
        title: 'Pengaturan disimpan',
        description:
            'Konfigurasi baru telah diterapkan dan dicatat dalam audit.',
    },
    'Kebijakan keamanan disimpan. Kewajiban TOTP berlaku pada login berikutnya; batas login dan sesi berlaku pada request berikutnya.':
        {
            title: 'Kebijakan keamanan disimpan',
            description:
                'Kewajiban TOTP berlaku pada login berikutnya; batas login dan sesi berlaku pada request berikutnya.',
        },
    'Transport SMTP menerima pengiriman. Penerimaan di inbox belum dapat dipastikan.':
        {
            title: 'Pengiriman diterima server',
            description:
                'Server SMTP menerima pesan uji; pesan belum tentu sudah masuk ke inbox.',
        },
    'Pengujian SMTP gagal. Periksa pengaturan dan log operasional.': {
        title: 'Uji SMTP gagal',
        description:
            'Periksa konfigurasi server dan log operasional, lalu coba kembali.',
    },
    'Ekspor sedang disiapkan.': {
        title: 'Ekspor disiapkan',
        description: 'Berkas sedang diproses dan akan diunduh saat siap.',
    },
    'Profil Anda berhasil diperbarui.': {
        title: 'Profil diperbarui',
        description: 'Nama dan alamat email akun berhasil diperbarui.',
    },
    'Profile updated.': {
        title: 'Profil diperbarui',
        description: 'Nama dan alamat email akun berhasil diperbarui.',
    },
    'Password Anda berhasil diperbarui.': {
        title: 'Password diperbarui',
        description: 'Password akun Anda berhasil diganti.',
    },
    'Password updated.': {
        title: 'Password diperbarui',
        description: 'Password akun Anda berhasil diganti.',
    },
    'Sesi berakhir atau akun dinonaktifkan.': {
        title: 'Sesi berakhir',
        description:
            'Silakan masuk kembali. Jika akun dinonaktifkan, hubungi administrator.',
    },
    'Selamat datang kembali.': {
        title: 'Selamat datang kembali',
        description: 'Anda berhasil masuk ke ruang kerja.',
    },
};

function toastCopy(
    type: FlashToast['type'],
    message: string,
    data?: FlashToast,
) {
    const mapped = actionMessages[message];
    if (data?.title || data?.description || mapped) {
        return {
            title: data?.title ?? mapped?.title ?? message,
            description: data?.description ?? mapped?.description,
        };
    }
    const titles: Record<FlashToast['type'], string> = {
        success: 'Berhasil',
        info: 'Informasi',
        warning: 'Perlu perhatian',
        error: 'Terjadi kendala',
    };
    return { title: titles[type], description: message };
}

export function initializeFlashToast(): void {
    let pending: string | undefined;
    let settled = false;
    const messages = new Map<string, string>();
    const active = new Set<string>();
    const key = (visit: { method: string; url: URL }) =>
        `${visit.method}:${visit.url.pathname}`;

    function show(
        type: FlashToast['type'],
        message: string,
        data?: FlashToast,
    ): void {
        const copy = toastCopy(type, message, data);
        const signature = `${type}:${copy.title}:${copy.description ?? ''}`;
        const previous = messages.get(signature);
        const id = pending ?? previous ?? `message:${signature}`;
        if (previous && previous !== id) toast.dismiss(previous);
        messages.delete(signature);
        messages.set(signature, id);
        if (messages.size > 100) messages.delete(messages.keys().next().value!);
        toast[type](copy.title, {
            id,
            description: copy.description,
            duration: 5000,
        });
        settled = true;
    }

    router.on('before', (event) => {
        const visit = event.detail.visit;
        if (visit.method !== 'get' && active.has(key(visit)))
            event.preventDefault();
    });
    router.on('start', (event) => {
        const visit = event.detail.visit;
        if (visit.method === 'get') return;
        active.add(key(visit));
        pending = `request:${key(visit)}`;
        settled = false;
        if (visit.url.pathname === '/login') return;
        toast.loading('Sedang memproses', {
            id: pending,
            description: 'Perubahan Anda sedang disimpan.',
        });
    });
    router.on('success', (event) => {
        if (event.detail.page.component === 'Error') return;
        if (event.detail.page.component === 'auth/Login') {
            const notice =
                event.detail.page.props.loginLimitMessage ??
                event.detail.page.props.status;
            if (typeof notice === 'string' && notice) show('warning', notice);
            else if (pending) toast.dismiss(pending);
            return;
        }
        const flash = event.detail.page.props.flash as
            | Record<string, unknown>
            | undefined;
        let shown = settled;
        for (const type of ['success', 'error', 'warning', 'info'] as const) {
            if (typeof flash?.[type] === 'string' && flash[type]) {
                show(type, flash[type], {
                    type,
                    message: flash[type] as string,
                });
                shown = true;
            }
        }
        if (pending && !shown)
            show('success', 'Permintaan Anda selesai diproses.', {
                type: 'success',
                message: 'Permintaan Anda selesai diproses.',
                title: 'Perubahan tersimpan',
                description: 'Permintaan berhasil diproses.',
            });
    });
    router.on('error', (event) => {
        if (typeof event.detail.errors.session === 'string') {
            show('warning', event.detail.errors.session);
            return;
        }
        if (window.location.pathname === '/login') {
            const message = event.detail.errors.email;
            if (
                typeof message === 'string' &&
                message.startsWith('Batas percobaan login tercapai.')
            )
                show('warning', message);
            return;
        }
        show('error', 'Perubahan belum dapat disimpan.', {
            type: 'error',
            message: 'Perubahan belum dapat disimpan.',
            title: 'Perubahan belum tersimpan',
            description: 'Periksa pesan pada formulir, lalu coba lagi.',
        });
    });
    router.on('httpException', (event) => {
        const status = event.detail.response.status;
        if (status !== 401 && status !== 419) return;
        event.preventDefault();
        settled = true;
        if (pending) toast.dismiss(pending);
        if (status === 401) {
            router.visit('/login', { replace: true });
            return;
        }
        toast.warning('Sesi halaman berakhir', {
            id: 'session-expired',
            description:
                'Permintaan tidak diproses. Muat ulang halaman sebelum mencoba lagi.',
            duration: Infinity,
            action: {
                label: 'Muat ulang',
                onClick: () => window.location.reload(),
            },
        });
    });
    router.on('networkError', () =>
        show('error', 'Tidak dapat terhubung ke server.', {
            type: 'error',
            message: 'Tidak dapat terhubung ke server.',
            title: 'Koneksi terputus',
            description: pending
                ? 'Hasil tindakan belum dapat dipastikan. Periksa data sebelum mencoba lagi.'
                : 'Periksa koneksi internet Anda, lalu coba lagi.',
        }),
    );
    router.on('finish', (event) => {
        active.delete(key(event.detail.visit));
        if (pending && !settled) toast.dismiss(pending);
        pending = undefined;
        settled = false;
    });
    router.on('flash', (event) => {
        const data = (event as CustomEvent).detail?.flash?.toast as
            | FlashToast
            | undefined;
        if (data) show(data.type, data.message, data);
    });
}
