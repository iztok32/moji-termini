import { Form, Head } from '@inertiajs/react';
import { MailCheck } from 'lucide-react';
import { StatusMessage, SubmitButton } from '@/components/public/auth-inputs';
import TextLink from '@/components/text-link';
import { logout } from '@/routes';
import { send } from '@/routes/verification';
import { t, lt } from '@/lib/i18n';

export default function VerifyEmail({ status }: { status?: string }) {
    return (
        <>
            <Head title={t('Potrditev e-pošte')} />

            {status === 'verification-link-sent' && (
                <StatusMessage>
                    {t(
                        'Novo povezavo za potrditev smo poslali na e-poštni naslov, ki ste ga vpisali ob registraciji.',
                    )}
                </StatusMessage>
            )}

            <Form {...send.form()} className="space-y-6 text-center">
                {({ processing }) => (
                    <>
                        <SubmitButton processing={processing}>
                            {t('Pošlji povezavo znova')}
                        </SubmitButton>

                        <TextLink
                            href={logout()}
                            className="mx-auto block text-sm"
                        >
                            {t('Odjava')}
                        </TextLink>
                    </>
                )}
            </Form>
        </>
    );
}

VerifyEmail.layout = {
    icon: MailCheck,
    visual: 'email',
    badge: lt('Samo še potrditev'),
    headline: lt('Še en korak.'),
    subline: lt('Potrdite e-poštni naslov in začnite rezervirati.'),
    title: lt('Potrdite e-pošto'),
    description: lt(
        'Kliknite povezavo v sporočilu, ki smo ga pravkar poslali na vaš e-poštni naslov.',
    ),
};
