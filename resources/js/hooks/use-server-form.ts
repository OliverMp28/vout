import { useForm } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';
import type { RefObject } from 'react';
import { errorKeysOf } from '@/lib/form-errors';

const INVALID = '[aria-invalid="true"], [data-invalid="true"]';
const FOCUSABLE = 'input, select, textarea, button';

type FormValue = string | number | boolean | null | string[] | number[];

/**
 * `useForm` para formularios largos que valida el servidor:
 *
 * - `setField` borra el error del campo en cuanto se corrige.
 * - `onError` lleva al primer campo con error. Sin esto, en un formulario
 *   más alto que la pantalla parece que el botón no hace nada. Lo busca
 *   dentro de `formRef`, que debe estar puesto en el `<form>`.
 * - `adopt` deja el formulario con lo que guardó el servidor, que puede
 *   haberlo arreglado (`mi-app.com` → `https://mi-app.com`).
 */
export function useServerForm<TForm extends Record<keyof TForm, FormValue>>(
    initial: TForm,
    formRef: RefObject<HTMLFormElement | null>,
) {
    const form = useForm<Record<string, FormValue>>(
        initial as Record<string, FormValue>,
    );
    const { setData, setDefaults, clearErrors } = form;
    const errors = form.errors as Readonly<Record<string, string | undefined>>;

    const [failures, setFailures] = useState(0);

    useEffect(() => {
        if (failures === 0) {
            return;
        }

        const invalid = formRef.current?.querySelector<HTMLElement>(INVALID);
        const target = invalid?.matches(FOCUSABLE)
            ? invalid
            : invalid?.querySelector<HTMLElement>(FOCUSABLE);

        target?.focus({ preventScroll: true });
        invalid?.scrollIntoView({ block: 'center' });
    }, [failures, formRef]);

    const onError = useCallback(
        (): void => setFailures((count) => count + 1),
        [],
    );

    const setField = <K extends keyof TForm & string>(
        field: K,
        value: TForm[K],
    ): void => {
        setData((previous) => ({ ...previous, [field]: value }));

        // Sin argumentos, `clearErrors` los borraría todos.
        const stale = errorKeysOf(errors, field);
        if (stale.length > 0) {
            clearErrors(...stale);
        }
    };

    const adopt = (values: TForm): void => {
        setDefaults(values as Record<string, FormValue>);
        setData(values as Record<string, FormValue>);
    };

    return {
        ...form,
        data: form.data as unknown as TForm,
        errors,
        onError,
        setField,
        adopt,
    };
}
