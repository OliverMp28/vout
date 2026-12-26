<?php

namespace App\Http\Requests\Developers;

use App\Http\Requests\Developers\Concerns\NormalizesTypedUrls;
use App\Models\Game;
use App\Models\RegisteredApp;
use App\Rules\PortableOrigin;
use App\Rules\PortableUrl;
use App\Support\TypedUrl;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación del formulario de edición de aplicación.
 *
 * `name` y `slug` son inmutables tras la creación: cambiarlos
 * rompería integraciones vivas (CORS, redirect_uris, documentación
 * compartida con usuarios). Si un dev quiere otro nombre, crea una
 * nueva app.
 */
class UpdateDeveloperAppRequest extends FormRequest
{
    use NormalizesTypedUrls;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeTypedUrls(urls: ['app_url', 'redirect_uris'], origins: ['allowed_origins']);
    }

    /**
     * Reglas de validación (subset editable).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var RegisteredApp $app */
        $app = $this->route('app');

        return [
            'app_url' => ['sometimes', 'required', 'string', new PortableUrl, 'max:255'],

            'allowed_origins' => ['sometimes', 'required', 'array', 'min:1', 'max:10', $this->keepsGamesReachable($app)],
            'allowed_origins.*' => [
                'required',
                'string',
                'distinct',
                new PortableOrigin,
                'max:255',
            ],

            // Sin client OAuth no hay retornos que guardar: el formulario
            // manda la lista vacía.
            'redirect_uris' => [
                Rule::excludeIf($app->oauth_client_id === null),
                'sometimes',
                'required',
                'array',
                'min:1',
                'max:5',
            ],
            'redirect_uris.*' => [
                'required',
                'string',
                new PortableUrl,
                'distinct',
                'max:255',
                $this->redirectBelongsToAllowedOrigin(),
            ],
        ];
    }

    /**
     * Regla: no se puede quitar un dominio en el que vive un juego de la app.
     * El portal solo se comunica con los dominios declarados, así que el
     * juego seguiría en el catálogo pero sin controles ni sesión.
     */
    private function keepsGamesReachable(RegisteredApp $app): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($app): void {
            if (! is_array($value)) {
                return;
            }

            $stranded = Game::query()
                ->where('registered_app_id', $app->id)
                ->whereNotNull('embed_url')
                ->orderBy('name')
                ->get(['name', 'embed_url'])
                ->filter(fn (Game $game): bool => TypedUrl::within($game->embed_url, $app->allowed_origins ?? [])
                    && ! TypedUrl::within($game->embed_url, $value));

            if ($stranded->isNotEmpty()) {
                $fail(__('validation.custom.origin_used_by_games', [
                    'games' => $stranded->pluck('name')->join(', '),
                ]));
            }
        };
    }

    /**
     * Cada redirect_uri debe pertenecer a uno de los allowed_origins.
     * Durante updates, los orígenes de referencia son los del request si
     * vienen ahí; si no, los actuales de la app.
     */
    private function redirectBelongsToAllowedOrigin(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            $origins = $this->input('allowed_origins');
            if (! is_array($origins)) {
                /** @var RegisteredApp|null $app */
                $app = $this->route('app');
                $origins = $app?->allowed_origins ?? [];
            }

            if (! TypedUrl::within($value, $origins)) {
                $fail(__('validation.custom.redirect_uri_not_in_origins'));
            }
        };
    }
}
