import { Link } from '@inertiajs/react';
import { AlertCircle, BadgeCheck, Plus, UserRoundPlus } from 'lucide-react';
import type { ReactNode, RefObject, SubmitEvent } from 'react';
import { AccountRequirementField } from '@/components/catalog/account-requirement-field';
import { FacialControlSupportField } from '@/components/catalog/facial-control-support-field';
import { FlowDiagram } from '@/components/developers/flow-diagram';
import { InfoHint } from '@/components/developers/info-hint';
import { UrlPathInput } from '@/components/developers/url-path-input';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import { moveToOrigins } from '@/lib/developers/typed-url';
import { invalidProps } from '@/lib/form-errors';
import { toDateInputValue } from '@/lib/local-date';
import { cn } from '@/lib/utils';
import developers from '@/routes/developers';
import type {
    CategoryOption,
    DeveloperAppOption,
    DeveloperOption,
    GameFormData,
    OwnDeveloperProfileSummary,
} from '@/types';

const { apps: appsRoutes, profile: profileRoutes } = developers;

const MAX_CATEGORIES = 5;
const MAX_DEVELOPERS = 10;
const MAX_DESCRIPTION = 2000;

type GameFormProps = {
    mode: 'create' | 'edit';
    formRef: RefObject<HTMLFormElement | null>;
    data: GameFormData;
    errors: Readonly<Record<string, string | undefined>>;
    processing: boolean;
    isDirty: boolean;
    apps: readonly DeveloperAppOption[];
    categories: readonly CategoryOption[];
    developers: readonly DeveloperOption[];
    ownProfile: OwnDeveloperProfileSummary | null;
    onChange: <K extends keyof GameFormData>(
        key: K,
        value: GameFormData[K],
    ) => void;
    onSubmit: (event: SubmitEvent<HTMLFormElement>) => void;
    onReset: () => void;
    submitLabel: string;
    disabled?: boolean;
};

/**
 * Formulario reutilizable para envío y edición de juegos (Fase 4.2, S1).
 *
 * Estado y acción HTTP residen en el padre — este componente sólo emite
 * cambios tipados y pinta errores del backend. Así se comparte 1:1 entre
 * create.tsx (POST) y show.tsx (PUT) sin duplicar la UI.
 */
export function GameForm({
    mode,
    formRef,
    data,
    errors,
    processing,
    isDirty,
    apps,
    categories,
    developers: developerOptions,
    ownProfile,
    onChange,
    onSubmit,
    onReset,
    submitLabel,
    disabled = false,
}: GameFormProps) {
    const { t } = useTranslation();
    const hasApps = apps.length > 0;
    // Sin app no se puede enviar: mejor que no se rellene nada, porque al ir
    // a crearla se perdería.
    const needsApp = mode === 'create' && !hasApps;
    const isLocked = disabled || processing || needsApp;

    const selectedApp = apps.find((app) => app.id === data.registered_app_id);

    const selectApp = (id: number | null): void => {
        const origins =
            apps.find((app) => app.id === id)?.allowed_origins ?? [];

        onChange('registered_app_id', id);
        onChange('embed_url', moveToOrigins(data.embed_url, origins));
    };

    return (
        <form
            ref={formRef}
            onSubmit={onSubmit}
            noValidate
            className="grid gap-8 contain-[layout] lg:grid-cols-[minmax(0,1fr)_320px]"
        >
            <div className="space-y-6">
                {needsApp && (
                    <Alert variant="default" className="border-warning/40">
                        <AlertCircle className="size-4 text-warning-text" />
                        <AlertTitle>
                            {t('developers.games.create.no_apps.title')}
                        </AlertTitle>
                        <AlertDescription className="space-y-3">
                            <p>
                                {t(
                                    'developers.games.create.no_apps.description',
                                )}
                            </p>
                            <Button asChild variant="outline" size="sm">
                                <Link
                                    href={appsRoutes.create().url}
                                    prefetch
                                    className="gap-1.5"
                                >
                                    <Plus className="size-4" aria-hidden />
                                    {t('developers.games.create.no_apps.cta')}
                                </Link>
                            </Button>
                        </AlertDescription>
                    </Alert>
                )}

                <Section
                    title={t('developers.games.form.section.basics.title')}
                    description={t(
                        'developers.games.form.section.basics.description',
                    )}
                >
                    <div className="grid gap-2">
                        <Label htmlFor="game-name">
                            {t('developers.games.form.name.label')}
                        </Label>
                        <Input
                            id="game-name"
                            type="text"
                            value={data.name}
                            onChange={(event) =>
                                onChange('name', event.target.value)
                            }
                            autoComplete="off"
                            maxLength={120}
                            required
                            disabled={isLocked}
                            placeholder={t(
                                'developers.games.form.name.placeholder',
                            )}
                            {...invalidProps('game-name', errors.name)}
                        />
                        <InputError
                            id="game-name-error"
                            message={errors.name}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="game-description">
                            {t('developers.games.form.description.label')}
                        </Label>
                        <Textarea
                            id="game-description"
                            value={data.description}
                            onChange={(event) =>
                                onChange('description', event.target.value)
                            }
                            rows={6}
                            required
                            maxLength={MAX_DESCRIPTION}
                            disabled={isLocked}
                            placeholder={t(
                                'developers.games.form.description.placeholder',
                            )}
                            {...invalidProps(
                                'game-description',
                                errors.description,
                            )}
                        />
                        <div className="flex items-baseline justify-between gap-2 text-xs text-muted-foreground">
                            <p>{t('developers.games.form.description.hint')}</p>
                            <span className="tabular-nums">
                                {data.description.length}/{MAX_DESCRIPTION}
                            </span>
                        </div>
                        <InputError
                            id="game-description-error"
                            message={errors.description}
                        />
                    </div>
                </Section>

                <Section
                    title={t('developers.games.form.section.app.title')}
                    description={t(
                        'developers.games.form.section.app.description',
                    )}
                >
                    <div className="grid gap-2">
                        <span className="inline-flex items-center gap-1.5">
                            <Label htmlFor="game-app">
                                {t('developers.games.form.app.label')}
                            </Label>
                            <InfoHint
                                label={t(
                                    'developers.hints.allowed_origins.label',
                                )}
                            >
                                <p>
                                    {t('developers.hints.allowed_origins.body')}
                                </p>
                            </InfoHint>
                        </span>
                        <NativeSelect
                            id="game-app"
                            {...invalidProps(
                                'game-app',
                                errors.registered_app_id,
                            )}
                            placeholder={t(
                                'developers.games.form.app.empty_option',
                            )}
                            value={
                                data.registered_app_id !== null
                                    ? String(data.registered_app_id)
                                    : ''
                            }
                            onChange={(e) =>
                                selectApp(
                                    e.target.value
                                        ? Number(e.target.value)
                                        : null,
                                )
                            }
                            disabled={isLocked || !hasApps}
                            options={apps.map((app) => ({
                                value: String(app.id),
                                label: app.is_active
                                    ? app.name
                                    : `${app.name} — ${t('developers.dashboard.index.status.paused')}`,
                            }))}
                        />
                        <p className="text-xs text-muted-foreground">
                            {t('developers.games.form.app.hint')}
                        </p>
                        <InputError
                            id="game-app-error"
                            message={errors.registered_app_id}
                        />
                    </div>

                    <div className="grid gap-2">
                        <span className="inline-flex items-center gap-1.5">
                            <Label htmlFor="game-embed-url">
                                {t('developers.games.form.embed_url.label')}
                            </Label>
                            <InfoHint
                                label={t('developers.hints.embed_url.label')}
                            >
                                <p>{t('developers.hints.embed_url.body')}</p>
                            </InfoHint>
                        </span>
                        <UrlPathInput
                            id="game-embed-url"
                            origins={selectedApp?.allowed_origins ?? []}
                            value={data.embed_url}
                            onChange={(next) => onChange('embed_url', next)}
                            disabled={isLocked}
                            error={errors.embed_url}
                        />
                        <p className="text-xs text-muted-foreground">
                            {selectedApp
                                ? t('developers.games.form.embed_url.hint')
                                : t(
                                      'developers.games.form.embed_url.no_app_hint',
                                  )}
                        </p>
                        <InputError
                            id="game-embed-url-error"
                            message={errors.embed_url}
                        />

                        <Alert>
                            <AlertCircle className="size-4" aria-hidden />
                            <AlertTitle className="line-clamp-none">
                                {t(
                                    'developers.games.form.embed_url.iframe_warning.title',
                                )}
                            </AlertTitle>
                            <AlertDescription>
                                <p>
                                    {t(
                                        'developers.games.form.embed_url.iframe_warning.body',
                                    )}
                                </p>
                                <Link
                                    href="/developers/docs/integration-guide"
                                    className="text-sm font-medium text-primary underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                >
                                    {t(
                                        'developers.games.form.embed_url.iframe_warning.cta',
                                    )}
                                </Link>
                            </AlertDescription>
                        </Alert>
                    </div>
                </Section>

                <Section
                    title={t(
                        'developers.games.form.section.facial_control.title',
                    )}
                    description={t(
                        'developers.games.form.section.facial_control.description',
                    )}
                >
                    <FacialControlSupportField
                        idPrefix="game"
                        value={data.facial_control_support}
                        onChange={(next) =>
                            onChange('facial_control_support', next)
                        }
                        disabled={isLocked}
                    />
                    <InputError message={errors.facial_control_support} />
                    <Link
                        href={`/developers/docs/integration-guide#${t('developers.games.form.facial_control.guide_anchor')}`}
                        className="inline-block text-sm font-medium text-primary underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        {t('developers.games.form.facial_control.cta')}
                    </Link>
                </Section>

                <Section
                    title={t('developers.games.form.section.account.title')}
                    description={t(
                        'developers.games.form.section.account.description',
                    )}
                >
                    <AccountRequirementField
                        idPrefix="game"
                        value={data.account_requirement}
                        onChange={(next) =>
                            onChange('account_requirement', next)
                        }
                        disabled={isLocked}
                    />
                    <InputError message={errors.account_requirement} />
                    <Link
                        href={`/developers/docs/integration-guide#${t('developers.games.form.account.guide_anchor')}`}
                        className="inline-block text-sm font-medium text-primary underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        {t('developers.games.form.account.cta')}
                    </Link>
                </Section>

                <Section
                    title={t('developers.games.form.section.meta.title')}
                    description={t(
                        'developers.games.form.section.meta.description',
                    )}
                >
                    <div className="grid gap-2">
                        <Label htmlFor="game-cover-image">
                            {t('developers.games.form.cover_image.label')}
                        </Label>
                        <Input
                            id="game-cover-image"
                            type="url"
                            inputMode="url"
                            value={data.cover_image}
                            onChange={(event) =>
                                onChange('cover_image', event.target.value)
                            }
                            autoComplete="off"
                            spellCheck={false}
                            maxLength={500}
                            disabled={isLocked}
                            placeholder="https://cdn.mi-app.com/cover.jpg"
                            className="font-mono text-sm"
                            {...invalidProps(
                                'game-cover-image',
                                errors.cover_image,
                            )}
                        />
                        <p className="text-xs text-muted-foreground">
                            {t('developers.games.form.cover_image.hint')}
                        </p>
                        <InputError
                            id="game-cover-image-error"
                            message={errors.cover_image}
                        />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="game-release-date">
                                {t('developers.games.form.release_date.label')}
                            </Label>
                            <Input
                                id="game-release-date"
                                type="date"
                                value={data.release_date}
                                onChange={(event) =>
                                    onChange('release_date', event.target.value)
                                }
                                max={toDateInputValue(new Date())}
                                disabled={isLocked}
                                {...invalidProps(
                                    'game-release-date',
                                    errors.release_date,
                                )}
                            />
                            <p className="text-xs text-muted-foreground">
                                {t('developers.games.form.release_date.hint')}
                            </p>
                            <InputError
                                id="game-release-date-error"
                                message={errors.release_date}
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="game-repo-url">
                                {t('developers.games.form.repo_url.label')}
                            </Label>
                            <Input
                                id="game-repo-url"
                                type="url"
                                inputMode="url"
                                value={data.repo_url}
                                onChange={(event) =>
                                    onChange('repo_url', event.target.value)
                                }
                                autoComplete="off"
                                spellCheck={false}
                                maxLength={500}
                                disabled={isLocked}
                                placeholder="https://github.com/org/game"
                                className="font-mono text-sm"
                                {...invalidProps(
                                    'game-repo-url',
                                    errors.repo_url,
                                )}
                            />
                            <p className="text-xs text-muted-foreground">
                                {t('developers.games.form.repo_url.hint')}
                            </p>
                            <InputError
                                id="game-repo-url-error"
                                message={errors.repo_url}
                            />
                        </div>
                    </div>
                </Section>

                <Section
                    title={t('developers.games.form.section.taxonomy.title')}
                    description={t(
                        'developers.games.form.section.taxonomy.description',
                    )}
                >
                    <ChipGroup
                        legend={t('developers.games.form.categories.label')}
                        hint={t('developers.games.form.categories.hint')}
                        max={MAX_CATEGORIES}
                        options={categories}
                        selected={data.category_ids}
                        onChange={(next) => onChange('category_ids', next)}
                        fieldPrefix="category"
                        disabled={isLocked}
                        error={errors.category_ids}
                    />

                    <ChipGroup
                        legend={t('developers.games.form.developers.label')}
                        hint={t('developers.games.form.developers.hint')}
                        max={MAX_DEVELOPERS}
                        options={developerOptions}
                        selected={data.developer_ids}
                        onChange={(next) => onChange('developer_ids', next)}
                        fieldPrefix="developer"
                        disabled={isLocked}
                        error={errors.developer_ids}
                    />

                    {ownProfile ? (
                        <div className="flex items-start gap-2 rounded-lg border border-border-strong bg-surface-sunken px-3 py-2 text-xs">
                            <BadgeCheck
                                className="mt-0.5 size-3.5 shrink-0 text-primary"
                                aria-hidden
                            />
                            <p className="text-muted-foreground">
                                {t(
                                    'developers.games.form.developers.own_profile_notice',
                                    { name: ownProfile.name },
                                )}
                            </p>
                        </div>
                    ) : (
                        <div className="flex items-start gap-2 rounded-lg border border-dashed border-border bg-muted/30 px-3 py-2 text-xs">
                            <UserRoundPlus
                                className="mt-0.5 size-3.5 shrink-0 text-muted-foreground"
                                aria-hidden
                            />
                            <p className="flex-1 text-muted-foreground">
                                {t(
                                    'developers.games.form.developers.claim_hint',
                                )}{' '}
                                <Link
                                    href={profileRoutes.edit().url}
                                    prefetch
                                    className="font-medium text-primary underline-offset-2 hover:underline"
                                >
                                    {t(
                                        'developers.games.form.developers.claim_cta',
                                    )}
                                </Link>
                            </p>
                        </div>
                    )}
                </Section>

                <div className="flex flex-wrap items-center gap-3">
                    <Button type="submit" disabled={isLocked}>
                        {processing
                            ? t('developers.form.submitting')
                            : submitLabel}
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={onReset}
                        disabled={isLocked || !isDirty}
                    >
                        {t('developers.form.reset')}
                    </Button>
                </div>
            </div>

            <aside
                className="order-first h-fit space-y-4 rounded-surface border bg-card p-6 text-sm shadow-surface lg:order-0"
                aria-label={t('developers.games.form.help.heading')}
            >
                <h2 className="text-base font-semibold tracking-tight">
                    {t('developers.games.form.help.heading')}
                </h2>
                <FlowDiagram variant="game" />
                <p className="border-t border-border/60 pt-3 text-xs text-muted-foreground">
                    {t('developers.games.form.help.review.description')}
                </p>
            </aside>
        </form>
    );
}

type SectionProps = {
    title: string;
    description?: string;
    children: ReactNode;
};

function Section({ title, description, children }: SectionProps) {
    return (
        <section className="space-y-4 rounded-surface border bg-card p-6 shadow-surface">
            <div className="space-y-1">
                <h2 className="text-base font-semibold tracking-tight">
                    {title}
                </h2>
                {description && (
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            <div className="space-y-4">{children}</div>
        </section>
    );
}

type ChipGroupProps = {
    legend: string;
    hint: string;
    max: number;
    options: readonly { id: number; name: string; slug: string }[];
    selected: readonly number[];
    onChange: (next: number[]) => void;
    fieldPrefix: string;
    disabled: boolean;
    error?: string;
};

function ChipGroup({
    legend,
    hint,
    max,
    options,
    selected,
    onChange,
    fieldPrefix,
    disabled,
    error,
}: ChipGroupProps) {
    const { t } = useTranslation();
    const isFull = selected.length >= max;
    const errorId = `${fieldPrefix}-error`;

    const toggle = (id: number): void =>
        onChange(
            selected.includes(id)
                ? selected.filter((existing) => existing !== id)
                : [...selected, id],
        );

    return (
        <fieldset
            className="space-y-2"
            disabled={disabled}
            data-invalid={error !== undefined || undefined}
            aria-describedby={error !== undefined ? errorId : undefined}
        >
            <div className="flex items-baseline justify-between gap-2">
                <legend className="text-sm font-medium">{legend}</legend>
                <span
                    role="status"
                    className="text-right text-xs text-muted-foreground"
                >
                    {selected.length}/{max}
                    {isFull && ` · ${t('developers.form.max_reached')}`}
                </span>
            </div>
            <p className="text-xs text-muted-foreground">{hint}</p>
            {options.length === 0 ? (
                <p className="rounded-control border border-dashed border-border bg-muted/30 px-3 py-2 text-xs text-muted-foreground">
                    {t('developers.form.no_options')}
                </p>
            ) : (
                <ul className="flex flex-wrap gap-2">
                    {options.map((option) => {
                        const checked = selected.includes(option.id);
                        const isBlocked = disabled || (isFull && !checked);
                        const id = `${fieldPrefix}-${option.id}`;
                        return (
                            <li key={option.id}>
                                <label
                                    htmlFor={id}
                                    className={cn(
                                        'inline-flex cursor-pointer items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-medium transition-colors',
                                        checked
                                            ? 'border-primary bg-surface-sunken text-primary'
                                            : 'border-border bg-card text-muted-foreground hover:bg-muted',
                                        isBlocked &&
                                            'cursor-not-allowed opacity-60',
                                    )}
                                >
                                    <Checkbox
                                        id={id}
                                        checked={checked}
                                        disabled={isBlocked}
                                        onCheckedChange={() =>
                                            toggle(option.id)
                                        }
                                        className="size-3.5"
                                    />
                                    {option.name}
                                </label>
                            </li>
                        );
                    })}
                </ul>
            )}
            <InputError id={errorId} message={error} />
        </fieldset>
    );
}
