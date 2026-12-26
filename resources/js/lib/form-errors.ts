/**
 * Atributos del campo con error: lo marca y lo une a su mensaje, que debe
 * ser un `<InputError id={`${id}-error`}>`.
 */
export function invalidProps(id: string, message: string | undefined) {
    return message === undefined
        ? {}
        : ({
              'aria-invalid': true,
              'aria-describedby': `${id}-error`,
          } as const);
}

/**
 * Claves de error de un campo y de sus elementos: `redirect_uris`,
 * `redirect_uris.0`…
 */
export function errorKeysOf(
    errors: Readonly<Record<string, string | undefined>>,
    field: string,
): string[] {
    return Object.keys(errors).filter(
        (key) => key === field || key.startsWith(`${field}.`),
    );
}
