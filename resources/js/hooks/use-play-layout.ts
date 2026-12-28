import { useSyncExternalStore } from 'react';

/**
 * Cómo se reparte la página de juego según la ventana. Son las mismas
 * condiciones que las variantes `compact` y `rail` de `app.css`: deben
 * cambiar juntas.
 *
 * - `desktop`: el juego en 16:9 dentro del portal y el panel en una columna.
 * - `stacked`: móvil o tablet de pie; una barra arriba y el juego en el resto.
 * - `rail`: móvil tumbado; la barra va a un lado, porque lo que falta es alto.
 */
export type PlayLayout = 'desktop' | 'stacked' | 'rail';

const COMPACT_QUERY = '(width < 64rem), (height < 32rem)';
const RAIL_QUERY = '(orientation: landscape) and (height < 32rem)';

const queries =
    typeof window === 'undefined'
        ? null
        : {
              compact: window.matchMedia(COMPACT_QUERY),
              rail: window.matchMedia(RAIL_QUERY),
          };

function subscribe(callback: () => void): () => void {
    queries?.compact.addEventListener('change', callback);
    queries?.rail.addEventListener('change', callback);

    return () => {
        queries?.compact.removeEventListener('change', callback);
        queries?.rail.removeEventListener('change', callback);
    };
}

function getSnapshot(): PlayLayout {
    if (queries?.rail.matches) {
        return 'rail';
    }

    return queries?.compact.matches ? 'stacked' : 'desktop';
}

function getServerSnapshot(): PlayLayout {
    return 'stacked';
}

export function usePlayLayout(): PlayLayout {
    return useSyncExternalStore(subscribe, getSnapshot, getServerSnapshot);
}
