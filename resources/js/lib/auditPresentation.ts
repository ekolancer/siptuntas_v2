import { formatCalendarDate, formatInstantPart } from '@/lib/dateTime';
function scalar(value: unknown): string {
    return typeof value === 'string' ||
        typeof value === 'number' ||
        typeof value === 'boolean'
        ? String(value)
        : '';
}
export type AuditRecord = Record<string, unknown> & { id: number };
export const auditModules: Record<string, string> = {
    route: 'Akses aplikasi',
    'settings.site': 'Identitas situs',
    'settings.smtp': 'Email SMTP',
    'settings.theme': 'Tema aplikasi',
    security_policy: 'Kebijakan keamanan',
    log_retention: 'Retensi log',
    monitoring: 'Monitoring',
    reviews: 'Penilaian',
    finalizations: 'Finalisasi',
    dashboards: 'Dashboard',
    users: 'Akun pengguna',
    user: 'Akun pengguna',
    roles: 'Role',
    access_assignments: 'Penugasan akses',
    organizational_units: 'Organisasi',
    organizations: 'Organisasi',
    verifier_teams: 'Tim Verifikator',
    employees: 'Pegawai',
    trainings: 'Diklat',
    reports: 'Laporan',
    audit_reports: 'Laporan',
    audit_report: 'Laporan',
    findings: 'Temuan',
    evidence: 'Bukti tindak lanjut',
    audit_logs: 'Audit aktivitas',
    system_logs: 'Log operasional',
    settings: 'Pengaturan aplikasi',
    site_settings: 'Pengaturan aplikasi',
    auth: 'Autentikasi',
    http: 'Permintaan aplikasi',
    access: 'Akses aplikasi',
    smtp: 'Email',
    retention: 'Retensi log',
    user_access_assignments: 'Penugasan akses',
    finding: 'Temuan',
    report: 'Laporan',
    export: 'Ekspor',
    attachment: 'Lampiran',
    file_assets: 'Berkas pendukung',
};
const verbs: Record<string, string> = {
    created: 'Menambahkan data',
    updated: 'Mengubah data',
    archived: 'Mengarsipkan data',
    downloaded: 'Mengunduh berkas',
    exported: 'Mengekspor data',
    permissions_changed: 'Mengubah permission role',
    assigned: 'Menetapkan akses',
    password_reset: 'Mereset password',
    password_recovered: 'Memulihkan password',
    totp_reset: 'Mereset authenticator',
    login: 'Masuk ke aplikasi',
    login_failed: 'Percobaan masuk gagal',
    logout: 'Keluar dari aplikasi',
    corrected: 'Mengoreksi data',
    finalized: 'Memfinalisasi temuan',
    reassigned: 'Mengubah penanggung jawab',
    returned: 'Mengembalikan tindak lanjut',
    submitted: 'Mengirim tindak lanjut',
    reviewed: 'Menilai tindak lanjut',
    link_opened: 'Membuka tautan bukti',
    export_requested: 'Meminta ekspor laporan',
    export_completed: 'Menyelesaikan ekspor laporan',
    export_downloaded: 'Mengunduh ekspor laporan',
    statement_uploaded: 'Mengunggah surat pernyataan',
    statement_downloaded: 'Mengunduh surat pernyataan',
    test_accepted: 'Mengirim pengujian email',
    test_failed: 'Pengujian email gagal',
    completed: 'Menyelesaikan proses',
    bootstrapped: 'Menyiapkan akun awal',
    succeeded: 'Memproses permintaan',
    failed: 'Permintaan gagal',
    denied: 'Akses ditolak',
    deleted: 'Menghapus data secara permanen',
    closed: 'Menutup laporan',
    reopened: 'Membuka kembali laporan',
};
export const auditFields: Record<string, string> = {
    route: 'Halaman yang diakses',
    name: 'Nama',
    username: 'Username',
    email: 'Email',
    is_active: 'Status akun / data',
    code: 'Kode',
    description: 'Deskripsi',
    title: 'Judul',
    reason: 'Alasan',
    permissions: 'Permission yang ditetapkan',
    permission_codes: 'Kewenangan saat kejadian',
    role_id: 'ID role',
    user_id: 'ID akun pengguna',
    scope_type: 'Cakupan akses',
    scope_unit_id: 'ID unit cakupan',
    employee_id: 'ID pegawai',
    organizational_unit_id: 'ID unit organisasi',
    parent_id: 'ID unit induk',
    lock_version: 'Versi data',
    created_at: 'Dibuat pada',
    updated_at: 'Diubah pada',
    archived_at: 'Diarsipkan pada',
    before: 'Sebelumnya',
    after: 'Sesudah perubahan',
    old: 'Sebelumnya',
    new: 'Sesudah perubahan',
    ip: 'Alamat IP',
    user_agent: 'Perangkat / browser',
    filters: 'Filter',
    action: 'Aktivitas',
    response_status: 'Status HTTP',
    password_changed: 'Password diperbarui',
    factor_reset: 'Authenticator direset',
    assignment_id: 'ID penugasan',
    finding_id: 'ID temuan',
    report_id: 'ID laporan',
    status: 'Status',
    published_at: 'Tanggal terbit',
    count: 'Jumlah',
    http_method: 'Metode HTTP',
    route_name: 'Rute aplikasi',
    request_id: 'ID permintaan',
    handling_unit_id: 'ID inspektorat penanganan',
    login_identifier: 'Akun yang dicoba',
    source: 'Sumber laporan',
    business_status: 'Status rekomendasi',
    decision_source: 'Pihak yang menetapkan keputusan',
    affected_finding_ids: 'Temuan yang terdampak',
    finding_ids: 'Temuan yang dihapus',
    submission_id: 'Pengajuan bukti',
    revision_no: 'Versi bukti',
    review_id: 'Penilaian',
    finalization_id: 'Verifikasi akhir',
    attachment_id: 'Lampiran',
    statement_id: 'Surat pernyataan',
    archive_name: 'Nama arsip',
    sha256: 'Sidik jari arsip',
    archived_events: 'Catatan yang diarsipkan',
    removed_rotated_logs: 'Catatan lama yang dihapus',
    recipient: 'Penerima email uji',
};
export function readableKey(value: unknown): string {
    const text = scalar(value);
    return (
        auditFields[text] ??
        auditModules[text] ??
        text
            .replaceAll('_', ' ')
            .replaceAll('.', ' · ')
            .replace(/^./, (c) => c.toLocaleUpperCase('id-ID'))
    );
}
export function parseAudit(value: unknown): unknown {
    if (typeof value !== 'string' || !/^[\s]*[[{]/.test(value)) return value;
    try {
        return JSON.parse(value);
    } catch {
        return value;
    }
}
export function auditActor(row: AuditRecord): string {
    const snapshot = parseAudit(row.actor_snapshot);
    if (
        snapshot &&
        typeof snapshot === 'object' &&
        'name' in snapshot &&
        typeof snapshot.name === 'string' &&
        snapshot.name.trim()
    )
        return snapshot.name;
    if (row.actor_type === 'system') return 'Sistem otomatis';
    if (row.actor_type === 'anonymous') return 'Pengunjung tanpa login';
    return 'Nama pengguna tidak tersedia';
}
export function auditAction(row: AuditRecord): string {
    const code = scalar(row.action);
    const verb = code.split('.').slice(1).join('.');
    return verbs[verb] ?? readableKey(code || 'Aktivitas tidak tercatat');
}
export function auditDescription(row: AuditRecord): string {
    const changes = parseAudit(row.sanitized_changes);
    const details =
        changes && typeof changes === 'object'
            ? (changes as Record<string, unknown>)
            : {};
    const route = auditRoute(details.route);

    if (row.action === 'auth.login')
        return 'Pengguna berhasil masuk ke aplikasi.';
    if (row.action === 'auth.logout') return 'Pengguna keluar dari aplikasi.';
    if (row.action === 'auth.login_failed') {
        return details.login_identifier
            ? `Gagal masuk menggunakan akun ${scalar(details.login_identifier)}.`
            : 'Upaya masuk gagal; nama akun tidak tersedia.';
    }
    if (row.action === 'access.denied') return `Akses ke ${route} ditolak.`;
    if (row.action === 'reports.closed')
        return 'Laporan ditutup setelah tindak lanjut selesai.';
    if (row.action === 'reports.reopened')
        return 'Laporan dibuka kembali untuk tindak lanjut.';
    if (row.action === 'findings.reassigned')
        return 'Penanggung jawab tindak lanjut temuan diubah.';
    if (row.action === 'evidence.submitted')
        return 'Bukti tindak lanjut dikirim untuk ditinjau.';
    if (row.action === 'evidence.reviewed')
        return 'Bukti tindak lanjut telah ditinjau.';
    if (row.action === 'findings.returned')
        return 'Tindak lanjut dikembalikan untuk diperbaiki.';
    if (row.action === 'findings.finalized')
        return 'Hasil tindak lanjut temuan diverifikasi dan ditetapkan.';

    const relevant = Object.entries(details)
        .filter(
            ([key]) => !['route', 'status', 'response_status'].includes(key),
        )
        .slice(0, 2)
        .map(
            ([key, value]) => `${readableKey(key)}: ${auditValue(value, key)}`,
        );
    return relevant.length
        ? `${auditAction(row)}. ${relevant.join(' · ')}.`
        : `${auditAction(row)}.`;
}
export function auditResult(value: unknown): string {
    return (
        (
            {
                succeeded: 'Berhasil',
                failed: 'Gagal',
                denied: 'Ditolak',
            } as Record<string, string>
        )[scalar(value)] ?? readableKey(value || 'Tidak tercatat')
    );
}
export function auditDate(value: unknown, time = false): string {
    if (!value) return 'Tidak tercatat';
    return formatInstantPart(
        value,
        time
            ? {
                  hour: '2-digit',
                  minute: '2-digit',
                  second: '2-digit',
                  hourCycle: 'h23',
              }
            : { day: 'numeric', month: 'short', year: 'numeric' },
    );
}
export function auditRoute(value: unknown): string {
    const routes: Record<string, string> = {
        dashboard: 'Dashboard',
        'admin.index': 'Daftar administrasi',
        'admin.store': 'Form tambah data administrasi',
        'admin.update': 'Form ubah data administrasi',
        'admin.archive': 'Pengarsipan data administrasi',
        'operations.index': 'Monitoring',
        'operations.audit': 'Audit aktivitas',
        'operations.logs': 'Log operasional',
        'operations.audit_export': 'Ekspor audit aktivitas',
        'platform.settings': 'Pengaturan aplikasi',
        'reports.index': 'Daftar laporan',
        'reports.show': 'Detail laporan',
        'findings.show': 'Detail temuan',
        'notifications.index': 'Notifikasi',
        login: 'Halaman masuk',
        logout: 'Keluar dari aplikasi',
    };
    return (
        routes[scalar(value)] ?? readableKey(value || 'Halaman tidak tercatat')
    );
}
export function auditRoutePath(value: unknown): string | null {
    const path = scalar(value).replace(/^\/+|\/+$/g, '');
    const segments = path.split('/').filter(Boolean);
    if (!segments.length) return null;

    if (segments[0] === 'administrasi') {
        const labels: Record<string, string> = {
            organizations: 'Unit organisasi',
            'tim-verif': 'Tim Verifikator',
            employees: 'Pegawai dan diklat',
            trainings: 'Diklat',
            users: 'Akun pengguna',
            roles: 'Role dan permission',
            'unit-organisasi': 'Unit organisasi',
            pegawai: 'Pegawai dan diklat',
            diklat: 'Diklat',
            pengguna: 'Akun pengguna',
            peran: 'Role dan permission',
        };
        const resource = labels[segments[1] ?? ''];
        if (resource) return `Administrasi · ${resource}`;
    }

    if (segments[0] === 'laporan')
        return segments.length > 1 ? 'Detail laporan' : 'Daftar laporan';
    if (segments[0] === 'temuan') return 'Detail temuan';
    if (segments[0] === 'operasional' && segments[1] === 'audit')
        return 'Audit aktivitas';
    if (segments[0] === 'operasional' && segments[1] === 'log')
        return 'Log operasional';

    return path
        .replaceAll('-', ' ')
        .replaceAll('/', ' · ')
        .replace(/^./, (c) => c.toLocaleUpperCase('id-ID'));
}
export function auditValue(value: unknown, key = ''): string {
    if (value == null || value === '') return 'Tidak diisi';
    if (value === '[REDACTED]') return 'Disamarkan untuk keamanan';
    if (
        key === 'is_active' &&
        [0, 1, '0', '1', 't', 'f'].includes(value as string | number)
    )
        return [1, '1', 't'].includes(value as string | number)
            ? 'Aktif'
            : 'Tidak aktif';
    if (typeof value === 'boolean')
        return key === 'is_active'
            ? value
                ? 'Aktif'
                : 'Tidak aktif'
            : value
              ? 'Ya'
              : 'Tidak';
    if (key.endsWith('_date') && typeof value === 'string')
        return formatCalendarDate(value);
    if (key.endsWith('_at') && typeof value === 'string')
        return `${auditDate(value)}, ${auditDate(value, true)} WIB`;
    if (key === 'scope_type')
        return (
            (
                {
                    global: 'Seluruh organisasi',
                    handling_inspectorate: 'Inspektorat penanganan',
                    audited_eselon1: 'Unit diperiksa · Eselon I',
                    audited_eselon2: 'Unit diperiksa · Eselon II',
                    assigned: 'Sesuai penugasan',
                } as Record<string, string>
            )[scalar(value)] ?? readableKey(value)
        );
    if (key === 'route') return auditRoute(value);
    if (key === 'status' && typeof value === 'number')
        return `${value} · ${{ 200: 'Permintaan berhasil', 201: 'Data berhasil dibuat', 204: 'Permintaan selesai', 302: 'Dialihkan ke halaman lain', 403: 'Akses ditolak', 404: 'Halaman tidak ditemukan', 419: 'Sesi kedaluwarsa', 422: 'Validasi gagal', 500: 'Kesalahan server' }[value] ?? 'Status respons HTTP'}`;
    if (key === 'result') return auditResult(value);
    if (['permissions', 'permission_codes'].includes(key)) {
        const parts = scalar(value).split('.');
        const verb = parts.pop() ?? '';
        const module = parts.join('.');
        const label = (
            {
                view: 'Lihat',
                manage: 'Kelola',
                create: 'Tambah',
                update: 'Ubah',
                archive: 'Arsipkan',
                export: 'Ekspor',
                publish: 'Terbitkan',
                download: 'Unduh',
                assign: 'Tetapkan',
                review: 'Nilai',
                finalize: 'Finalisasi',
                correct: 'Koreksi',
                submit: 'Ajukan',
                reset_password: 'Atur ulang password',
                reset_totp: 'Reset authenticator',
                reassign: 'Alihkan penanggung jawab',
                statement_upload: 'Unggah surat pernyataan',
                statement_view: 'Lihat surat pernyataan',
                close: 'Tutup',
                reopen: 'Buka kembali',
                test: 'Uji koneksi',
            } as Record<string, string>
        )[verb];
        return label
            ? `${label} ${auditModules[module] ?? readableKey(module)}`
            : readableKey(value);
    }
    return scalar(value);
}
