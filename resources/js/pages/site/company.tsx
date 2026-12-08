import { Head, Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { offerIcon } from '@/lib/offer-icons';
import { book } from '@/routes/site';

type PublicType = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    icon: string;
    color: string | null;
    mode_label: string;
    allow_guests: boolean;
    requires_approval: boolean;
};

/** Javna stran podjetja: ponudba, ki jo je mogoče rezervirati. */
export default function CompanyPage({
    company,
    types,
}: {
    company: { name: string; slug: string };
    types: PublicType[];
}) {
    return (
        <>
            <Head title={company.name} />

            <div className="space-y-8">
                <div>
                    <h1 className="text-3xl font-semibold tracking-tight">
                        {company.name}
                    </h1>
                    <p className="mt-2 text-muted-foreground">
                        Izberite, kaj želite rezervirati.
                    </p>
                </div>

                {types.length === 0 ? (
                    <div className="rounded-xl border border-dashed bg-background p-10 text-center text-sm text-muted-foreground">
                        Trenutno ni ponudbe za rezervacijo.
                    </div>
                ) : (
                    <div className="grid gap-4 md:grid-cols-2">
                        {types.map((t) => {
                            const Icon = offerIcon(t.icon);

                            return (
                                <Link
                                    key={t.id}
                                    href={book([company.slug, t.slug])}
                                    className="group flex items-start gap-4 rounded-xl border bg-card p-5 transition hover:border-primary/50 hover:shadow-sm"
                                >
                                    <span
                                        className="flex size-12 shrink-0 items-center justify-center rounded-xl"
                                        style={{
                                            background: `${t.color ?? '#3b5bdb'}1a`,
                                            color: t.color ?? undefined,
                                        }}
                                    >
                                        <Icon className="size-6" />
                                    </span>
                                    <span className="min-w-0 flex-1">
                                        <span className="block text-lg font-semibold">
                                            {t.name}
                                        </span>
                                        {t.description && (
                                            <span className="mt-1 block text-sm text-muted-foreground">
                                                {t.description}
                                            </span>
                                        )}
                                        <span className="mt-2 block text-xs text-muted-foreground">
                                            {t.mode_label}
                                            {t.requires_approval &&
                                                ' · potrditev ponudnika'}
                                            {!t.allow_guests &&
                                                ' · potrebna prijava'}
                                        </span>
                                    </span>
                                    <ChevronRight className="mt-1 size-5 shrink-0 text-muted-foreground transition group-hover:translate-x-0.5" />
                                </Link>
                            );
                        })}
                    </div>
                )}
            </div>
        </>
    );
}
