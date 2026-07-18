import { Alert, AlertDescription } from '@/components/ui/alert';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Skeleton } from '@/components/ui/skeleton';
import { AddressAutocomplete } from '@/components/portal/address-autocomplete';
import { CalloutCard } from '@/components/portal/callout-card';
import { FormField } from '@/components/portal/form-field';
import { PageHero } from '@/components/portal/page-hero';
import InputError from '@/components/input-error';
import PortalLayout from '@/layouts/portal/portal-layout';
import { type BreadcrumbItem, type MemberProfile, type SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { Info, MapPin, User } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Profile', href: '/profile' }];

type ProfileFormData = {
    first_name: string;
    last_name: string;
    title: string;
    location: string;
    avatar: File | null;
    _method: 'patch';
};

function displayName(member: MemberProfile): string {
    if (member.name?.trim()) {
        return member.name.trim();
    }

    return `${member.first_name ?? ''} ${member.last_name ?? ''}`.trim() || member.email;
}

function initialsFromName(name: string): string {
    return name
        .split(' ')
        .map((part) => part.charAt(0))
        .join('')
        .slice(0, 2)
        .toUpperCase();
}

export default function Profile() {
    const { member, flash, featureFlags } = usePage<SharedData>().props;
    const fileRef = useRef<HTMLInputElement>(null);
    const [avatarPreview, setAvatarPreview] = useState<string | null>(null);

    const { data, setData, post, processing, errors, progress } = useForm<ProfileFormData>({
        first_name: member?.first_name ?? '',
        last_name: member?.last_name ?? '',
        title: member?.title ?? '',
        location: member?.location ?? '',
        avatar: null,
        _method: 'patch',
    });

    useEffect(() => {
        return () => {
            if (avatarPreview) {
                URL.revokeObjectURL(avatarPreview);
            }
        };
    }, [avatarPreview]);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        post('/profile', {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    const openFilePicker = () => {
        fileRef.current?.click();
    };

    const onAvatarChange = (event: React.ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0] ?? null;
        if (avatarPreview) {
            URL.revokeObjectURL(avatarPreview);
        }
        setData('avatar', file);
        setAvatarPreview(file ? URL.createObjectURL(file) : null);
    };

    const summaryName = member ? displayName(member) : '';
    const avatarSrc = avatarPreview ?? member?.avatar_url ?? undefined;

    return (
        <PortalLayout breadcrumbs={breadcrumbs} title="Profile" description="Manage your portal profile" page="profile">
            <Head title="Profile" />

            {flash.success && (
                <Alert>
                    <AlertDescription>{flash.success}</AlertDescription>
                </Alert>
            )}

            <div className="grid min-w-0 grid-cols-1 gap-6 lg:grid-cols-12">
                <div className="min-w-0 lg:col-span-4">
                    {member ? (
                        <MemberSummaryCard
                            member={member}
                            displayName={summaryName}
                            avatarSrc={avatarSrc}
                            onAvatarClick={openFilePicker}
                        />
                    ) : (
                        <MemberSummarySkeleton />
                    )}
                </div>

                <Card className="min-w-0 overflow-hidden border shadow-md lg:col-span-8">
                    <PageHero icon={User} title="Profile information" description="Update your portal profile details" />
                    <div className="border-b px-6 py-4">
                        <CardTitle className="text-base">Editable fields</CardTitle>
                        <CardDescription>Changes apply to your member profile in the portal.</CardDescription>
                    </div>
                    <CardContent className="p-6">
                        {member ? (
                            <form onSubmit={submit} className="space-y-6" encType="multipart/form-data">
                                <FormField label="Email" htmlFor="email" hint="Contact support to change your email address.">
                                    <Input id="email" value={member.email} disabled className="bg-muted" />
                                </FormField>

                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                                    <button
                                        type="button"
                                        onClick={openFilePicker}
                                        className="mx-auto shrink-0 rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring sm:mx-0"
                                        aria-label="Change photo"
                                    >
                                        <Avatar className="size-20 border-4 border-background shadow-md">
                                            <AvatarImage src={avatarSrc} alt={summaryName} />
                                            <AvatarFallback>{initialsFromName(summaryName)}</AvatarFallback>
                                        </Avatar>
                                    </button>
                                    <div className="min-w-0 flex-1 space-y-2 text-center sm:text-left">
                                        <Button type="button" variant="outline" size="sm" onClick={openFilePicker}>
                                            Change photo
                                        </Button>
                                        <p className="text-xs text-muted-foreground">JPEG, PNG, or WebP. Max 5MB.</p>
                                        {progress && (
                                            <p className="text-xs text-muted-foreground">Uploading… {progress.percentage}%</p>
                                        )}
                                        <InputError message={errors.avatar} />
                                    </div>
                                    <input
                                        ref={fileRef}
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        className="hidden"
                                        onChange={onAvatarChange}
                                    />
                                </div>

                                <div className="grid min-w-0 gap-5 md:grid-cols-2">
                                    <FormField label="First name" htmlFor="first_name" icon={User} error={errors.first_name}>
                                        <Input
                                            id="first_name"
                                            value={data.first_name}
                                            onChange={(e) => setData('first_name', e.target.value)}
                                        />
                                    </FormField>

                                    <FormField label="Last name" htmlFor="last_name" icon={User} error={errors.last_name}>
                                        <Input
                                            id="last_name"
                                            value={data.last_name}
                                            onChange={(e) => setData('last_name', e.target.value)}
                                        />
                                    </FormField>

                                    <FormField
                                        label="Title"
                                        htmlFor="title"
                                        icon={User}
                                        error={errors.title}
                                        className="md:col-span-2"
                                    >
                                        <Input
                                            id="title"
                                            value={data.title}
                                            onChange={(e) => setData('title', e.target.value)}
                                        />
                                    </FormField>

                                    <FormField
                                        label="Location"
                                        htmlFor="location"
                                        icon={MapPin}
                                        error={errors.location}
                                        className="min-w-0 md:col-span-2"
                                    >
                                        <AddressAutocomplete
                                            id="location"
                                            value={data.location}
                                            onChange={(value) => setData('location', value)}
                                        />
                                    </FormField>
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

function MemberSummaryCard({
    member,
    displayName: name,
    avatarSrc,
    onAvatarClick,
}: {
    member: MemberProfile;
    displayName: string;
    avatarSrc?: string;
    onAvatarClick: () => void;
}) {
    const initials = initialsFromName(name);

    return (
        <Card className="overflow-hidden border shadow-md">
            <PageHero icon={User} title={name} description={member.email} className="pb-10" />
            <CardContent className="-mt-6 space-y-4 p-6 pt-0">
                <div className="flex justify-center">
                    <button
                        type="button"
                        onClick={onAvatarClick}
                        className="rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        aria-label="Change photo"
                    >
                        <Avatar className="size-20 border-4 border-background shadow-md">
                            <AvatarImage src={avatarSrc} alt={name} />
                            <AvatarFallback>{initials}</AvatarFallback>
                        </Avatar>
                    </button>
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
