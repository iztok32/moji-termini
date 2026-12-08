import { Form, Head } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import InputError from '@/components/input-error';
import PasskeyVerify from '@/components/passkey-verify';
import { PasswordInput, SubmitButton } from '@/components/public/auth-inputs';
import { Label } from '@/components/ui/label';
import { store } from '@/routes/password/confirm';

export default function ConfirmPassword() {
    return (
        <>
            <Head title="Potrditev gesla" />

            <PasskeyVerify
                routes={{
                    options: confirmOptions(),
                    submit: confirmStore(),
                }}
                label="Potrdi s ključem za dostop"
                loadingLabel="Potrjevanje …"
                separator="ali potrdite z geslom"
            />

            <Form {...store.form()} resetOnSuccess={['password']}>
                {({ processing, errors }) => (
                    <div className="grid gap-5">
                        <div className="grid gap-2">
                            <Label htmlFor="password">Geslo</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                placeholder="Vaše geslo"
                                autoComplete="current-password"
                                autoFocus
                            />
                            <InputError message={errors.password} />
                        </div>

                        <SubmitButton
                            processing={processing}
                            data-test="confirm-password-button"
                        >
                            Potrdi geslo
                        </SubmitButton>
                    </div>
                )}
            </Form>
        </>
    );
}

ConfirmPassword.layout = {
    icon: ShieldCheck,
    visual: 'password',
    badge: 'Zaščiteno območje',
    headline: 'Varnost je na prvem mestu.',
    subline: 'Pred občutljivimi spremembami še enkrat potrdite, da ste res vi.',
    title: 'Potrdite geslo',
    description: 'To je zaščiteno območje. Pred nadaljevanjem potrdite geslo.',
};
