import { readdirSync, readFileSync } from 'node:fs';
import { resolve, relative } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));
const tokenPath = 'resources/css/tokens.css';
const tokens = new Set(
    [
        ...readFileSync(resolve(root, tokenPath), 'utf8').matchAll(
            /(--[\w-]+)\s*:/g,
        ),
    ].map((match) => match[1]),
);
const palette =
    'slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose|white|black';
const namedColors =
    'aliceblue|antiquewhite|aqua|aquamarine|azure|beige|bisque|black|blanchedalmond|blue|blueviolet|brown|burlywood|cadetblue|chartreuse|chocolate|coral|cornflowerblue|cornsilk|crimson|cyan|darkblue|darkcyan|darkgoldenrod|darkgray|darkgrey|darkgreen|darkkhaki|darkmagenta|darkolivegreen|darkorange|darkorchid|darkred|darksalmon|darkseagreen|darkslateblue|darkslategray|darkslategrey|darkturquoise|darkviolet|deeppink|deepskyblue|dimgray|dimgrey|dodgerblue|firebrick|floralwhite|forestgreen|fuchsia|gainsboro|ghostwhite|gold|goldenrod|gray|grey|green|greenyellow|honeydew|hotpink|indianred|indigo|ivory|khaki|lavender|lavenderblush|lawngreen|lemonchiffon|lightblue|lightcoral|lightcyan|lightgoldenrodyellow|lightgray|lightgrey|lightgreen|lightpink|lightsalmon|lightseagreen|lightskyblue|lightslategray|lightslategrey|lightsteelblue|lightyellow|lime|limegreen|linen|magenta|maroon|mediumaquamarine|mediumblue|mediumorchid|mediumpurple|mediumseagreen|mediumslateblue|mediumspringgreen|mediumturquoise|mediumvioletred|midnightblue|mintcream|mistyrose|moccasin|navajowhite|navy|oldlace|olive|olivedrab|orange|orangered|orchid|palegoldenrod|palegreen|paleturquoise|palevioletred|papayawhip|peachpuff|peru|pink|plum|powderblue|purple|rebeccapurple|red|rosybrown|royalblue|saddlebrown|salmon|sandybrown|seagreen|seashell|sienna|silver|skyblue|slateblue|slategray|slategrey|snow|springgreen|steelblue|tan|teal|thistle|tomato|turquoise|violet|wheat|white|whitesmoke|yellow|yellowgreen';

export function checkSource(source, path = '') {
    if (path === tokenPath) return [];
    const text = source.replace(
        /\/\*[\s\S]*?\*\/|<!--[\s\S]*?-->/g,
        (comment) => comment.replace(/[^\n]/g, ' '),
    );
    const rules = [
        [
            'literal color',
            /#[\da-f]{3,8}\b|\b(?:rgba?|hsla?|hwb|lab|lch|oklab|oklch|color|light-dark)\s*\(/gi,
        ],
        [
            'palette utility',
            new RegExp(
                `\\b(?:bg|text|border|ring|outline|fill|stroke|from|via|to|divide|decoration|shadow|accent|caret)-(?:${palette})(?:-\\d{2,3})?\\b`,
                'g',
            ),
        ],
        [
            'named color',
            new RegExp(
                `(?:[:=]\\s*['"\x60]?|\\b(?:solid|dashed|dotted)\\s+|(?:bg|text|fill|stroke)-\\[)(?:${namedColors})(?=[;'"\x60\\s}\\]])`,
                'gi',
            ),
        ],
        ['local palette access', /var\(\s*--palette-[\w-]+/g],
    ];
    const errors = [];
    const report = (index, reason, value) =>
        errors.push({
            line: text.slice(0, index).split('\n').length,
            reason,
            value,
        });
    for (const [reason, pattern] of rules) {
        for (const match of text.matchAll(pattern))
            report(match.index, reason, match[0]);
    }
    for (const match of text.matchAll(
        /['"]?(--[\w-]+)['"]?\s*[:=]|setProperty\(\s*['"](--[\w-]+)['"]/g,
    )) {
        const variable = match[1] ?? match[2];
        const sidebarLayoutToken =
            [
                'resources/js/components/ui/sidebar/Sidebar.vue',
                'resources/js/components/ui/sidebar/SidebarProvider.vue',
            ].includes(path) && /^--sidebar-width(?:-icon)?$/.test(variable);
        if (!sidebarLayoutToken && tokens.has(variable))
            report(match.index, 'global token override', match[0]);
    }
    // Token-backed aliases are allowed only at the third-party toast boundary.
    for (const match of text.matchAll(/(--[\w-]+)\s*:\s*var\(\s*(--[\w-]+)/g)) {
        if (
            tokens.has(match[2]) &&
            !tokens.has(match[1]) &&
            !(
                path === 'resources/js/components/ui/sonner/Sonner.vue' &&
                /^--(?:toast|normal)-/.test(match[1])
            )
        ) {
            report(match.index, 'local color alias', match[0]);
        }
    }
    return errors;
}

function scan(directory) {
    return readdirSync(directory, { withFileTypes: true }).flatMap((entry) => {
        const path = resolve(directory, entry.name);
        if (entry.isDirectory()) return scan(path);
        if (!/\.(css|scss|vue|[cm]?[jt]sx?|php|svg)$/.test(entry.name))
            return [];
        const name = relative(root, path);
        return checkSource(readFileSync(path, 'utf8'), name).map(
            (error) => `${name}:${error.line}: ${error.reason}: ${error.value}`,
        );
    });
}

if (
    process.argv[1] &&
    resolve(process.argv[1]) === fileURLToPath(import.meta.url)
) {
    const errors = scan(resolve(root, 'resources'));
    if (errors.length) {
        console.error(errors.join('\n'));
        console.error(
            `\nDefine colors in ${tokenPath} and consume semantic tokens.`,
        );
        process.exitCode = 1;
    } else {
        console.log(
            'Color tokens: all application consumers use global tokens.',
        );
    }
}
