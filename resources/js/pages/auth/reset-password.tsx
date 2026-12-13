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
import { t, lt } from '@/lib/i18n';

type Props = {
    token: string;
    email: string;
    passwordRules: string;
};

export default function ResetPassword({ token, email, passwordRules }: Props) {
    return (
        <>
            <Head title={t('Novo geslo')} />

            <Form
                {...update.form()}
                transform={(data) => ({ ...data, token, email })}
                resetOnSuccess={['password', 'password_confirmation']}
            >
                {({ processing, errors }) => (
                    <div className="grid gap-5">
                        <div className="grid gap-2">
                            <Label htmlFor="email">{t('E-pošta')}</Label>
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
                            <Label htmlFor="password">{t('Novo geslo')}</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                autoComplete="new-password"
                                autoFocus
                                placeholder={t('Izberite geslo')}
                                passwordrules={passwordRules}
                            />
                            <InputError message={errors.password} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                {t('Ponovite geslo')}
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                autoComplete="new-password"
                                placeholder={t('Še enkrat vnesite geslo')}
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
                            {t('Shrani novo geslo')}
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
    badge: lt('Varna ponastavitev gesla'),
    headline: lt('Nastavite novo geslo.'),
    subline: lt('Izberite močno geslo, ki ga ne uporabljate drugje.'),
    title: lt('Novo geslo'),
    description: lt('Vpišite novo geslo za svoj račun.'),
};
