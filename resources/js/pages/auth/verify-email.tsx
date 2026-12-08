import { Form, Head } from '@inertiajs/react';
import { MailCheck } from 'lucide-react';
import { StatusMessage, SubmitButton } from '@/components/public/auth-inputs';
import TextLink from '@/components/text-link';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

export default function VerifyEmail({ status }: { status?: string }) {
    return (
        <>
            <Head title="Potrditev e-pošte" />

            {status === 'verification-link-sent' && (
                <StatusMessage>
                    Novo povezavo za potrditev smo poslali na e-poštni naslov,
                    ki ste ga vpisali ob registraciji.
                </StatusMessage>
            )}

            <Form {...send.form()} className="space-y-6 text-center">
                {({ processing }) => (
                    <>
                        <SubmitButton processing={processing}>
                            Pošlji povezavo znova
                        </SubmitButton>

                        <TextLink
                            href={logout()}
                            className="mx-auto block text-sm"
                        >
                            Odjava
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
    badge: 'Samo še potrditev',
    headline: 'Še en korak.',
    subline: 'Potrdite e-poštni naslov in začnite rezervirati.',
    title: 'Potrdite e-pošto',
    description:
        'Kliknite povezavo v sporočilu, ki smo ga pravkar poslali na vaš e-poštni naslov.',
};
