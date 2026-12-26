import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useRef } from 'react';
import type { ReactNode, SubmitEvent } from 'react';
import { GameForm } from '@/components/developers/games/game-form';
import { Button } from '@/components/ui/button';
import { useServerForm } from '@/hooks/use-server-form';
import { useTranslation } from '@/hooks/use-translation';
import DevelopersLayout from '@/layouts/developers-layout';
import { moveToOrigins } from '@/lib/developers/typed-url';
import developers from '@/routes/developers';
import type { DevelopersGameCreateProps, GameFormData } from '@/types';

const { games: gamesRoutes } = developers;

const DEFAULT_FORM: GameFormData = {
    name: '',
    description: '',
    registered_app_id: null,
    embed_url: '',
    facial_control_support: 'none',
    account_requirement: 'required',
    cover_image: '',
    release_date: '',
    repo_url: '',
    category_ids: [],
    developer_ids: [],
};

/**
 * Pantalla de envío de juegos (Fase 4.2, S1).
 *
 * El juego nace con `status = pending_review`. Si el dev no tiene apps
 * activas, el form advierte y queda bloqueado hasta que cree una — el
 * embed_url debe estar bajo sus allowed_origins.
 */
export default function DevelopersGamesCreate({
    apps,
    categories,
    developers: developerOptions,
    own_profile,
}: DevelopersGameCreateProps) {
    const { t } = useTranslation();

    // Con una sola app no hay nada que elegir.
    const onlyApp = apps.length === 1 ? apps[0] : undefined;

    const formRef = useRef<HTMLFormElement>(null);
    const form = useServerForm<GameFormData>(
        {
            ...DEFAULT_FORM,
            registered_app_id: onlyApp?.id ?? null,
            embed_url: moveToOrigins('', onlyApp?.allowed_origins ?? []),
        },
        formRef,
    );

    const handleSubmit = (event: SubmitEvent<HTMLFormElement>): void => {
        event.preventDefault();
        form.post(gamesRoutes.store().url, {
            preserveScroll: true,
            onError: form.onError,
        });
    };

    return (
        <>
            <Head title={t('developers.games.create.title')} />

            <div className="space-y-8">
                <header className="space-y-3">
                    <Button
                        asChild
                        variant="ghost"
                        size="sm"
                        className="-ml-2 h-8 w-fit gap-1.5 text-muted-foreground hover:text-foreground"
                    >
                        <Link href={gamesRoutes.index().url} prefetch>
                            <ArrowLeft className="size-4" aria-hidden />
                            {t('developers.games.create.back')}
                        </Link>
                    </Button>
                    <div>
                        <h1 className="text-2xl font-extrabold tracking-tight md:text-3xl">
                            {t('developers.games.create.heading')}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {t('developers.games.create.subheading')}
                        </p>
                    </div>
                </header>

                <GameForm
                    mode="create"
                    formRef={formRef}
                    data={form.data}
                    errors={form.errors}
                    processing={form.processing}
                    isDirty={form.isDirty}
                    apps={apps}
                    categories={categories}
                    developers={developerOptions}
                    ownProfile={own_profile}
                    onChange={form.setField}
                    onSubmit={handleSubmit}
                    onReset={() => form.resetAndClearErrors()}
                    submitLabel={t('developers.games.form.submit_create')}
                />
            </div>
        </>
    );
}

DevelopersGamesCreate.layout = (page: ReactNode) => (
    <DevelopersLayout>{page}</DevelopersLayout>
);
