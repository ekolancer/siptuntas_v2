export function initializeTheme(): void {
    if (typeof window === 'undefined') return;
    document.documentElement.classList.remove('dark');
    localStorage.removeItem('appearance');
    document.cookie = 'appearance=light;path=/;max-age=31536000;SameSite=Lax';
}
