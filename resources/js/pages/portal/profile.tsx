import { AddressAutocomplete } from '@/components/portal/address-autocomplete';
import { CalloutCard } from '@/components/portal/callout-card';
import { FormField } from '@/components/portal/form-field';
import { PageHero } from '@/components/portal/page-hero';
import { PortalSubmitButton } from '@/components/portal/portal-submit-button';
import { UploadProgressBar } from '@/components/portal/upload-progress-bar';
import InputError from '@/components/input-error';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Skeleton } from '@/components/ui/skeleton';
import PortalLayout from '@/layouts/portal/portal-layout';
import { type BreadcrumbItem, type MemberProfile, type SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { Camera, Info, User } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useEffect, useRef, useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Account', href: '/account' },
    { title: 'Profile', href: '/profile' },
];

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
    const { t } = useTranslation('portal');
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
        <PortalLayout
            breadcrumbs={breadcrumbs}
            title="Profile"
            description="Manage your portal profile"
            page="profile"
            back={{ href: '/account', label: t('nav.backToAccount') }}
        >
            <Head title="Profile" />

            {flash.error && (
                <Alert variant="destructive">
                    <AlertDescription>{flash.error}</AlertDescription>
                </Alert>
            )}

            <input
                ref={fileRef}
                type="file"
                accept="image/jpeg,image/png,image/webp"
                className="hidden"
                onChange={onAvatarChange}
            />

            <div className="grid min-w-0 grid-cols-1 gap-6 lg:grid-cols-12">
                <div className="min-w-0 lg:col-span-4">
                    {member ? (
                        <MemberSummaryCard
                            member={member}
                            displayName={summaryName}
                            avatarSrc={avatarSrc}
                            onAvatarClick={openFilePicker}
                            uploadProgress={progress?.percentage}
                            avatarError={errors.avatar}
                        />
                    ) : (
                        <MemberSummarySkeleton />
                    )}
                </div>

                <Card className="min-w-0 border shadow-md lg:col-span-8">
                    <CardHeader className="border-b">
                        <CardTitle>Profile information</CardTitle>
                        <CardDescription>Update your portal profile details.</CardDescription>
                    </CardHeader>
                    <CardContent className="p-6">
                        {member ? (
                            <form onSubmit={submit} className="space-y-5" encType="multipart/form-data">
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

                                    <FormField label="Title" htmlFor="title" error={errors.title} className="md:col-span-2">
                                        <Input
                                            id="title"
                                            value={data.title}
                                            onChange={(e) => setData('title', e.target.value)}
                                        />
                                    </FormField>

                                    <FormField
                                        label="Location"
                                        htmlFor="location"
                                        error={errors.location}
                                        className="min-w-0 md:col-span-2"
                                    >
                                        <AddressAutocomplete
                                            id="location"
                                            value={data.location}
                                            onChange={(value) => setData('location', value)}
                                        />
                                    </FormField>

                                    <FormField
                                        label="Email"
                                        htmlFor="email"
                                        hint="Contact support to change your email address."
                                        className="md:col-span-2"
                                    >
                                        <Input id="email" value={member.email} disabled className="bg-muted" />
                                    </FormField>
                                </div>

                                <InputError message={errors.portal} />
                                <PortalSubmitButton
                                    processing={processing}
                                    idleLabel="Save changes"
                                    processingLabel="Saving…"
                                    className="w-full sm:w-auto"
                                />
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
    uploadProgress,
    avatarError,
}: {
    member: MemberProfile;
    displayName: string;
    avatarSrc?: string;
    onAvatarClick: () => void;
    uploadProgress?: number;
    avatarError?: string;
}) {
    const initials = initialsFromName(name);

    return (
        <Card className="overflow-hidden border shadow-md">
            <PageHero
                title={name}
                description={member.email}
                visual={
                    <button
                        type="button"
                        onClick={onAvatarClick}
                        className="group relative rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-foreground"
                        aria-label="Change photo"
                    >
                        <Avatar className="size-24 border-4 border-primary-foreground/30 shadow-md">
                            <AvatarImage src={avatarSrc} alt={name} />
                            <AvatarFallback className="text-lg">{initials}</AvatarFallback>
                        </Avatar>
                        <span className="absolute bottom-0 right-0 flex size-8 items-center justify-center rounded-full bg-primary-foreground text-primary shadow-md transition-transform group-hover:scale-110">
                            <Camera className="size-4" />
                        </span>
                    </button>
                }
            />
            <CardContent className="space-y-4 p-6">
                <div className="space-y-1 text-center">
                    <p className="text-xs text-muted-foreground">Tap the photo to change it. JPEG, PNG, or WebP, max 5MB.</p>
                    <UploadProgressBar percentage={uploadProgress} label="Uploading photo…" className="mx-auto max-w-xs text-left" />
                    <InputError message={avatarError} className="text-center" />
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
