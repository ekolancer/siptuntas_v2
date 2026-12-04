import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
export function useAccess() {
    const page = usePage();
    const permissions = computed(
        () =>
            (page.props.auth as { permissions?: string[] })?.permissions ?? [],
    );
    return {
        can: (permission: string) => permissions.value.includes(permission),
        page,
    };
}
export function money(value: unknown): string {
    if (value === null || value === undefined || value === '')
        return 'Tidak berlaku';
    if (typeof value !== 'string' && typeof value !== 'number')
        return 'Tidak berlaku';
    const raw = String(value);
    const [whole, decimal] = raw.split('.');
    return `Rp${whole.replace(/\B(?=(\d{3})+(?!\d))/g, '.')}${decimal && decimal !== '00' ? ',' + decimal : ''}`;
}
export { formatInstant as dateTime } from '@/lib/dateTime';
