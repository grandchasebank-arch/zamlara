import { PORTAL_LAYOUT_DEFAULTS } from '@/layouts/portal/portal-layout-config';
import { type PortalThemeConfig, type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';

/**
 * Mobile bottom bar shows only on primary destinations (tab destinations).
 * Detail / focused flows (receipt, payment, settings) hide it — standard SPA tab-bar pattern.
 */
export function isPortalMobileNavVisible(
    component: string,
    mobileNav?: PortalThemeConfig['mobile_nav'] | null,
): boolean {
    const allowlist = mobileNav?.visible_on_components;

    if (!allowlist || allowlist.length === 0) {
        return true;
    }

    return allowlist.includes(component);
}

/** Shell clearance + whether to render PortalMobileNav. */
export function usePortalMobileNavVisibility() {
    const page = usePage<SharedData>();
    const mobileNav = page.props.portalTheme?.mobile_nav;
    const visible = isPortalMobileNavVisible(page.component, mobileNav);
    const clearance = visible
        ? (page.props.portalTheme?.layout?.mobile_nav_clearance ?? PORTAL_LAYOUT_DEFAULTS.mobile_nav_clearance)
        : '0px';

    return { visible, clearance };
}
