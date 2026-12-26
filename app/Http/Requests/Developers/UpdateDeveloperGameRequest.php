<?php

namespace App\Http\Requests\Developers;

use App\Enums\AccountRequirement;
use App\Enums\FacialControlSupport;
use App\Http\Requests\Developers\Concerns\NormalizesTypedUrls;
use App\Models\Category;
use App\Models\Developer;
use App\Models\Game;
use App\Models\RegisteredApp;
use App\Rules\PortableUrl;
use App\Support\TypedUrl;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación del formulario de edición de un juego enviado al catálogo.
 *
 * Variante `sometimes` de StoreDeveloperGameRequest: permite actualizaciones
 * parciales desde el dashboard en cualquier estado del juego (ver
 * `GamePolicy::update()`). El `slug` es inmutable tras la creación para no
 * romper URLs públicas del catálogo.
 */
class UpdateDeveloperGameRequest extends FormRequest
{
    use NormalizesTypedUrls;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeTypedUrls(urls: ['embed_url', 'cover_image', 'repo_url']);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Game $game */
        $game = $this->route('game');

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'min:2',
                'max:120',
                Rule::unique('games', 'name')
                    ->where('submitted_by_user_id', $this->user()->id)
                    ->ignore($game->id),
            ],
            'description' => ['sometimes', 'required', 'string', 'min:20', 'max:2000'],

            'registered_app_id' => [
                'sometimes',
                'required',
                'integer',
                $this->ownedActiveApp(),
            ],

            'embed_url' => [
                'sometimes',
                'required',
                'string',
                new PortableUrl,
                'max:500',
                $this->embedInsideAllowedOrigins(),
            ],

            // Si el juego recibe los controles de Vout. Si no viene, `none`.
            'facial_control_support' => ['sometimes', 'required', Rule::enum(FacialControlSupport::class)],

            // Si hace falta una cuenta de Vout para jugar. Si no viene, `required`.
            'account_requirement' => ['sometimes', 'required', Rule::enum(AccountRequirement::class)],

            'cover_image' => ['sometimes', 'nullable', 'string', new PortableUrl, 'max:500'],
            // `tomorrow` y no `today`: el servidor va en UTC y al este ya es otro día.
            'release_date' => ['sometimes', 'nullable', 'date', 'before_or_equal:tomorrow'],
            'repo_url' => ['sometimes', 'nullable', 'string', new PortableUrl, 'max:500'],

            'category_ids' => ['sometimes', 'required', 'array', 'min:1', 'max:5'],
            'category_ids.*' => [
                'integer',
                'distinct',
                Rule::exists(Category::class, 'id'),
            ],

            'developer_ids' => ['sometimes', 'nullable', 'array', 'max:10'],
            'developer_ids.*' => [
                'integer',
                'distinct',
                Rule::exists(Developer::class, 'id'),
            ],
        ];
    }

    /**
     * Regla: la app debe ser del usuario y estar activa. La que ya tiene el
     * juego vale aunque el dev la haya pausado: si no, no se podría cambiar
     * nada del juego sin reactivarla antes. Suspendida por un admin, no.
     */
    private function ownedActiveApp(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_numeric($value)) {
                return;
            }

            $app = RegisteredApp::query()
                ->where('id', (int) $value)
                ->where('user_id', $this->user()->id)
                ->first();

            if ($app === null) {
                $fail(__('validation.custom.registered_app_not_owned'));

                return;
            }

            /** @var Game $game */
            $game = $this->route('game');

            $isOwnPausedApp = $app->id === $game->registered_app_id && ! $app->isSuspended();

            if (! $app->is_active && ! $isOwnPausedApp) {
                $fail(__('validation.custom.registered_app_inactive'));
            }
        };
    }

    /**
     * El `embed_url` debe caer bajo un `allowed_origin` de la app actualmente
     * vinculada. Si la petición trae `registered_app_id` nuevo, se usa ese;
     * si no, se usa el de la app ya asociada al juego.
     */
    private function embedInsideAllowedOrigins(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            $appId = $this->input('registered_app_id');
            if (! is_numeric($appId)) {
                /** @var Game $game */
                $game = $this->route('game');
                $appId = $game->registered_app_id;
            }

            if ($appId === null) {
                return;
            }

            $app = RegisteredApp::query()
                ->where('id', (int) $appId)
                ->where('user_id', $this->user()->id)
                ->first();

            if ($app === null) {
                return;
            }

            if (! TypedUrl::within($value, $app->allowed_origins ?? [])) {
                $fail(__('validation.custom.embed_url_not_in_allowed_origins'));
            }
        };
    }
}
