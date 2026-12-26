<?php

namespace App\Http\Requests\Developers\Concerns;

use App\Support\TypedUrl;
use Closure;

/**
 * Arregla las URLs escritas a mano antes de validarlas (ver `TypedUrl`).
 * Solo toca los campos que vienen en la petición: en una edición parcial,
 * añadir uno que no venía lo borraría.
 */
trait NormalizesTypedUrls
{
    /**
     * @param  list<string>  $urls  campos con una URL o una lista de URLs
     * @param  list<string>  $origins  campos con una lista de dominios
     */
    protected function normalizeTypedUrls(array $urls = [], array $origins = []): void
    {
        $this->normalizeFields($urls, TypedUrl::complete(...));
        $this->normalizeFields($origins, TypedUrl::origin(...));
    }

    /**
     * @param  list<string>  $fields
     */
    private function normalizeFields(array $fields, Closure $normalize): void
    {
        $apply = static fn (mixed $value): mixed => is_string($value) ? $normalize($value) : $value;

        foreach ($fields as $field) {
            if (! $this->has($field)) {
                continue;
            }

            $value = $this->input($field);

            $this->merge([$field => is_array($value) ? array_map($apply, $value) : $apply($value)]);
        }
    }
}
