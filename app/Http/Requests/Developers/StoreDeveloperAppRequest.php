<?php

namespace App\Http\Requests\Developers;

use App\Http\Requests\Developers\Concerns\NormalizesTypedUrls;
use App\Rules\PortableOrigin;
use App\Rules\PortableUrl;
use App\Support\TypedUrl;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación del formulario de creación de aplicación del ecosistema
 * (Developer Portal — Fase 4.1).
 *
 * Soporta dos perfiles:
 *   1. "App con IdP" (requires_auth=true) — se emite un OAuth client.
 *      Requiere al menos un redirect URI y decide confidencialidad.
 *   2. "Juego cliente-puro" (requires_auth=false) — no se crea client.
 *      Solo se necesitan allowed_origins para el handshake postMessage.
 */
class StoreDeveloperAppRequest extends FormRequest
{
    use NormalizesTypedUrls;

    /**
     * Autorización vía policy (RegisteredAppPolicy::create).
     * El controlador aplica authorizeResource, por lo que devolvemos true.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeTypedUrls(urls: ['app_url', 'redirect_uris'], origins: ['allowed_origins']);
    }

    /**
     * Reglas de validación.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Sin login no hay client OAuth: el formulario manda esos dos campos
        // vacíos y no se validan (su error saldría en una sección oculta).
        $withoutLogin = Rule::excludeIf(! $this->boolean('requires_auth'));

        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:80',
                Rule::unique('registered_apps', 'name')->where('user_id', $this->user()->id),
            ],
            'app_url' => ['required', 'string', new PortableUrl, 'max:255'],
            'requires_auth' => ['required', 'boolean'],

            'allowed_origins' => ['required', 'array', 'min:1', 'max:10'],
            'allowed_origins.*' => [
                'required',
                'string',
                'distinct',
                new PortableOrigin,
                'max:255',
            ],

            'confidential' => [$withoutLogin, 'required', 'boolean'],

            'redirect_uris' => [$withoutLogin, 'required', 'array', 'min:1', 'max:5'],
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
     * Regla: cada redirect_uri debe pertenecer a uno de los allowed_origins.
     * Prevención crítica de CSRF/open-redirect.
     */
    private function redirectBelongsToAllowedOrigin(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            $origins = $this->input('allowed_origins', []);
            if (! is_array($origins)) {
                return;
            }

            if (! TypedUrl::within($value, $origins)) {
                $fail(__('validation.custom.redirect_uri_not_in_origins'));
            }
        };
    }
}
