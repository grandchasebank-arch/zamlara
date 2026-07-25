import { SiteBrandMark } from '@/components/site-brand-mark';

export default function AppLogo() {
    return (
        <div className="flex min-w-0 flex-1 items-center text-left">
            <SiteBrandMark showName={false} iconSize={22} logoClassName="max-w-[9.5rem]" />
        </div>
    );
}
