import { QuickActionTile } from '@/components/portal/quick-action-tile';
import { cn } from '@/lib/utils';
import { type PortalThemeNavItem } from '@/types';

interface QuickActionSliderProps {
    actions: PortalThemeNavItem[];
    className?: string;
}

/**
 * Quick actions: horizontal snap slider on mobile, equal grid from md up
 * so desktop shows every tile without scrolling.
 */
export function QuickActionSlider({ actions, className }: QuickActionSliderProps) {
    if (actions.length === 0) {
        return null;
    }

    return (
        <div className={cn('min-w-0', className)}>
            <div
                className={cn(
                    'flex snap-x snap-mandatory gap-3 overflow-x-auto overscroll-x-contain scroll-smooth px-0.5 pb-1',
                    '[-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden',
                    'md:grid md:grid-cols-2 md:overflow-visible md:pb-0 lg:grid-cols-4',
                )}
            >
                {actions.map((action) => (
                    <QuickActionTile
                        key={action.key}
                        label={action.label ?? action.title ?? action.key}
                        description={action.description}
                        href={action.href ?? action.url ?? '#'}
                        icon={action.icon}
                        tone={action.tone}
                        className="w-[min(72%,15rem)] shrink-0 snap-start md:w-auto md:min-w-0 md:shrink md:snap-align-none"
                    />
                ))}
            </div>
        </div>
    );
}
