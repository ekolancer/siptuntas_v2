export function csrfHeaders(): Record<string, string> {
    const cookie = document.cookie
        .split('; ')
        .find((value) => value.startsWith('XSRF-TOKEN='));
    return cookie
        ? {
              'X-XSRF-TOKEN': decodeURIComponent(
                  cookie.slice('XSRF-TOKEN='.length),
              ),
          }
        : {};
}
