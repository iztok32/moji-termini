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

export default function ForgotPassword({ status }: { status?: string }) {
    return (
        <>
            <Head title="Pozabljeno geslo" />

            {status && <StatusMessage>{status}</StatusMessage>}

            <div className="space-y-6">
                <Form {...email.form()} className="grid gap-5">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="email">E-pošta</Label>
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
                                Pošlji povezavo
                            </SubmitButton>
                        </>
                    )}
                </Form>

                <div className="text-center text-sm text-muted-foreground">
                    Ste se spomnili gesla?{' '}
                    <TextLink href={login()}>Prijava</TextLink>
                </div>
            </div>
        </>
    );
}

ForgotPassword.layout = {
    icon: KeyRound,
    visual: 'email',
    badge: 'Povezava velja 60 minut',
    headline: 'Pozabljeno geslo? Ni težav.',
    subline: 'Pošljemo vam povezavo, s katero nastavite novo geslo.',
    title: 'Pozabljeno geslo',
    description: 'Vpišite e-pošto in poslali vam bomo povezavo za novo geslo.',
};
