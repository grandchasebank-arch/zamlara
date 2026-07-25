import { resolvePortalIcon } from '@/lib/portal-icons';
import { cn } from '@/lib/utils';
import PortalLayout from '@/layouts/portal/portal-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { useTranslation } from 'react-i18next';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Account', href: '/account' }];

interface AccountLink {
    key: string;
    title: string;
    description: string;
    href: string;
    icon: string;
}

interface AccountProps {
    links: AccountLink[];
}

export default function Account({ links }: AccountProps) {
    const { t } = useTranslation('portal');

    return (
        <PortalLayout
            breadcrumbs={breadcrumbs}
            title={t('pages.account')}
            description={t('pages.accountDescription')}
            page="account"
        >
            <Head title={t('pages.account')} />

            <ul className="border-border divide-border bg-card divide-y overflow-hidden rounded-xl border">
                {links.map((item) => {
                    const Icon = resolvePortalIcon(item.icon);

                    return (
                        <li key={item.key}>
                            <Link
                                href={item.href}
                                prefetch="mount"
                                cacheFor="1m"
                                className={cn(
                                    'hover:bg-muted/50 flex min-w-0 items-center gap-3 px-4 py-4 transition-colors',
                                )}
                            >
                                <span className="bg-muted text-muted-foreground flex size-10 shrink-0 items-center justify-center rounded-full">
                                    <Icon className="size-5" />
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="text-foreground block text-sm font-medium">{item.title}</span>
                                    <span className="text-muted-foreground block truncate text-xs">{item.description}</span>
                                </span>
                                <ChevronRight className="text-muted-foreground size-4 shrink-0" aria-hidden />
                            </Link>
                        </li>
                    );
                })}
            </ul>
        </PortalLayout>
    );
}
