export const PORTAL_MAX_WIDTHS = {
    full: 'max-w-none',
    '4xl': 'mx-auto w-full max-w-4xl',
    '7xl': 'mx-auto w-full max-w-7xl',
} as const;

export type PortalMaxWidth = keyof typeof PORTAL_MAX_WIDTHS;

export const PORTAL_CONTENT_SPACING = 'flex h-full flex-1 flex-col gap-6 p-4 pb-20 md:p-6 md:pb-6';
