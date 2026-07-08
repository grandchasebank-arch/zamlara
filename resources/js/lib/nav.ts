/**
 * Compare Inertia page URLs with nav item paths (ignores query strings / trailing slashes).
 */
export function isNavItemActive(currentUrl: string, itemUrl: string): boolean {
    const normalize = (url: string): string => url.split('?')[0].replace(/\/$/, '') || '/';
    const current = normalize(currentUrl);
    const item = normalize(itemUrl);

    return current === item || current.startsWith(`${item}/`);
}
