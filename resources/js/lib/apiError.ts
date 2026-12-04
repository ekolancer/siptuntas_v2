export const redirectedToLogin = (response: Response) => {
    try {
        return (
            response.redirected && new URL(response.url).pathname === '/login'
        );
    } catch {
        return false;
    }
};

export async function apiErrorMessage(
    response: Response,
    fallback: string,
    fields: string[] = [],
): Promise<string> {
    if (
        response.status !== 422 ||
        !response.headers
            .get('content-type')
            ?.toLowerCase()
            .includes('application/json') ||
        !fields.length
    )
        return fallback;

    try {
        const payload: unknown = await response.json();
        if (!payload || typeof payload !== 'object') return fallback;

        const errors = (payload as { errors?: unknown }).errors;
        if (!errors || typeof errors !== 'object' || Array.isArray(errors))
            return fallback;

        const messages = fields.flatMap((field) => {
            const value = (errors as Record<string, unknown>)[field];
            return Array.isArray(value) &&
                value.every(
                    (message) =>
                        typeof message === 'string' && message.length <= 240,
                )
                ? (value as string[])
                : [];
        });
        const combined = messages.join(' ');
        return combined.length <= 480 ? combined || fallback : fallback;
    } catch {
        return fallback;
    }
}
