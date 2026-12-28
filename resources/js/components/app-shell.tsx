import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type Props = {
    children: ReactNode;
    className?: string;
    /** `stage`: en pantallas pequeñas mide justo lo que la ventana, sin scroll. */
    variant?: 'page' | 'stage';
};

/** Contenedor de toda la página: cabecera arriba, contenido y pie. */
export function AppShell({ children, className, variant = 'page' }: Props) {
    return (
        <div
            data-shell={variant}
            className={cn(
                'flex min-h-screen w-full flex-col',
                variant === 'stage' &&
                    'compact:h-dvh compact:min-h-0 compact:overflow-hidden',
                className,
            )}
        >
            {children}
        </div>
    );
}
