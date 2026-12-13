import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { offerIcon } from '@/lib/offer-icons';
import {
    create as offerCreate,
    edit as offerEdit,
    index as offerIndex,
} from '@/routes/company/resource-types';
import type { BookingMode } from '@/types/offer';
import { t, lt } from '@/lib/i18n';

type TypeRow = {
    id: number;
    name: string;
    slug: string;
    icon: string;
    color: string | null;
    booking_mode: BookingMode;
    mode_label: string;
    is_active: boolean;
    allow_guests: boolean;
    requires_approval: boolean;
    resources_count: number;
    upcoming_count: number;
};

export default function OfferIndex({
    types,
    can_create,
}: {
    types: TypeRow[];
    can_create: boolean;
}) {
    return (
        <>
            <Head title={t('Ponudba')} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title={t('Ponudba')}
                        description={t(
                            'Kaj lahko stranke rezervirajo. Vsak tip ima svoj način rezervacije in pravila.',
                        )}
                    />
                    {can_create && (
                        <Button asChild>
                            <Link href={offerCreate()}>
                                <Plus />
                                {t('Dodaj')}
                            </Link>
                        </Button>
                    )}
                </div>

                {types.length === 0 ? (
                    <div className="rounded-xl border border-dashed p-10 text-center">
                        <p className="font-medium">{t('Ponudbe še ni.')}</p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {t(
                                'Začnite s predlogo: jahanje, frizerski salon, najem avtomobilov, glamping, sobe, igrišča …',
                            )}
                        </p>
                        {can_create && (
                            <Button asChild className="mt-4">
                                <Link href={offerCreate()}>
                                    {t('Dodaj ponudbo')}
                                </Link>
                            </Button>
                        )}
                    </div>
                ) : (
                    <div className="grid gap-3 md:grid-cols-2">
                        {types.map((type) => {
                            const Icon = offerIcon(type.icon);

                            return (
                                <Link
                                    key={type.id}
                                    href={offerEdit(type.slug)}
                                    className="flex items-start gap-4 rounded-xl border bg-card p-4 transition hover:border-primary/50"
                                >
                                    <span
                                        className="flex size-11 shrink-0 items-center justify-center rounded-lg"
                                        style={{
                                            background: `${type.color ?? '#3b5bdb'}1a`,
                                            color: type.color ?? undefined,
                                        }}
                                    >
                                        <Icon className="size-5" />
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="font-semibold">
                                                {type.name}
                                            </span>
                                            {!type.is_active && (
                                                <Badge variant="secondary">
                                                    {t('Izklopljeno')}
                                                </Badge>
                                            )}
                                        </div>
                                        <p className="text-sm text-muted-foreground">
                                            {type.mode_label}
                                        </p>
                                        <p className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                                            <span>
                                                {t('Viri:')}{' '}
                                                {type.resources_count}
                                            </span>
                                            <span>
                                                {t('Prihodnje rezervacije:')}{' '}
                                                {type.upcoming_count}
                                            </span>
                                            {type.allow_guests && (
                                                <span>{t('Tudi gostje')}</span>
                                            )}
                                            {type.requires_approval && (
                                                <span>
                                                    {t('Zahteva potrditev')}
                                                </span>
                                            )}
                                        </p>
                                    </div>
                                </Link>
                            );
                        })}
                    </div>
                )}
            </div>
        </>
    );
}

OfferIndex.layout = {
    breadcrumbs: [{ title: lt('Ponudba'), href: offerIndex() }],
};
