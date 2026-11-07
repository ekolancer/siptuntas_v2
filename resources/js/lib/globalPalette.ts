export function applyGlobalPalette(
    fields: { token: string; key: string }[],
    settings: Record<string, string | number | boolean | null>,
): void {
    for (const { token, key } of fields) {
        const value = settings[key];
        if (
            /^--palette-[a-z0-9-]+$/.test(token) &&
            typeof value === 'string' &&
            /^#[0-9a-f]{6}$/i.test(value)
        ) {
            document.documentElement.style.setProperty(token, value);
        }
    }
}
