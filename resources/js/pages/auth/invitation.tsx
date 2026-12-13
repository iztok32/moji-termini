import { Form, Head, usePage } from '@inertiajs/react';
import AcceptInvitationController from '@/actions/App/Http/Controllers/AcceptInvitationController';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { formatDate } from '@/lib/format';
import { login, logout, register } from '@/routes';
import { t, lt } from '@/lib/i18n';

type Props = {
    token?: string;
    invitation: {
        company: string;
        role: string;
        email: string;
        expires_at: string;
        has_account: boolean;
    } | null;
    problem: string | null;
};

export default function Invitation({ token, invitation, problem }: Props) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title={t('Vabilo')} />

            {invitation && (
                <dl className="mb-6 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                    <dt className="text-muted-foreground">{t('Podjetje')}</dt>
                    <dd className="font-medium">{invitation.company}</dd>
                    <dt className="text-muted-foreground">{t('Vloga')}</dt>
                    <dd>{invitation.role}</dd>
                    <dt className="text-muted-foreground">{t('Za naslov')}</dt>
                    <dd>{invitation.email}</dd>
                    <dt className="text-muted-foreground">{t('Velja do')}</dt>
                    <dd>{formatDate(invitation.expires_at)}</dd>
                </dl>
            )}

            {problem && (
                <p className="mb-6 text-center text-sm font-medium text-red-600">
                    {problem}
                </p>
            )}

            {invitation && !problem && token && (
                <>
                    {auth.user ? (
                        <Form
                            {...AcceptInvitationController.accept.form(token)}
                            className="space-y-4 text-center"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <Button
                                        className="w-full"
                                        disabled={processing}
                                    >
                                        {processing && <Spinner />}
                                        {t('Sprejmi vabilo')}
                                    </Button>
                                    <InputError message={errors.invitation} />
                                </>
                            )}
                        </Form>
                    ) : (
                        <div className="space-y-3 text-center">
                            <Button asChild className="w-full">
                                <a
                                    href={
                                        invitation.has_account
                                            ? login().url
                                            : register().url
                                    }
                                >
                                    {invitation.has_account
                                        ? t('Prijava za sprejem vabila')
                                        : t('Registracija za sprejem vabila')}
                                </a>
                            </Button>
                            <p className="text-sm text-muted-foreground">
                                {invitation.has_account ? (
                                    <>
                                        {t('Še nimate računa?')}{' '}
                                        <TextLink href={register()}>
                                            {t('Registracija')}
                                        </TextLink>
                                    </>
                                ) : (
                                    <>
                                        {t('Že imate račun?')}{' '}
                                        <TextLink href={login()}>
                                            {t('Prijava')}
                                        </TextLink>
                                    </>
                                )}
                            </p>
                        </div>
                    )}
                </>
            )}

            {auth.user && problem && invitation && (
                <TextLink
                    href={logout()}
                    className="mx-auto block text-center text-sm"
                >
                    {t('Odjava')}
                </TextLink>
            )}
        </>
    );
}

Invitation.layout = {
    visual: 'offer',
    title: lt('Vabilo v podjetje'),
    description: lt('Pridružite se podjetju na platformi Moji termini.'),
};
