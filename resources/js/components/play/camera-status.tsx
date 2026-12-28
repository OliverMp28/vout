/**
 * Estado de la cámara en la cabecera de la página de juego, visible aunque
 * el panel esté cerrado: con la cámara encendida siempre se ve que lo está y
 * se puede apagar con un clic. Quien juega con la cámara tiene además aquí
 * un "Activar cámara" rápido.
 *
 * En un móvil dice solo "Cámara", junto a su luz, y con el móvil tumbado se
 * apila para caber en la barra lateral.
 */

import { Loader2, Video, VideoOff } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { StatusLight } from '@/components/ui/status-light';
import { useTranslation } from '@/hooks/use-translation';
import type { EngineStatus } from '@/lib/mediapipe/types';
import { cn } from '@/lib/utils';

type CameraStatusProps = {
    engineStatus: EngineStatus;
    cameraBusy: boolean;
    /** Ofrecer "Activar cámara" con el motor parado. */
    quickActivate: boolean;
    onToggleEngine: () => void;
    onEngineIntent?: () => void;
    /** `overlay`: sobre fondo oscuro (pantalla completa). */
    tone?: 'default' | 'overlay';
};

export function CameraStatus({
    engineStatus,
    cameraBusy,
    quickActivate,
    onToggleEngine,
    onEngineIntent,
    tone = 'default',
}: CameraStatusProps) {
    const { t } = useTranslation();
    const active =
        engineStatus === 'running' ||
        engineStatus === 'loading' ||
        engineStatus === 'paused';

    if (active) {
        return (
            <div
                id="play-camera-status"
                data-camera-active="true"
                className={cn(
                    'flex items-center gap-1 rounded-control border py-1 pr-1 pl-3 text-xs font-semibold max-sm:pl-2.5 compact:h-10 rail:h-auto rail:w-12 rail:flex-col rail:p-0 rail:pt-1.5',
                    tone === 'overlay'
                        ? 'not-compact:w-full justify-between border-on-media/20 text-on-media'
                        : 'border-border bg-surface-sunken text-foreground',
                )}
            >
                <StatusLight
                    state={engineStatus === 'loading' ? 'busy' : 'on'}
                />
                <span className="ml-1 max-sm:hidden rail:hidden">
                    {engineStatus === 'loading'
                        ? t('play.camera_status.loading')
                        : t('play.camera_status.active')}
                </span>
                <span className="ml-1 sm:hidden rail:ml-0 rail:block rail:text-[11px]">
                    {t('play.camera_status.short')}
                </span>
                <Button
                    type="button"
                    id="play-camera-stop"
                    size="sm"
                    variant="ghost"
                    onClick={onToggleEngine}
                    className={cn(
                        'ml-1 h-7 gap-1.5 px-2.5 text-xs compact:h-8 rail:ml-0 rail:w-full',
                        tone === 'overlay' &&
                            'text-on-media hover:bg-on-media/10 hover:text-on-media',
                    )}
                >
                    <VideoOff aria-hidden="true" className="size-3.5" />
                    <span className="max-sm:sr-only rail:sr-only">
                        {t('play.camera_status.stop')}
                    </span>
                </Button>
            </div>
        );
    }

    if (!quickActivate) {
        return null;
    }

    return (
        <Button
            type="button"
            id="play-camera-start"
            size="sm"
            onClick={onToggleEngine}
            onPointerEnter={onEngineIntent}
            onFocus={onEngineIntent}
            disabled={cameraBusy}
            aria-busy={cameraBusy}
            className="gap-2 compact:h-10 rail:w-10"
        >
            {cameraBusy ? (
                <Loader2 aria-hidden="true" className="size-4 animate-spin" />
            ) : (
                <Video aria-hidden="true" className="size-4" />
            )}
            <span className="max-sm:sr-only rail:sr-only">
                {cameraBusy
                    ? t('play.camera.connecting')
                    : t('play.camera_status.start')}
            </span>
            <span aria-hidden="true" className="sm:hidden rail:hidden">
                {t('play.camera_status.short')}
            </span>
        </Button>
    );
}
