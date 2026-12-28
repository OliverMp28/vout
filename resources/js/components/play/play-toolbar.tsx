/**
 * Barra de herramientas de la página de juego (en la cabecera).
 *
 * - Estado de la cámara ("Cámara activa · Apagar"), visible aunque el panel
 *   esté cerrado, y el "Activar cámara" rápido de quien juega con ella.
 * - "Control facial": abre o cierra el panel (columna en escritorio, hoja
 *   en móvil). Solo en juegos que reciben los controles de Vout.
 * - En un juego que no los recibe, a quien usa la cámara se le dice por qué
 *   no hay control facial.
 * - "Pantalla completa", para todos (si el navegador lo permite).
 *
 * En pantallas pequeñas las teclas crecen a 40 px y pierden el texto que no
 * cabe (con el móvil tumbado, todo); el nombre sigue para el lector de pantalla.
 */

import { Maximize2, ScanFace } from 'lucide-react';
import type { ComponentProps } from 'react';

import { CameraStatus } from '@/components/play/camera-status';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import type { PlayMode } from '@/lib/play/play-mode';
import { cn } from '@/lib/utils';

type PlayToolbarProps = {
    mode: PlayMode;
    /** El panel se ve ahora mismo. */
    panelOpen: boolean;
    /** Id del panel que abre el botón (`aria-controls`). */
    panelId: string;
    onTogglePanel: () => void;
    cameraStatus: Omit<ComponentProps<typeof CameraStatus>, 'quickActivate'>;
    /** Null si el navegador no deja poner el juego a pantalla completa. */
    onFullscreen: (() => void) | null;
};

export function PlayToolbar({
    mode,
    panelOpen,
    panelId,
    onTogglePanel,
    cameraStatus,
    onFullscreen,
}: PlayToolbarProps) {
    const { t } = useTranslation();

    // Con el estado de la cámara al lado, en un móvil no cabe otro texto.
    const cameraActive =
        cameraStatus.engineStatus !== 'idle' &&
        cameraStatus.engineStatus !== 'ready' &&
        cameraStatus.engineStatus !== 'error';
    const isCrowded = cameraActive || mode.quickActivate;

    return (
        <div className="flex items-center gap-2 rail:flex-col">
            {mode.showUnsupportedNotice && (
                <Badge
                    id="play-facial-control-unsupported"
                    variant="outline"
                    title={t('play.toolbar.unsupported_hint')}
                    className="gap-1.5 py-1 text-muted-foreground"
                >
                    <ScanFace aria-hidden="true" />
                    <span className="rail:sr-only">
                        {t('play.toolbar.unsupported')}
                    </span>
                    <span className="sr-only">
                        {t('play.toolbar.unsupported_hint')}
                    </span>
                </Badge>
            )}

            {mode.cameraAvailable && (
                <>
                    <CameraStatus
                        {...cameraStatus}
                        quickActivate={mode.quickActivate}
                    />

                    <Button
                        type="button"
                        id="play-panel-trigger"
                        variant={panelOpen ? 'secondary' : 'outline'}
                        size="sm"
                        onClick={onTogglePanel}
                        aria-expanded={panelOpen}
                        aria-controls={panelId}
                        className={cn(
                            'gap-2 compact:h-10 rail:w-10',
                            // Abierto: la tecla se queda hundida, con la señal.
                            panelOpen &&
                                'translate-y-(--depth) border-signal-edge bg-signal-soft shadow-none hover:bg-signal-soft',
                        )}
                    >
                        <ScanFace aria-hidden="true" className="size-4" />
                        <span
                            className={cn(
                                'rail:sr-only',
                                isCrowded && 'max-sm:sr-only',
                            )}
                        >
                            {t('play.toolbar.facial_control')}
                        </span>
                        <span className="sr-only">
                            {panelOpen
                                ? t('play.panel.close_panel')
                                : t('play.panel.open_panel')}
                        </span>
                    </Button>
                </>
            )}

            {onFullscreen && (
                <Button
                    type="button"
                    id="play-fullscreen"
                    variant="outline"
                    size="sm"
                    onClick={onFullscreen}
                    aria-label={t('play.fullscreen.enter')}
                    title={t('play.fullscreen.enter')}
                    className="gap-2 max-sm:w-10 compact:h-10 rail:w-10"
                >
                    <Maximize2 aria-hidden="true" className="size-4" />
                    <span className="max-sm:hidden rail:hidden">
                        {t('play.fullscreen.enter')}
                    </span>
                </Button>
            )}
        </div>
    );
}
