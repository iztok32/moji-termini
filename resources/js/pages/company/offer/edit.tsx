import { Head } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import HoursTab from '@/components/offer/hours-tab';
import ResourcesTab from '@/components/offer/resources-tab';
import ServicesTab from '@/components/offer/services-tab';
import SettingsTab from '@/components/offer/settings-tab';
import TimeslotsTab from '@/components/offer/timeslots-tab';
import { offerIcon } from '@/lib/offer-icons';
import { cn } from '@/lib/utils';
import { index as offerIndex } from '@/routes/company/resource-types';
import type { OfferEditProps } from '@/types/offer';
import { t, lt } from '@/lib/i18n';

// Zadnji odprti zavihek po tipu – stran se po shranjevanju ponovno izriše, zavihek pa ostane
const lastTab: Record<string, string> = {};

/** Urejanje ponudbe: nastavitve in vsebina (zavihki glede na način rezervacije). */
export default function OfferEdit(props: OfferEditProps) {
    const { type, resources } = props;
    const mode = type.booking_mode;
    const Icon = offerIcon(type.icon);

    const tabs = [
        { key: 'settings', label: t('Nastavitve') },
        {
            key: 'resources',
            label: t('Viri (:length)', { length: resources.length }),
        },
        ...(mode === 'service'
            ? [
                  {
                      key: 'services',
                      label: t('Storitve (:length)', {
                          length: props.services.length,
                      }),
                  },
              ]
            : []),
        ...(mode === 'timeslot'
            ? [
                  {
                      key: 'timeslots',
                      label: t('Termini (:length)', {
                          length: props.timeslots.length,
                      }),
                  },
              ]
            : []),
        ...(mode === 'service' || mode === 'hourly'
            ? [{ key: 'hours', label: t('Delovni čas') }]
            : []),
    ];

    const [tab, setTab] = useState(
        () =>
            lastTab[type.slug] ??
            (resources.length === 0 ? 'resources' : 'settings'),
    );
    const current = tabs.some((item) => item.key === tab) ? tab : 'settings';
    const changeTab = (key: string) => {
        lastTab[type.slug] = key;
        setTab(key);
    };

    return (
        <>
            <Head title={type.name} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex items-center gap-3">
                    <span
                        className="flex size-11 shrink-0 items-center justify-center rounded-lg"
                        style={{
                            background: `${type.color ?? '#3b5bdb'}1a`,
                            color: type.color ?? undefined,
                        }}
                    >
                        <Icon className="size-5" />
                    </span>
                    <div className="min-w-0 flex-1 [&_header]:mb-0">
                        <Heading
                            title={type.name}
                            description={
                                props.modes.find((m) => m.value === mode)?.label
                            }
                        />
                        {!type.is_active && (
                            <p className="text-xs font-medium text-amber-600">
                                {t('Izklopljeno – strankam ni vidno.')}
                            </p>
                        )}
                    </div>
                </div>

                <div className="flex flex-wrap gap-1 border-b">
                    {tabs.map((item) => (
                        <button
                            key={item.key}
                            type="button"
                            onClick={() => changeTab(item.key)}
                            className={cn(
                                '-mb-px border-b-2 px-3 py-2 text-sm font-medium transition',
                                current === item.key
                                    ? 'border-primary text-foreground'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {item.label}
                        </button>
                    ))}
                </div>

                {current === 'settings' && <SettingsTab {...props} />}
                {current === 'resources' && <ResourcesTab {...props} />}
                {current === 'services' && <ServicesTab {...props} />}
                {current === 'timeslots' && <TimeslotsTab {...props} />}
                {current === 'hours' && <HoursTab {...props} />}
            </div>
        </>
    );
}

OfferEdit.layout = {
    breadcrumbs: [{ title: lt('Ponudba'), href: offerIndex() }],
};
