/**
 * Cabecera "Now Playing" de la página de juego embebido.
 *
 * Muestra el botón de retorno al catálogo, la etiqueta de estado, el título
 * y la descripción del juego, y a la derecha la barra de herramientas de la
 * página (control facial, estado de la cámara).
 *
 * En pantallas pequeñas (`compact`) es lo único del portal que queda junto al
 * juego: una barra fina arriba y, con el móvil tumbado (`rail`), una columna
 * de iconos a la izquierda.
 */

import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import catalog from '@/routes/catalog';

type NowPlayingHeaderProps = {
    gameName: string;
    gameDescription: string | null;
    /** Barra de herramientas de la página (a la derecha). */
    toolbar?: ReactNode;
};

export function NowPlayingHeader({
    gameName,
    gameDescription,
    toolbar,
}: NowPlayingHeaderProps) {
    const { t } = useTranslation();

    return (
        <div
            id="play-bar"
            className="mb-5 flex items-center justify-between gap-3 compact:mb-0 compact:shrink-0 compact:gap-2 compact:border-b compact:bg-surface-1 compact:px-2 compact:py-2 rail:w-16 rail:flex-col rail:justify-start rail:gap-3 rail:overflow-y-auto rail:border-r rail:border-b-0"
        >
            <div className="flex min-w-0 flex-1 items-center gap-3 compact:gap-2.5 rail:flex-none">
                <Button
                    asChild
                    id="play-back-to-catalog"
                    variant="outline"
                    size="icon"
                    className="shrink-0"
                    aria-label={t('play.back_to_catalog')}
                >
                    <Link href={catalog.index.url()}>
                        <ArrowLeft className="size-4" />
                    </Link>
                </Button>

                <div className="min-w-0 rail:sr-only">
                    <p className="font-pixel-label text-base leading-none text-muted-foreground compact:hidden">
                        {t('play.now_playing')}
                    </p>
                    <h1 className="truncate text-2xl leading-tight font-extrabold tracking-tight compact:text-base">
                        {gameName}
                    </h1>
                    {gameDescription && (
                        <p className="mt-0.5 line-clamp-1 text-xs text-muted-foreground compact:hidden">
                            {gameDescription}
                        </p>
                    )}
                </div>
            </div>

            {toolbar && (
                <div className="flex shrink-0 items-center gap-2 rail:flex-col">
                    {toolbar}
                </div>
            )}
        </div>
    );
}
