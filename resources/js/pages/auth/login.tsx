import { Form, Head, usePage } from '@inertiajs/react';
import { Mail } from 'lucide-react';
import InputError from '@/components/input-error';
import PasskeyVerify from '@/components/passkey-verify';
import SocialLogin from '@/components/public/social-login';
import {
    IconInput,
    PasswordInput,
    StatusMessage,
    SubmitButton,
} from '@/components/public/auth-inputs';
import TextLink from '@/components/text-link';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import { t, lt } from '@/lib/i18n';

type Props = {
    status?: string;
    canResetPassword: boolean;
};

export default function Login({ status, canResetPassword }: Props) {
    const { socialProviders } = usePage<{ socialProviders: unknown[] }>().props;

    return (
        <>
            <Head title={t('Prijava')} />

            {status && <StatusMessage>{status}</StatusMessage>}

            <PasskeyVerify
                before={
                    socialProviders.length > 0 ? <SocialLogin /> : undefined
                }
                label={t('Prijava s ključem za dostop')}
                loadingLabel={t('Preverjanje …')}
                separator={t('ali z e-pošto')}
            />

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-5">
                            <div className="grid gap-2">
                                <Label htmlFor="email">{t('E-pošta')}</Label>
                                <IconInput
                                    icon={Mail}
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="email"
                                    placeholder="ime@primer.si"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <div className="flex items-center">
                                    <Label htmlFor="password">
                                        {t('Geslo')}
                                    </Label>
                                    {canResetPassword && (
                                        <TextLink
                                            href={request()}
                                            className="ml-auto text-sm"
                                            tabIndex={5}
                                        >
                                            {t('Pozabljeno geslo?')}
                                        </TextLink>
                                    )}
                                </div>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    tabIndex={2}
                                    autoComplete="current-password"
                                    placeholder={t('Vaše geslo')}
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="flex items-center space-x-3">
                                <Checkbox
                                    id="remember"
                                    name="remember"
                                    tabIndex={3}
                                />
                                <Label htmlFor="remember">
                                    {t('Ostani prijavljen')}
                                </Label>
                            </div>

                            <SubmitButton
                                className="mt-2"
                                tabIndex={4}
                                processing={processing}
                                data-test="login-button"
                            >
                                {t('Prijava')}
                            </SubmitButton>
                        </div>

                        <div className="text-center text-sm text-muted-foreground">
                            {t('Še nimate računa?')}{' '}
                            <TextLink href={register()} tabIndex={5}>
                                {t('Registracija')}
                            </TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Login.layout = {
    title: lt('Dobrodošli nazaj'),
    description: lt('Prijavite se in upravljajte svoje rezervacije.'),
};
