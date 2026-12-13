import { Head, router, useForm } from '@inertiajs/react';
import { Plus, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import PlanController from '@/actions/App/Http/Controllers/Platform/PlanController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PlanCard from '@/components/plan-card';
import type { Billing } from '@/components/plan-card';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { index as plansIndex } from '@/routes/platform/plans';
import type { Plan } from '@/types';
import { t, lt } from '@/lib/i18n';

type Props = {
    plan: Plan | null;
    modules: { key: string; label: string }[];
};

// Cene in omejitve so v obrazcu besedilo (prazno = ni letne cene / neomejeno)
const euros = (cents: number | null) =>
    cents === null ? '' : String(cents / 100);
const cents = (value: string) =>
    Math.round(Number(value.replace(',', '.')) * 100) || 0;
const limit = (value: string) => (value.trim() === '' ? null : Number(value));

export default function EditPlan({ plan, modules }: Props) {
    const form = useForm({
        key: plan?.key ?? '',
        name: plan?.name ?? '',
        description: plan?.description ?? '',
        price_monthly: euros(plan?.price_monthly ?? 0),
        price_yearly: euros(plan?.price_yearly ?? null),
        features: plan?.features ?? [],
        modules: plan?.modules ?? modules.map((m) => m.key),
        max_members: plan?.max_members?.toString() ?? '',
        max_offers: plan?.max_offers?.toString() ?? '',
        is_active: plan?.is_active ?? true,
        is_public: plan?.is_public ?? false,
        is_featured: plan?.is_featured ?? false,
        sort_order: String(plan?.sort_order ?? 100),
    });
    const [billing, setBilling] = useState<Billing>('monthly');
    const title = plan ? plan.name : t('Nov paket');

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            key: plan ? undefined : data.key,
            price_monthly: data.price_monthly.replace(',', '.') || '0',
            price_yearly: data.price_yearly.replace(',', '.') || null,
            features: data.features.map((f) => f.trim()).filter(Boolean),
            max_members: limit(data.max_members),
            max_offers: limit(data.max_offers),
            sort_order: Number(data.sort_order) || 0,
        }));
        form.submit(
            plan ? PlanController.update(plan.id) : PlanController.store(),
            {
                preserveScroll: true,
            },
        );
    };

    const setFeature = (index: number, value: string) =>
        form.setData(
            'features',
            form.data.features.map((f, i) => (i === index ? value : f)),
        );

    const toggleModule = (key: string, checked: boolean) =>
        form.setData(
            'modules',
            checked
                ? [...form.data.modules, key]
                : form.data.modules.filter((m) => m !== key),
        );

    const destroy = () => {
        if (plan && confirm(t('Izbrišem paket :name?', { name: plan.name }))) {
            router.delete(PlanController.destroy(plan.id).url);
        }
    };

    return (
        <>
            <Head title={title} />

            <form
                onSubmit={submit}
                className="grid gap-10 p-4 xl:grid-cols-[minmax(0,1fr)_360px]"
            >
                <div className="flex max-w-3xl flex-col gap-10">
                    <Heading
                        title={title}
                        description={
                            plan
                                ? t(
                                      'Podjetja s tem paketom: :count. Spremembe modulov in omejitev veljajo zanje takoj.',
                                      { count: plan.companies_count ?? 0 },
                                  )
                                : t(
                                      'Ključ paketa po shranjevanju ni več mogoče spremeniti.',
                                  )
                        }
                    />

                    {/* Osnovno */}
                    <section className="grid gap-4 md:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="name">{t('Ime')}</Label>
                            <Input
                                id="name"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                                placeholder={t('npr. Pro')}
                            />
                            <InputError message={form.errors.name} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="key">{t('Ključ')}</Label>
                            <Input
                                id="key"
                                value={form.data.key}
                                disabled={plan !== null}
                                onChange={(e) =>
                                    form.setData('key', e.target.value)
                                }
                                placeholder={t('npr. pro')}
                                className="font-mono"
                            />
                            <InputError message={form.errors.key} />
                        </div>
                        <div className="grid gap-2 md:col-span-2">
                            <Label htmlFor="description">
                                {t('Kratek opis')}
                            </Label>
                            <Textarea
                                id="description"
                                rows={2}
                                value={form.data.description}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
                                }
                                placeholder={t('Za koga je paket namenjen')}
                            />
                            <InputError message={form.errors.description} />
                        </div>
                    </section>

                    {/* Cena */}
                    <section className="space-y-4">
                        <Heading
                            variant="small"
                            title={t('Cena')}
                            description={t(
                                'V evrih. Brez letne cene je na voljo samo mesečno plačilo; mesečna cena 0 pomeni brezplačno.',
                            )}
                        />
                        <div className="grid gap-4 md:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="price_monthly">
                                    {t('Mesečno (€)')}
                                </Label>
                                <Input
                                    id="price_monthly"
                                    inputMode="decimal"
                                    value={form.data.price_monthly}
                                    onChange={(e) =>
                                        form.setData(
                                            'price_monthly',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="24,90"
                                />
                                <InputError
                                    message={form.errors.price_monthly}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="price_yearly">
                                    {t('Letno (€)')}
                                </Label>
                                <Input
                                    id="price_yearly"
                                    inputMode="decimal"
                                    value={form.data.price_yearly}
                                    onChange={(e) =>
                                        form.setData(
                                            'price_yearly',
                                            e.target.value,
                                        )
                                    }
                                    placeholder={t('brez letnega plačila')}
                                />
                                <InputError
                                    message={form.errors.price_yearly}
                                />
                            </div>
                        </div>
                    </section>

                    {/* Ugodnosti */}
                    <section className="space-y-4">
                        <Heading
                            variant="small"
                            title={t('Ugodnosti')}
                            description={t(
                                'Prikazane so v ceniku, vsaka v svoji vrstici. Omejitve zaposlenih in ponudb se dodajo same.',
                            )}
                        />
                        <div className="space-y-2">
                            {form.data.features.map((feature, i) => (
                                <div key={i} className="flex gap-2">
                                    <Input
                                        value={feature}
                                        onChange={(e) =>
                                            setFeature(i, e.target.value)
                                        }
                                        placeholder={t(
                                            'npr. Predstavitvena stran podjetja',
                                        )}
                                        aria-label={t('Ugodnost :number', {
                                            number: i + 1,
                                        })}
                                    />
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t('Odstrani ugodnost')}
                                        onClick={() =>
                                            form.setData(
                                                'features',
                                                form.data.features.filter(
                                                    (_, j) => j !== i,
                                                ),
                                            )
                                        }
                                    >
                                        <X />
                                    </Button>
                                </div>
                            ))}
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    form.setData('features', [
                                        ...form.data.features,
                                        '',
                                    ])
                                }
                            >
                                <Plus />
                                {t('Dodaj ugodnost')}
                            </Button>
                            <InputError message={form.errors.features} />
                        </div>
                    </section>

                    {/* Omejitve */}
                    <section className="space-y-4">
                        <Heading
                            variant="small"
                            title={t('Omejitve')}
                            description={t(
                                'Prazno pomeni neomejeno. Pri zaposlenih se štejejo tudi odprta vabila.',
                            )}
                        />
                        <div className="grid gap-4 md:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="max_members">
                                    {t('Največ zaposlenih')}
                                </Label>
                                <Input
                                    id="max_members"
                                    inputMode="numeric"
                                    value={form.data.max_members}
                                    onChange={(e) =>
                                        form.setData(
                                            'max_members',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="neomejeno"
                                />
                                <InputError message={form.errors.max_members} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="max_offers">
                                    {t('Največ ponudb')}
                                </Label>
                                <Input
                                    id="max_offers"
                                    inputMode="numeric"
                                    value={form.data.max_offers}
                                    onChange={(e) =>
                                        form.setData(
                                            'max_offers',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="neomejeno"
                                />
                                <InputError message={form.errors.max_offers} />
                            </div>
                        </div>
                    </section>

                    {/* Moduli */}
                    <section className="space-y-4">
                        <Heading
                            variant="small"
                            title={t('Moduli')}
                            description={t(
                                'Kateri deli aplikacije so podjetjem s tem paketom na voljo. Posameznemu podjetju jih lahko vklopite ali izklopite pri podjetju.',
                            )}
                        />
                        <div className="grid gap-2 sm:grid-cols-2">
                            {modules.map((module) => (
                                <label
                                    key={module.key}
                                    className="flex items-center gap-2.5 rounded-lg border px-3 py-2.5 text-sm"
                                >
                                    <Checkbox
                                        checked={form.data.modules.includes(
                                            module.key,
                                        )}
                                        onCheckedChange={(checked) =>
                                            toggleModule(
                                                module.key,
                                                checked === true,
                                            )
                                        }
                                    />
                                    {module.label}
                                </label>
                            ))}
                        </div>
                        <InputError message={form.errors.modules} />
                    </section>

                    {/* Prikaz */}
                    <section className="space-y-4">
                        <Heading variant="small" title={t('Prikaz')} />
                        <div className="space-y-3 text-sm">
                            <label className="flex items-start gap-2.5">
                                <Checkbox
                                    checked={form.data.is_active}
                                    onCheckedChange={(c) =>
                                        form.setData('is_active', c === true)
                                    }
                                />
                                <span>
                                    {t('Aktiven')}
                                    <span className="block text-muted-foreground">
                                        {t(
                                            'Neaktivnega paketa ni mogoče dodeliti novim podjetjem; obstoječa ga obdržijo.',
                                        )}
                                    </span>
                                </span>
                            </label>
                            <label className="flex items-start gap-2.5">
                                <Checkbox
                                    checked={form.data.is_public}
                                    onCheckedChange={(c) =>
                                        form.setData('is_public', c === true)
                                    }
                                />
                                <span>
                                    {t('Prikaži v ceniku')}
                                    <span className="block text-muted-foreground">
                                        {t(
                                            'Na domači strani (samo aktivni paketi).',
                                        )}
                                    </span>
                                </span>
                            </label>
                            <label className="flex items-start gap-2.5">
                                <Checkbox
                                    checked={form.data.is_featured}
                                    onCheckedChange={(c) =>
                                        form.setData('is_featured', c === true)
                                    }
                                />
                                <span>{t('Označi kot priporočen')}</span>
                            </label>
                        </div>
                        <div className="grid max-w-40 gap-2">
                            <Label htmlFor="sort_order">
                                {t('Vrstni red')}
                            </Label>
                            <Input
                                id="sort_order"
                                inputMode="numeric"
                                value={form.data.sort_order}
                                onChange={(e) =>
                                    form.setData('sort_order', e.target.value)
                                }
                            />
                            <InputError message={form.errors.sort_order} />
                        </div>
                    </section>

                    <div className="flex flex-wrap items-center gap-3">
                        <Button disabled={form.processing}>
                            {form.processing && <Spinner />}
                            {plan ? t('Shrani') : t('Ustvari paket')}
                        </Button>
                        {plan && (
                            <Button
                                type="button"
                                variant="ghost"
                                className="text-destructive"
                                onClick={destroy}
                            >
                                <Trash2 />
                                {t('Izbriši')}
                            </Button>
                        )}
                    </div>
                </div>

                {/* Predogled v ceniku */}
                <aside className="xl:sticky xl:top-4 xl:self-start">
                    <div className="mb-3 flex items-center justify-between gap-2">
                        <span className="text-sm font-medium">
                            {t('Predogled v ceniku')}
                        </span>
                        <ToggleGroup
                            type="single"
                            size="sm"
                            variant="outline"
                            value={billing}
                            onValueChange={(value) =>
                                value && setBilling(value as Billing)
                            }
                        >
                            <ToggleGroupItem value="monthly">
                                {t('Mesečno')}
                            </ToggleGroupItem>
                            <ToggleGroupItem value="yearly">
                                {t('Letno')}
                            </ToggleGroupItem>
                        </ToggleGroup>
                    </div>
                    <PlanCard
                        billing={billing}
                        className="mt-5"
                        plan={{
                            key: form.data.key,
                            name: form.data.name,
                            description: form.data.description || null,
                            price_monthly: cents(form.data.price_monthly),
                            price_yearly:
                                form.data.price_yearly.trim() === ''
                                    ? null
                                    : cents(form.data.price_yearly),
                            features: form.data.features.filter(
                                (f) => f.trim() !== '',
                            ),
                            max_members: limit(form.data.max_members),
                            max_offers: limit(form.data.max_offers),
                            is_featured: form.data.is_featured,
                        }}
                    />
                </aside>
            </form>
        </>
    );
}

EditPlan.layout = {
    breadcrumbs: [{ title: lt('Paketi'), href: plansIndex() }],
};
