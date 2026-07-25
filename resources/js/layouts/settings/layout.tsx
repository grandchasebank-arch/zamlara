import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { PORTAL_LAYOUT_DEFAULTS, resolvePortalMaxWidthClass, resolvePortalPageMaxWidth } from '@/layouts/portal/portal-layout-config';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

export default function SettingsLayout({ children }: { children: React.ReactNode }) {
    const { t } = useTranslation('common');
    const { portalTheme } = usePage<SharedData>().props;
    const layout = portalTheme?.layout ?? PORTAL_LAYOUT_DEFAULTS;
    const maxWidth = resolvePortalPageMaxWidth('settings', layout);
    const currentPath = typeof window !== 'undefined' ? window.location.pathname : '';

    const sidebarNavItems = [
        {
            title: t('settings.profile'),
            url: '/settings/profile',
        },
        {
            title: t('settings.password'),
            url: '/settings/password',
        },
        {
            title: t('settings.appearance'),
            url: '/settings/appearance',
        },
    ];

    return (
        <div className={cn('px-4 py-6', resolvePortalMaxWidthClass(maxWidth, layout))}>
            <Heading title={t('settings.title')} description={t('settings.description')} />

            <div className="flex flex-col space-y-8 lg:flex-row lg:space-x-12 lg:space-y-0">
                <aside className="w-full max-w-xl lg:w-48">
                    <nav className="flex flex-col space-y-1 space-x-0">
                        {sidebarNavItems.map((item) => (
                            <Button
                                key={item.url}
                                size="sm"
                                variant="ghost"
                                asChild
                                className={cn('w-full justify-start', {
                                    'bg-muted': currentPath === item.url,
                                })}
                            >
                                <Link href={item.url} prefetch>
                                    {item.title}
                                </Link>
                            </Button>
                        ))}
                    </nav>
                </aside>

                <Separator className="my-6 md:hidden" />

                <div className="flex-1 md:max-w-2xl">
                    <section className="max-w-xl space-y-12">{children}</section>
                </div>
            </div>
        </div>
    );
}
