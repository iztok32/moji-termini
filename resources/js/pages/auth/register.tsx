import { Form, Head } from '@inertiajs/react';
import { Mail, User, UserPlus } from 'lucide-react';
import InputError from '@/components/input-error';
import SocialLogin from '@/components/public/social-login';
import {
    IconInput,
    PasswordInput,
    SubmitButton,
} from '@/components/public/auth-inputs';
import TextLink from '@/components/text-link';
import { Label } from '@/components/ui/label';
import { login } from '@/routes';
import { store } from '@/routes/register';
import { t, lt } from '@/lib/i18n';

type Props = {
    passwordRules: string;
};

export default function Register({ passwordRules }: Props) {
    return (
        <>
            <Head title={t('Registracija')} />
            <SocialLogin separator={t('ali z e-pošto')} />
            <Form
                {...store.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                disableWhileProcessing
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-5">
                            <div className="grid gap-2">
                                <Label htmlFor="name">
                                    {t('Ime in priimek')}
                                </Label>
                                <IconInput
                                    icon={User}
                                    id="name"
                                    type="text"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="name"
                                    name="name"
                                    placeholder="Ana Novak"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">{t('E-pošta')}</Label>
                                <IconInput
                                    icon={Mail}
                                    id="email"
                                    type="email"
                                    required
                                    tabIndex={2}
                                    autoComplete="email"
                                    name="email"
                                    placeholder="ime@primer.si"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">{t('Geslo')}</Label>
                                <PasswordInput
                                    id="password"
                                    required
                                    tabIndex={3}
                                    autoComplete="new-password"
                                    name="password"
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
                                    required
                                    tabIndex={4}
                                    autoComplete="new-password"
                                    name="password_confirmation"
                                    placeholder={t('Še enkrat vnesite geslo')}
                                    passwordrules={passwordRules}
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <SubmitButton
                                className="mt-2"
                                tabIndex={5}
                                processing={processing}
                                data-test="register-user-button"
                            >
                                {t('Ustvari račun')}
                            </SubmitButton>
                        </div>

                        <div className="text-center text-sm text-muted-foreground">
                            {t('Že imate račun?')}{' '}
                            <TextLink href={login()} tabIndex={6}>
                                {t('Prijava')}
                            </TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Register.layout = {
    icon: UserPlus,
    visual: 'offer',
    badge: lt('Brezplačno za stranke'),
    headline: lt('En račun za vse vaše rezervacije.'),
    subline: lt(
        'Z enim računom rezervirate pri vseh podjetjih na platformi Moji termini.',
    ),
    title: lt('Ustvarite račun'),
    description: lt('Vpišite svoje podatke in začnite rezervirati.'),
};
