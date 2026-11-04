function scalar(value: unknown): string {
    return typeof value === 'string' ||
        typeof value === 'number' ||
        typeof value === 'boolean'
        ? String(value)
        : '';
}
export type AuditRecord = Record<string, unknown> & { id: number };
export const auditModules: Record<string, string> = {
    route: 'Halaman aplikasi',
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
    roles: 'Role',
    access_assignments: 'Penugasan akses',
    organizational_units: 'Organisasi',
    organizations: 'Organisasi',
    employees: 'Pegawai',
    trainings: 'Diklat',
    reports: 'Laporan',
    audit_reports: 'Laporan',
    findings: 'Temuan',
    evidence: 'Bukti tindak lanjut',
    news: 'Berita',
    documents: 'Dokumen',
    correspondence: 'Persuratan',
    correspondence_items: 'Persuratan',
    dispositions: 'Disposisi surat',
    audit_logs: 'Audit aktivitas',
    system_logs: 'Log operasional',
    settings: 'Pengaturan aplikasi',
    site_settings: 'Pengaturan aplikasi',
    auth: 'Autentikasi',
    http: 'Permintaan aplikasi',
    smtp: 'Email',
    retention: 'Retensi log',
    user_access_assignments: 'Penugasan akses',
    finding: 'Temuan',
    report: 'Laporan',
    export: 'Ekspor',
    content: 'Konten',
    attachment: 'Lampiran',
};
const verbs: Record<string, string> = {
    accessed: 'Mengakses halaman aplikasi',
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
    return row.actor_user_id != null
        ? `Pengguna #${scalar(row.actor_user_id)}`
        : 'Pelaku tidak tercatat';
}
export function auditAction(row: AuditRecord): string {
    const code = scalar(row.action);
    const verb = code.split('.').slice(1).join('.');
    return verbs[verb] ?? readableKey(code || 'Aktivitas tidak tercatat');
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
    const raw = scalar(value);
    const normalized =
        /^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?$/.test(raw)
            ? raw.replace(' ', 'T') + '+07:00'
            : raw;
    const date = new Date(normalized);
    if (Number.isNaN(date.getTime())) return scalar(value);
    return new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta',
        ...(time
            ? {
                  hour: '2-digit',
                  minute: '2-digit',
                  second: '2-digit',
                  hour12: false,
              }
            : { day: 'numeric', month: 'short', year: 'numeric' }),
    }).format(date);
}
export function auditRoute(value: unknown): string {
    const routes: Record<string, string> = {
        dashboard: 'Dashboard',
        home: 'Portal publik',
        'admin.index': 'Data administrasi',
        'admin.store': 'Penambahan data administrasi',
        'admin.update': 'Perubahan data administrasi',
        'admin.archive': 'Pengarsipan data administrasi',
        'operations.index': 'Monitoring',
        'operations.audit': 'Audit aktivitas',
        'operations.logs': 'Log operasional',
        'operations.audit_export': 'Ekspor audit aktivitas',
        'platform.settings': 'Pengaturan aplikasi',
        'content.index': 'Konten dan persuratan',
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
