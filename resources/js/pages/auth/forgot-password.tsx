import { Form, Head } from '@inertiajs/react';
import { KeyRound, Mail } from 'lucide-react';
import InputError from '@/components/input-error';
import {
    IconInput,
    StatusMessage,
    SubmitButton,
} from '@/components/public/auth-inputs';
import TextLink from '@/components/text-link';
import { Label } from '@/components/ui/label';
import { login } from '@/routes';
import { email } from '@/routes/password';
import { t, lt } from '@/lib/i18n';

export default function ForgotPassword({ status }: { status?: string }) {
    return (
        <>
            <Head title={t('Pozabljeno geslo')} />

            {status && <StatusMessage>{status}</StatusMessage>}

            <div className="space-y-6">
                <Form {...email.form()} className="grid gap-5">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="email">{t('E-pošta')}</Label>
                                <IconInput
                                    icon={Mail}
                                    id="email"
                                    type="email"
                                    name="email"
                                    autoComplete="off"
                                    autoFocus
                                    placeholder="ime@primer.si"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <SubmitButton
                                processing={processing}
                                data-test="email-password-reset-link-button"
                            >
                                {t('Pošlji povezavo')}
                            </SubmitButton>
                        </>
                    )}
                </Form>

                <div className="text-center text-sm text-muted-foreground">
                    {t('Ste se spomnili gesla?')}{' '}
                    <TextLink href={login()}>{t('Prijava')}</TextLink>
                </div>
            </div>
        </>
    );
}

ForgotPassword.layout = {
    icon: KeyRound,
    visual: 'email',
    badge: lt('Povezava velja 60 minut'),
    headline: lt('Pozabljeno geslo? Ni težav.'),
    subline: lt('Pošljemo vam povezavo, s katero nastavite novo geslo.'),
    title: lt('Pozabljeno geslo'),
    description: lt(
        'Vpišite e-pošto in poslali vam bomo povezavo za novo geslo.',
    ),
};
