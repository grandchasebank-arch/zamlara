import { DefaultBrandMark } from '@/components/default-brand-mark';
import { cn } from '@/lib/utils';

interface AppLogoIconProps {
    className?: string;
    size?: number;
}

/** Default brand mark at 38×38 (or custom size). */
export default function AppLogoIcon({ className, size = 38 }: AppLogoIconProps) {
    return <DefaultBrandMark size={size} className={cn(className)} />;
}
