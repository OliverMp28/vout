import { describe, expect, test } from 'bun:test';

import {
    completeUrl,
    moveToOrigins,
    originOf,
    splitUrl,
    urlFromPathInput,
    withoutEmptyRows,
} from '@/lib/developers/typed-url';

const ONE = ['https://mi.com'];
const TWO = ['https://mi.com', 'https://cdn.mi.com'];

describe('completeUrl', () => {
    test.each([
        ['mi.com/juego', 'https://mi.com/juego'],
        ['  mi.com  ', 'https://mi.com'],
        ['localhost:3000', 'http://localhost:3000'],
        ['http://mi.com', 'http://mi.com'],
        ['juego', 'juego'],
        ['javascript:alert(1)', 'javascript:alert(1)'],
        ['', ''],
    ])('%p → %p', (typed, expected) => {
        expect(completeUrl(typed)).toBe(expected);
    });
});

describe('originOf', () => {
    test.each([
        ['https://Mi.com/juego', 'https://mi.com'],
        ['mi.com', 'https://mi.com'],
        ['https://', null],
        ['mi', null],
        ['', null],
    ])('%p → %p', (typed, expected) => {
        expect(originOf(typed)).toBe(expected);
    });
});

describe('splitUrl', () => {
    test('separa el dominio de la ruta, sin la barra', () => {
        expect(splitUrl('https://mi.com/juego/', ONE)).toEqual({
            origin: 'https://mi.com',
            path: 'juego/',
        });
        expect(splitUrl('https://mi.com', ONE)).toEqual({
            origin: 'https://mi.com',
            path: '',
        });
        expect(splitUrl('https://mi.com?modo=1', ONE)).toEqual({
            origin: 'https://mi.com',
            path: '?modo=1',
        });
    });

    test('no confunde un dominio con otro que empieza igual', () => {
        expect(splitUrl('https://mi.com.ar/x', ONE).origin).toBeNull();
        expect(
            splitUrl('http://localhost:8090/x', [
                'http://localhost:80',
                'http://localhost:8090',
            ]).origin,
        ).toBe('http://localhost:8090');
    });
});

describe('moveToOrigins', () => {
    test('al elegir app sin nada escrito, vale la raíz de su dominio', () => {
        expect(moveToOrigins('', ONE)).toBe('https://mi.com/');
    });

    test('al cambiar de app se conserva la ruta', () => {
        expect(moveToOrigins('https://otra.com/a/b?c=1#d', ONE)).toBe(
            'https://mi.com/a/b?c=1#d',
        );
    });

    test('no toca una URL que ya está en un dominio de la app', () => {
        expect(moveToOrigins('https://cdn.mi.com/x', TWO)).toBe(
            'https://cdn.mi.com/x',
        );
    });

    test('sin dominios se queda como está', () => {
        expect(moveToOrigins('https://otra.com/x', [])).toBe(
            'https://otra.com/x',
        );
    });
});

describe('urlFromPathInput', () => {
    test.each([
        ['', 'https://mi.com/'],
        ['juego', 'https://mi.com/juego'],
        ['/juego', 'https://mi.com/juego'],
        ['?modo=1', 'https://mi.com/?modo=1'],
        // Una URL entera pegada en el campo de la ruta.
        ['https://mi.com/juego', 'https://mi.com/juego'],
        ['cdn.mi.com/juego', 'https://cdn.mi.com/juego'],
        ['https://otra.com/juego', 'https://otra.com/juego'],
    ])('%p → %p', (typed, expected) => {
        expect(urlFromPathInput(typed, 'https://mi.com', TWO)).toBe(expected);
    });

    test('un archivo con punto no es un dominio', () => {
        expect(urlFromPathInput('index.html', 'https://mi.com', TWO)).toBe(
            'https://mi.com/index.html',
        );
    });
});

test('withoutEmptyRows quita los huecos', () => {
    expect(withoutEmptyRows(['a', '', '  ', 'b'])).toEqual(['a', 'b']);
});
