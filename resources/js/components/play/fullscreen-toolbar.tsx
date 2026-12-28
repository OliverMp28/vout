/**
 * Barra de la pantalla completa, al lado del juego y nunca encima (en un
 * móvil es la misma barra fina de la página: arriba o, tumbado, a un lado):
 * los juegos ponen sus propios botones en las esquinas (pausa, salir…) y
 * nada del portal debe taparlos. El juego se encoge un poco para dejarle
 * sitio.
 *
 * Va dentro del escenario (lo de fuera no se ve a pantalla completa, ni los
 * menús que Radix pinta en `<body>`), con botones normales, y no se oculta
 * sola: quien juega sin manos tiene que ver siempre el estado de la cámara.
 * Solo se muestra en juegos con control facial: en los demás el juego ocupa
 * toda la pantalla y se sale con Esc.
 */

import { Minimize2 } from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';

import { CameraStatus } from '@/components/play/camera-status';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

type FullscreenToolbarProps = {
    onExit: () => void;
    /** Estado de la cámara (solo en juegos con control facial). */
    cameraStatus: ComponentProps<typeof CameraStatus>;
    /** La cámara en miniatura, si se está viendo. */
    thumbnail?: ReactNode;
};

export function FullscreenToolbar({
    onExit,
    cameraStatus,
    thumbnail,
}: FullscreenToolbarProps) {
    const { t } = useTranslation();

    return (
        <div
            id="play-fullscreen-toolbar"
            className={cn(
                'flex h-full w-60 shrink-0 flex-col gap-3 border-l border-on-media/10 bg-media p-3 text-on-media',
                'compact:order-first compact:h-auto compact:w-full compact:flex-row compact:items-center compact:justify-between compact:gap-2 compact:border-b compact:border-l-0 compact:p-2',
                'rail:h-full rail:w-16 rail:flex-col rail:justify-start rail:border-r rail:border-b-0',
            )}
        >
            <Button
                type="button"
                id="play-fullscreen-exit"
                size="sm"
                variant="ghost"
                onClick={onExit}
                aria-label={t('play.fullscreen.exit')}
                title={t('play.fullscreen.exit')}
                className="h-9 justify-start gap-2 rounded-lg px-3 text-on-media hover:bg-on-media/10 hover:text-on-media compact:h-10 rail:w-10 rail:justify-center rail:px-0"
            >
                <Minimize2 aria-hidden="true" className="size-4" />
                <span className="rail:hidden">{t('play.fullscreen.exit')}</span>
            </Button>

            <CameraStatus {...cameraStatus} />

            {thumbnail && <div className="mt-auto">{thumbnail}</div>}
        </div>
    );
}
