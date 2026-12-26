/**
 * URLs y dominios escritos a mano en los formularios de desarrolladores.
 *
 * El servidor hace el mismo arreglo al guardar (`App\Support\TypedUrl`);
 * aquí solo hace falta para partir la URL jugable en dominio y ruta y para
 * deducir el dominio a partir del sitio web.
 */

const SCHEME = /^[a-z][a-z\d+.-]*:\/\//i;
const LOCAL_HOST =
    /^(?:localhost|127(?:\.\d{1,3}){3}|\[::1\])(?::\d+)?(?:[/?#]|$)/i;
const PUBLIC_HOST =
    /^(?:[\p{L}\p{N}](?:[\p{L}\p{N}-]*[\p{L}\p{N}])?\.)+\p{L}{2,}(?::\d+)?(?:[/?#]|$)/u;

/** Añade el esquema si falta: `mi-juego.com/x` → `https://mi-juego.com/x`. */
export function completeUrl(value: string): string {
    const trimmed = value.trim();

    if (LOCAL_HOST.test(trimmed)) {
        return `http://${trimmed}`;
    }

    return PUBLIC_HOST.test(trimmed) ? `https://${trimmed}` : trimmed;
}

/** Dominio (`https://host[:puerto]`) de lo escrito, o null si aún no lo tiene. */
export function originOf(value: string): string | null {
    const url = completeUrl(value);

    if (!/^https?:\/\//i.test(url)) {
        return null;
    }

    try {
        return new URL(url).origin;
    } catch {
        return null;
    }
}

export type SplitUrl = {
    /** Dominio de la lista al que pertenece, o null si no está en ella. */
    readonly origin: string | null;
    /** Lo que va detrás de `origin/`, sin la barra; la URL entera si `origin` es null. */
    readonly path: string;
};

/**
 * Parte una URL en uno de los dominios de la app y su ruta.
 *
 * Compara el dominio entero: `https://mi.com` no es el de
 * `https://mi.com.ar/juego`, ni `http://localhost:80` el de `:8090`.
 */
export function splitUrl(value: string, origins: readonly string[]): SplitUrl {
    for (const origin of origins) {
        const rest = value.slice(origin.length);

        if (
            value.toLowerCase().startsWith(origin.toLowerCase()) &&
            /^(?:$|[/?#])/.test(rest)
        ) {
            return { origin, path: rest.replace(/^\//, '') };
        }
    }

    return { origin: null, path: value };
}

export function joinUrl(origin: string, path: string): string {
    return `${origin}/${path.trimStart().replace(/^\/+/, '')}`;
}

/**
 * URL con la misma ruta en un dominio de la app. Se usa al elegir o cambiar
 * de app: la que ya está en uno de sus dominios no cambia, y sin nada
 * escrito es la raíz del primero.
 */
export function moveToOrigins(
    value: string,
    origins: readonly string[],
): string {
    const [first] = origins;
    const url = completeUrl(value);

    if (first === undefined || splitUrl(url, origins).origin !== null) {
        return url;
    }

    if (!SCHEME.test(url)) {
        return joinUrl(first, url);
    }

    try {
        const { pathname, search, hash } = new URL(url);

        return joinUrl(first, `${pathname}${search}${hash}`);
    } catch {
        return joinUrl(first, '');
    }
}

/**
 * URL que resulta de escribir en el campo de la ruta. Si lo escrito o pegado
 * es una URL entera, vale esa: con un dominio de la app se reparte sola entre
 * los dos campos, y con otro se conserva para poder avisar.
 */
export function urlFromPathInput(
    typed: string,
    origin: string,
    origins: readonly string[],
): string {
    const url = completeUrl(typed);

    return SCHEME.test(typed.trim()) || splitUrl(url, origins).origin !== null
        ? url
        : joinUrl(origin, typed);
}

/** Las filas vacías de una lista no se mandan: no son un error, son un hueco. */
export function withoutEmptyRows(values: readonly string[]): string[] {
    return values.filter((value) => value.trim() !== '');
}
