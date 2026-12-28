/**
 * Aviso de la página de juego cuando un juego de cuenta opcional no recibe
 * la identidad del jugador: se dice por qué y cómo cambiarlo, sin tapar el
 * juego. Va entre la cabecera y el escenario.
 *
 * En pantallas pequeñas es una tira que se puede cerrar, para no quitarle
 * sitio al juego. Con el móvil tumbado no cabe: queda como un botón en la
 * barra lateral (`GuestNoticeLink`).
 */

import { Link } from '@inertiajs/react';
import { UserRound, X } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { show as playShow, signIn as playSignIn } from '@/routes/play';
import { notice as verificationNotice } from '@/routes/verification';

/** Por qué el juego no sabe quién juega (ver `PlayController::guestNotice`). */
export type GuestNoticeReason = 'guest' | 'unverified' | 'declined';

type GuestNoticeProps = {
    reason: GuestNoticeReason;
    gameSlug: string;
};

/** Adónde ir para que el juego reconozca al jugador. */
function noticeHref(reason: GuestNoticeReason, gameSlug: string): string {
    if (reason === 'guest') {
        return playSignIn.url(gameSlug);
    }

    return reason === 'unverified'
        ? verificationNotice.url()
        : playShow.url(gameSlug);
}

export function GuestNotice({ reason, gameSlug }: GuestNoticeProps) {
    const { t } = useTranslation();
    const [closed, setClosed] = useState(false);

    return (
        <div
            data-play-guest-notice={reason}
            data-closed={closed || undefined}
            className="mb-4 flex items-center justify-between gap-3 rounded-surface border bg-card px-4 py-3 shadow-surface compact:mb-0 compact:shrink-0 compact:gap-2 compact:rounded-none compact:border-x-0 compact:border-t-0 compact:py-1.5 compact:pr-2 compact:pl-3 compact:shadow-none compact:data-closed:hidden rail:hidden"
        >
            <p className="flex min-w-0 flex-1 items-center gap-2.5 text-sm max-sm:text-xs">
                <UserRound
                    className="size-4 shrink-0 text-muted-foreground"
                    aria-hidden
                />
                <span className="max-sm:hidden">
                    {t(`play.guest.${reason}.text`)}
                </span>
                <span className="sm:hidden">
                    {t(`play.guest.${reason}.short`)}
                </span>
            </p>
            <Button asChild variant="secondary" size="sm">
                <Link href={noticeHref(reason, gameSlug)}>
                    {t(`play.guest.${reason}.action`)}
                </Link>
            </Button>
            <Button
                type="button"
                variant="ghost"
                size="icon-sm"
                onClick={() => setClosed(true)}
                aria-label={t('play.stage_notice.close')}
                className="hidden compact:inline-flex"
            >
                <X aria-hidden="true" className="size-4" />
            </Button>
        </div>
    );
}

/** El mismo aviso como botón de la barra lateral (móvil tumbado). */
export function GuestNoticeLink({ reason, gameSlug }: GuestNoticeProps) {
    const { t } = useTranslation();
    const label = `${t(`play.guest.${reason}.action`)}. ${t(`play.guest.${reason}.short`)}`;

    return (
        <Button
            asChild
            variant="outline"
            size="icon"
            className="hidden rail:inline-flex"
        >
            <Link
                href={noticeHref(reason, gameSlug)}
                aria-label={label}
                title={label}
            >
                <UserRound aria-hidden="true" className="size-4" />
            </Link>
        </Button>
    );
}
