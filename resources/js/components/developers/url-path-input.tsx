import { ExternalLink } from 'lucide-react';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslation } from '@/hooks/use-translation';
import {
    joinUrl,
    moveToOrigins,
    originOf,
    splitUrl,
    urlFromPathInput,
} from '@/lib/developers/typed-url';
import { invalidProps } from '@/lib/form-errors';
import { cn } from '@/lib/utils';

type UrlPathInputProps = {
    /** id del campo de la ruta (para el htmlFor del Label en el padre). */
    id: string;
    /** `allowed_origins` de la app elegida. Vacía: un campo libre. */
    origins: readonly string[];
    /** URL completa (dominio + ruta). */
    value: string;
    onChange: (next: string) => void;
    disabled?: boolean;
    /** Error del servidor; el mensaje lo pinta el padre con id `${id}-error`. */
    error?: string;
};

/**
 * URL cuyo dominio tiene que ser uno de los de la app: el dominio se elige
 * (o es fijo si solo hay uno) y se escribe el resto.
 *
 * La barra que los separa forma parte del dominio, así que la ruta es
 * opcional de verdad: sin nada escrito la URL es la raíz. Se puede pegar la
 * URL entera; si su dominio no es de la app, se avisa y se ofrece cambiarlo.
 */
export function UrlPathInput({
    id,
    origins,
    value,
    onChange,
    disabled = false,
    error,
}: UrlPathInputProps) {
    const { t } = useTranslation();
    const inputProps = {
        id,
        type: 'text',
        inputMode: 'url',
        autoComplete: 'off',
        spellCheck: false,
        maxLength: 500,
        disabled,
        ...invalidProps(id, error),
    } as const;

    const [firstOrigin] = origins;

    if (firstOrigin === undefined) {
        return (
            <Input
                {...inputProps}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                placeholder="https://mi-juego.com"
                className="font-mono text-sm"
            />
        );
    }

    const { origin, path } = splitUrl(value, origins);
    const isOutside = origin === null && value !== '';
    const activeOrigin = origin ?? firstOrigin;
    const prefixId = `${id}-origin`;
    const suggestion = moveToOrigins(value, origins);

    return (
        <div className="grid gap-2">
            <div
                className={cn(
                    'flex flex-wrap items-stretch overflow-hidden rounded-control border border-input bg-surface-2 sm:flex-nowrap',
                    'focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-ring',
                    (error !== undefined || isOutside) && 'border-danger',
                    disabled && 'opacity-60',
                )}
            >
                {!isOutside &&
                    (origins.length === 1 ? (
                        <span
                            id={prefixId}
                            className="flex w-full items-center border-b border-input bg-surface-sunken px-3 py-2 font-mono text-sm break-all text-muted-foreground sm:w-auto sm:border-r sm:border-b-0"
                        >
                            {activeOrigin}/
                        </span>
                    ) : (
                        <Select
                            value={activeOrigin}
                            onValueChange={(next) =>
                                onChange(joinUrl(next, path))
                            }
                            disabled={disabled}
                        >
                            <SelectTrigger
                                id={prefixId}
                                className="w-full rounded-none border-0 border-b border-input bg-surface-sunken font-mono text-sm shadow-none focus-visible:outline-none sm:w-auto sm:border-r sm:border-b-0"
                                aria-label={t(
                                    'developers.games.form.embed_url.origin_label',
                                )}
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {origins.map((option) => (
                                    <SelectItem
                                        key={option}
                                        value={option}
                                        className="font-mono text-xs"
                                    >
                                        {option}/
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    ))}
                <Input
                    {...inputProps}
                    value={path}
                    onChange={(event) =>
                        onChange(
                            urlFromPathInput(
                                event.target.value,
                                activeOrigin,
                                origins,
                            ),
                        )
                    }
                    placeholder={t(
                        'developers.games.form.embed_url.path_placeholder',
                    )}
                    className="min-w-0 flex-1 rounded-none border-0 bg-transparent font-mono text-sm shadow-none focus-visible:outline-none"
                />
            </div>

            {isOutside ? (
                <div role="status" className="grid gap-1 text-sm">
                    <p className="text-danger-text">
                        {t('developers.games.form.embed_url.outside', {
                            origin: originOf(value) ?? value,
                        })}
                    </p>
                    <button
                        type="button"
                        onClick={() => onChange(suggestion)}
                        disabled={disabled}
                        className="min-h-6 w-fit rounded-sm text-left font-medium break-all text-primary underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                    >
                        {t('developers.games.form.embed_url.use_suggestion', {
                            url: suggestion,
                        })}
                    </button>
                </div>
            ) : (
                value !== '' && (
                    <p className="text-xs text-muted-foreground">
                        {t('developers.games.form.embed_url.preview')}{' '}
                        <a
                            href={value}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="font-mono break-all text-foreground underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                        >
                            {value}
                            <ExternalLink
                                className="ml-1 inline size-3"
                                aria-hidden
                            />
                        </a>
                    </p>
                )
            )}
        </div>
    );
}
