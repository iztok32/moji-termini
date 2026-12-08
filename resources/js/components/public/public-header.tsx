import { Link, usePage } from '@inertiajs/react';
import { CalendarCheck } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { dashboard, home, login, register } from '@/routes';

/** Glava javnih strani platforme (domača stran, prijava, registracija). */
export default function PublicHeader() {
    const { auth } = usePage().props;

    return (
        <header className="sticky top-0 z-30 border-b bg-background/80 backdrop-blur">
            <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4">
                <Link
                    href={home()}
                    className="flex min-w-0 items-center gap-2 font-semibold"
                >
                    <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                        <CalendarCheck className="size-4" />
                    </span>
                    <span className="truncate">Moji termini</span>
                </Link>

                <nav className="flex items-center gap-1">
                    {auth.user ? (
                        <Button asChild size="sm">
                            <Link href={dashboard()}>Nadzorna plošča</Link>
                        </Button>
                    ) : (
                        <>
                            <Button asChild variant="ghost" size="sm">
                                <Link href={login()}>Prijava</Link>
                            </Button>
                            <Button asChild size="sm">
                                <Link href={register()}>Registracija</Link>
                            </Button>
                        </>
                    )}
                </nav>
            </div>
        </header>
    );
}
