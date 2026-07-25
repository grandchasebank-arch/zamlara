function readCookie(name: string): string | null {
    const match = document.cookie.match(new RegExp(`(?:^|; )${name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}=([^;]*)`));

    return match ? decodeURIComponent(match[1]) : null;
}

export function getXsrfToken(): string {
    return readCookie('XSRF-TOKEN') ?? '';
}

export async function portalFetch<T>(url: string, init: RequestInit = {}): Promise<T> {
    const headers = new Headers(init.headers);
    headers.set('Accept', 'application/json');
    headers.set('X-Requested-With', 'XMLHttpRequest');

    if (init.method && init.method.toUpperCase() !== 'GET') {
        headers.set('X-XSRF-TOKEN', getXsrfToken());
    }

    const response = await fetch(url, {
        ...init,
        credentials: 'same-origin',
        headers,
    });

    if (!response.ok) {
        throw new Error(`Request failed (${response.status})`);
    }

    return response.json() as Promise<T>;
}
