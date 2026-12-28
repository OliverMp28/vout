import type { ReactNode } from 'react';
import type { BreadcrumbItem } from '@/types/navigation';

export type AppLayoutProps = {
    children: ReactNode;
    breadcrumbs?: BreadcrumbItem[];
    /**
     * `stage`: la página es un escenario (un juego). En pantallas pequeñas se
     * queda con toda la ventana, sin cabecera, pie ni mascota del portal.
     */
    variant?: 'page' | 'stage';
};

export type AuthLayoutProps = {
    children?: ReactNode;
    name?: string;
    title?: string;
    description?: string;
};
