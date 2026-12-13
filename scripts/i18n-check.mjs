// Preverjanje prevodov: zbere ključe iz kode (t, lt, plural v TS/TSX; __, trans, Lang::get|string v PHP;
// oznake iz config/modules.php) in izpiše, kateri manjkajo v lang/{en,de,it,hr}.json ali so odveč.
// Uporaba: npm run i18n:check  (z --unused izpiše tudi ključe, ki jih koda ne uporablja več)
import fs from 'node:fs';
import path from 'node:path';
import ts from 'typescript';

const root = path.resolve(import.meta.dirname, '..');
const langs = ['en', 'de', 'it', 'hr'];
const plurals = { en: 2, de: 2, it: 2, hr: 3 };
const skipDirs = [
    'ui',
    'actions',
    'routes',
    'wayfinder',
    'node_modules',
    'vendor',
];

const keys = new Map();
const add = (key, where) => keys.has(key) || keys.set(key, where);

function walk(dir, ext, out = []) {
    for (const e of fs.readdirSync(dir, { withFileTypes: true })) {
        const p = path.join(dir, e.name);
        if (e.isDirectory()) {
            if (!skipDirs.includes(e.name)) walk(p, ext, out);
        } else if (ext.some((x) => p.endsWith(x))) {
            out.push(p);
        }
    }

    return out;
}

for (const file of walk(path.join(root, 'resources/js'), ['.ts', '.tsx'])) {
    const sf = ts.createSourceFile(
        file,
        fs.readFileSync(file, 'utf8'),
        ts.ScriptTarget.Latest,
        true,
        ts.ScriptKind.TSX,
    );
    const visit = (n) => {
        if (ts.isCallExpression(n) && ts.isIdentifier(n.expression)) {
            const name = n.expression.text;
            const arg = ['t', 'lt'].includes(name)
                ? n.arguments[0]
                : ['plural', 'pluralForm'].includes(name)
                  ? n.arguments[1]
                  : null;
            if (
                arg &&
                (ts.isStringLiteral(arg) ||
                    ts.isNoSubstitutionTemplateLiteral(arg))
            )
                add(arg.text, path.relative(root, file));
        }
        ts.forEachChild(n, visit);
    };
    visit(sf);
}

const phpFiles = ['app', 'config', 'resources/views', 'routes'].flatMap((d) =>
    walk(path.join(root, d), ['.php']),
);
const re =
    /(?:__|trans_choice|trans|Lang::get|Lang::string)\(\s*(['"])((?:\\.|(?!\1).)*)\1/gs;
for (const file of phpFiles) {
    for (const m of fs.readFileSync(file, 'utf8').matchAll(re)) {
        const key =
            m[1] === "'"
                ? m[2].replace(/\\'/g, "'").replace(/\\\\/g, '\\')
                : m[2].replace(/\\"/g, '"');
        if (!/^[a-z_]+\.[a-z_.]+$/.test(key))
            add(key, path.relative(root, file)); // brez ključev skupin (validation.required)
    }
}

const modules = fs.readFileSync(path.join(root, 'config/modules.php'), 'utf8');
for (const m of modules.matchAll(/'label' => '([^']+)'/g))
    add(m[1], 'config/modules.php');
const actions = modules.match(/'action_labels' => \[([\s\S]*?)\]/);
if (actions)
    for (const m of actions[1].matchAll(/=> '([^']+)'/g))
        add(m[1], 'config/modules.php');

// Angleški ključi ogrodja (e-pošta, strani z napakami) so v sl.json in niso slovenski izvirnik.
const framework = new Set(
    Object.keys(
        JSON.parse(fs.readFileSync(path.join(root, 'lang/sl.json'), 'utf8')),
    ),
);
const placeholders = (s) =>
    [...new Set(s.match(/:[a-z_]+/gi) ?? [])]
        .sort((a, b) => a.localeCompare(b))
        .join(',');

let problems = 0;
for (const lang of langs) {
    const messages = JSON.parse(
        fs.readFileSync(path.join(root, `lang/${lang}.json`), 'utf8'),
    );
    for (const [key, where] of keys) {
        const value = messages[key];
        if (value === undefined) {
            console.log(`[${lang}] manjka: ${JSON.stringify(key)}  (${where})`);
            problems++;
            continue;
        }
        if (placeholders(value) !== placeholders(key)) {
            console.log(
                `[${lang}] spremenljivke se ne ujemajo: ${JSON.stringify(key)} => ${JSON.stringify(value)}`,
            );
            problems++;
        }
        if (key.includes('|') && value.split('|').length !== plurals[lang]) {
            console.log(
                `[${lang}] napačno število množinskih oblik (${plurals[lang]}): ${JSON.stringify(value)}`,
            );
            problems++;
        }
    }
    if (process.argv.includes('--unused')) {
        for (const key of Object.keys(messages)) {
            if (!keys.has(key) && !framework.has(key))
                console.log(`[${lang}] neuporabljen: ${JSON.stringify(key)}`);
        }
    }
}

console.log(`${keys.size} ključev, težav: ${problems}`);
process.exitCode = problems > 0 ? 1 : 0;
