import { AppFooter } from '@/components/app-footer';
import { AppHeader } from '@/components/app-header';
import { AppShell } from '@/components/app-shell';
import { CookieBanner } from '@/components/cookie-consent/cookie-banner';
import { MascotProvider } from '@/components/mascot/mascot-provider';
import { MascotRoot } from '@/components/mascot/mascot-root';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { AppLayoutProps } from '@/types';

export default function PortalLayout({
    children,
    breadcrumbs = [],
    variant = 'page',
}: AppLayoutProps) {
    const { t } = useTranslation();
    const isStage = variant === 'stage';

    return (
        <MascotProvider>
            <AppShell variant={variant} className="bg-background">
                <a
                    href="#main-content"
                    className="absolute top-4 left-4 z-100 -translate-y-[150%] rounded-control bg-primary px-4 py-2 font-semibold text-primary-foreground transition-transform focus:translate-y-0 focus:shadow-overlay"
                >
                    {t('nav.skip_to_content')}
                </a>

                <AppHeader
                    breadcrumbs={breadcrumbs}
                    className={cn(isStage && 'compact:hidden')}
                />

                <main
                    id="main-content"
                    className={cn(
                        'mx-auto w-full max-w-7xl flex-1 px-4 py-8 outline-none md:px-6 lg:px-8',
                        isStage &&
                            'compact:flex compact:min-h-0 compact:max-w-none compact:flex-col compact:p-0',
                    )}
                    tabIndex={-1}
                >
                    {children}
                </main>

                {/* El pie y la mascota taparían o moverían el juego. */}
                <div className={cn(isStage && 'compact:hidden')}>
                    <AppFooter />
                    <MascotRoot />
                </div>
                <CookieBanner />
            </AppShell>
        </MascotProvider>
    );
}
