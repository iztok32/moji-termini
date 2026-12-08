import { Form, Head } from '@inertiajs/react';
import { Mail } from 'lucide-react';
import InputError from '@/components/input-error';
import PasskeyVerify from '@/components/passkey-verify';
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

type Props = {
    status?: string;
    canResetPassword: boolean;
};

export default function Login({ status, canResetPassword }: Props) {
    return (
        <>
            <Head title="Prijava" />

            {status && <StatusMessage>{status}</StatusMessage>}

            <PasskeyVerify
                label="Prijava s ključem za dostop"
                loadingLabel="Preverjanje …"
                separator="ali z e-pošto"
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
                                <Label htmlFor="email">E-pošta</Label>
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
                                    <Label htmlFor="password">Geslo</Label>
                                    {canResetPassword && (
                                        <TextLink
                                            href={request()}
                                            className="ml-auto text-sm"
                                            tabIndex={5}
                                        >
                                            Pozabljeno geslo?
                                        </TextLink>
                                    )}
                                </div>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    tabIndex={2}
                                    autoComplete="current-password"
                                    placeholder="Vaše geslo"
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
                                    Ostani prijavljen
                                </Label>
                            </div>

                            <SubmitButton
                                className="mt-2"
                                tabIndex={4}
                                processing={processing}
                                data-test="login-button"
                            >
                                Prijava
                            </SubmitButton>
                        </div>

                        <div className="text-center text-sm text-muted-foreground">
                            Še nimate računa?{' '}
                            <TextLink href={register()} tabIndex={5}>
                                Registracija
                            </TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Login.layout = {
    title: 'Dobrodošli nazaj',
    description: 'Prijavite se in upravljajte svoje rezervacije.',
};
