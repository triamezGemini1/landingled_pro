import { execSync } from 'node:child_process';
import { copyFileSync, mkdirSync, existsSync, readFileSync, writeFileSync, unlinkSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const cssDir = join(root, 'assets', 'css');
const fontsDir = join(root, 'assets', 'fonts', 'inter');
const jsDir = join(root, 'assets', 'js');
const cssOut = join(cssDir, 'landing.css');
const cssTemp = join(cssDir, '.landing-build.css');

mkdirSync(fontsDir, { recursive: true });
mkdirSync(jsDir, { recursive: true });

const interWoff2 = join(
  root,
  'node_modules',
  '@fontsource-variable',
  'inter',
  'files',
  'inter-latin-wght-normal.woff2'
);
const lucideSrc = join(root, 'node_modules', 'lucide', 'dist', 'umd', 'lucide.min.js');

if (!existsSync(interWoff2)) {
  console.error('Falta la fuente Inter. Ejecute: npm install');
  process.exit(1);
}
if (!existsSync(lucideSrc)) {
  console.error('Falta lucide. Ejecute: npm install');
  process.exit(1);
}

copyFileSync(interWoff2, join(fontsDir, 'inter-latin-wght-normal.woff2'));
copyFileSync(lucideSrc, join(jsDir, 'lucide.min.js'));

const input = readFileSync(join(cssDir, 'landing-input.css'), 'utf8');
const common = readFileSync(join(cssDir, 'landing-common.css'), 'utf8');
writeFileSync(cssTemp, input + '\n' + common);

try {
  execSync(`npx tailwindcss -i "${cssTemp}" -o "${cssOut}" --minify`, {
    cwd: root,
    stdio: 'inherit',
  });
} finally {
  if (existsSync(cssTemp)) {
    unlinkSync(cssTemp);
  }
}

console.log('\nLanding assets listos:');
console.log('  assets/css/landing.css');
console.log('  assets/js/lucide.min.js');
console.log('  assets/fonts/inter/inter-latin-wght-normal.woff2');
