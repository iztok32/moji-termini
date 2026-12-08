import { Form, Head } from '@inertiajs/react';
import { KeyRound, Mail } from 'lucide-react';
import InputError from '@/components/input-error';
import {
    IconInput,
    PasswordInput,
    SubmitButton,
} from '@/components/public/auth-inputs';
import { Label } from '@/components/ui/label';
import { update } from '@/routes/password';

type Props = {
    token: string;
    email: string;
    passwordRules: string;
};

export default function ResetPassword({ token, email, passwordRules }: Props) {
    return (
        <>
            <Head title="Novo geslo" />

            <Form
                {...update.form()}
                transform={(data) => ({ ...data, token, email })}
                resetOnSuccess={['password', 'password_confirmation']}
            >
                {({ processing, errors }) => (
                    <div className="grid gap-5">
                        <div className="grid gap-2">
                            <Label htmlFor="email">E-pošta</Label>
                            <IconInput
                                icon={Mail}
                                id="email"
                                type="email"
                                name="email"
                                autoComplete="email"
                                value={email}
                                readOnly
                            />
                            <InputError message={errors.email} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password">Novo geslo</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                autoComplete="new-password"
                                autoFocus
                                placeholder="Izberite geslo"
                                passwordrules={passwordRules}
                            />
                            <InputError message={errors.password} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Ponovite geslo
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                autoComplete="new-password"
                                placeholder="Še enkrat vnesite geslo"
                                passwordrules={passwordRules}
                            />
                            <InputError
                                message={errors.password_confirmation}
                            />
                        </div>

                        <SubmitButton
                            className="mt-2"
                            processing={processing}
                            data-test="reset-password-button"
                        >
                            Shrani novo geslo
                        </SubmitButton>
                    </div>
                )}
            </Form>
        </>
    );
}

ResetPassword.layout = {
    icon: KeyRound,
    visual: 'password',
    badge: 'Varna ponastavitev gesla',
    headline: 'Nastavite novo geslo.',
    subline: 'Izberite močno geslo, ki ga ne uporabljate drugje.',
    title: 'Novo geslo',
    description: 'Vpišite novo geslo za svoj račun.',
};
