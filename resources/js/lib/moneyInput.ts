export function formatMoneyInput(value: string | null | undefined): string {
    if (!value) return '';
    const [whole, fraction] = value.split('.');
    return (
        whole.replace(/\B(?=(\d{3})+(?!\d))/g, '.') +
        (fraction === undefined ? '' : `,${fraction}`)
    );
}

export function parseMoneyInput(value: string, pasted = false): string | null {
    const text = value.trim().replace(/\s/g, '');
    if (!text) return '';
    let normalized = text;
    if (text.includes(',')) {
        if (!/^(?:\d+|\d{1,3}(?:\.\d{3})+),\d{0,2}$/.test(text)) return null;
        normalized = text.replace(/\./g, '').replace(',', '.');
    } else if (!pasted || /^\d{1,3}(?:\.\d{3})+$/.test(text)) {
        normalized = text.replace(/\./g, '');
    }
    if (!/^\d{1,22}(?:\.\d{0,2})?$/.test(normalized)) return null;
    return normalized;
}
