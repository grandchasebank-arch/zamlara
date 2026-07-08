import { Alert, AlertDescription } from '@/components/ui/alert';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Skeleton } from '@/components/ui/skeleton';
import { CalloutCard } from '@/components/portal/callout-card';
import { FormField } from '@/components/portal/form-field';
import { PageHero } from '@/components/portal/page-hero';
import InputError from '@/components/input-error';
import PortalLayout from '@/layouts/portal/portal-layout';
import { type BreadcrumbItem, type MemberProfile, type SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { Info, Link2, MapPin, User, type LucideIcon } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Profile', href: '/profile' }];

type ProfileFormData = {
    name: string;
    title: string;
    location: string;
    avatar_url: string;
};

type EditableFieldKey = keyof ProfileFormData;

interface EditableFieldConfig {
    key: EditableFieldKey;
    label: string;
    icon: LucideIcon;
    hint?: string;
    halfWidth?: boolean;
}

const editableFields: EditableFieldConfig[] = [
    { key: 'name', label: 'Name', icon: User, halfWidth: true },
    { key: 'title', label: 'Title', icon: User, halfWidth: true },
    { key: 'location', label: 'Location', icon: MapPin },
    { key: 'avatar_url', label: 'Avatar URL', icon: Link2, hint: 'Paste a URL to an image hosted elsewhere.' },
];

export default function Profile() {
    const { member, flash, featureFlags } = usePage<SharedData>().props;

    const { data, setData, patch, processing, errors } = useForm<ProfileFormData>({
        name: member?.name ?? '',
        title: member?.title ?? '',
        location: member?.location ?? '',
        avatar_url: member?.avatar_url ?? '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        patch('/profile');
    };

    return (
        <PortalLayout breadcrumbs={breadcrumbs} title="Profile" description="Manage your portal profile" maxWidth="4xl">
            <Head title="Profile" />

            {flash.success && (
                <Alert>
                    <AlertDescription>{flash.success}</AlertDescription>
                </Alert>
            )}

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div className="lg:col-span-4">
                    {member ? <MemberSummaryCard member={member} /> : <MemberSummarySkeleton />}
                </div>

                <Card className="overflow-hidden border shadow-md lg:col-span-8">
                    <PageHero icon={User} title="Profile information" description="Update your portal profile details" />
                    <div className="border-b px-6 py-4">
                        <CardTitle className="text-base">Editable fields</CardTitle>
                        <CardDescription>Changes apply to your member profile in the portal.</CardDescription>
                    </div>
                    <CardContent className="p-6">
                        {member ? (
                            <form onSubmit={submit} className="space-y-6">
                                <FormField label="Email" htmlFor="email" hint="Contact support to change your email address.">
                                    <Input id="email" value={member.email} disabled className="bg-muted" />
                                </FormField>

                                <div className="grid gap-5 md:grid-cols-2">
                                    {editableFields.map((field) => (
                                        <FormField
                                            key={field.key}
                                            label={field.label}
                                            htmlFor={field.key}
                                            icon={field.icon}
                                            error={errors[field.key]}
                                            hint={field.hint}
                                            className={field.halfWidth ? undefined : 'md:col-span-2'}
                                        >
                                            <Input
                                                id={field.key}
                                                value={data[field.key]}
                                                onChange={(e) => setData(field.key, e.target.value)}
                                            />
                                        </FormField>
                                    ))}
                                </div>

                                <InputError message={errors.portal} />
                                <Button type="submit" disabled={processing} className="w-full sm:w-auto">
                                    Save changes
                                </Button>
                            </form>
                        ) : (
                            <div className="space-y-2">
                                <Skeleton className="h-10 w-full" />
                                <Skeleton className="h-10 w-full" />
                                <Skeleton className="h-10 w-full" />
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            {featureFlags.achievements_tab && member && (
                <Card className="border shadow-sm">
                    <CardHeader>
                        <CardTitle>Achievements</CardTitle>
                        <CardDescription>Badges and milestones earned on your membership journey.</CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-wrap gap-2">
                        {member.badge ? (
                            <Badge variant="secondary">{String((member.badge as { name?: string }).name ?? member.display_level)}</Badge>
                        ) : (
                            <p className="text-sm text-muted-foreground">No achievements unlocked yet. Upgrade your tier to earn badges.</p>
                        )}
                    </CardContent>
                </Card>
            )}

            <CalloutCard icon={Info} title="Account information">
                Some fields are managed by administrators. Contact support if you need changes to your tier or email.
            </CalloutCard>
        </PortalLayout>
    );
}

function MemberSummaryCard({ member }: { member: MemberProfile }) {
    const initials = member.name
        .split(' ')
        .map((part) => part.charAt(0))
        .join('')
        .slice(0, 2)
        .toUpperCase();

    return (
        <Card className="overflow-hidden border shadow-md">
            <PageHero icon={User} title={member.name} description={member.email} className="pb-10" />
            <CardContent className="-mt-6 space-y-4 p-6 pt-0">
                <div className="flex justify-center">
                    <Avatar className="size-20 border-4 border-background shadow-md">
                        <AvatarImage src={member.avatar_url ?? undefined} alt={member.name} />
                        <AvatarFallback>{initials}</AvatarFallback>
                    </Avatar>
                </div>
                <div className="flex flex-wrap justify-center gap-2">
                    <Badge variant="secondary">{member.tier}</Badge>
                    <Badge variant="outline">{member.display_level}</Badge>
                </div>
                {member.member_since && (
                    <p className="text-center text-xs text-muted-foreground">Member since {member.member_since}</p>
                )}
            </CardContent>
        </Card>
    );
}

function MemberSummarySkeleton() {
    return (
        <Card className="overflow-hidden border shadow-md">
            <Skeleton className="h-36 w-full rounded-none" />
            <CardContent className="space-y-4 p-6">
                <Skeleton className="mx-auto size-20 rounded-full" />
                <Skeleton className="mx-auto h-6 w-32" />
            </CardContent>
        </Card>
    );
}
