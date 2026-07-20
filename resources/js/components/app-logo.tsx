import { SiteBrandMark } from '@/components/site-brand-mark';

export default function AppLogo() {
    return (
        <div className="flex min-w-0 flex-1 items-center text-left">
            <SiteBrandMark iconSize={38} nameClassName="truncate text-sm leading-none font-semibold" />
        </div>
    );
}
