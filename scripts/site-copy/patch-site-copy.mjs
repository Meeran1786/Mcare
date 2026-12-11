#!/usr/bin/env node
// Text-only fixes for the compiled marketing site (public/assets). The React
// source for the site is lost, so this swaps exact string literals in the
// bundle: no markup, class names or styles change.
//
// Usage: node scripts/site-copy/patch-site-copy.mjs [--check]
// Safe to run again: strings that are already replaced are skipped. Exits with
// an error if an original string is missing, so a new bundle is never patched
// halfway.
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const root = path.resolve(here, '../..');
const { bundle, strings, code } = JSON.parse(fs.readFileSync(path.join(here, 'replacements.json'), 'utf8'));
const file = path.join(root, 'public', bundle);
const checkOnly = process.argv.includes('--check');

let src = fs.readFileSync(file, 'utf8');
const pairs = [
  ...strings.map(([from, to]) => [JSON.stringify(from), JSON.stringify(to)]),
  ...code,
];

let changed = 0;
const problems = [];
for (const [from, to] of pairs) {
  const before = src.split(from).length - 1;
  if (before === 0) {
    if (!src.includes(to)) problems.push(`not found: ${from.slice(0, 80)}`);
    continue;
  }
  src = src.split(from).join(to);
  changed += before;
}

if (problems.length) {
  console.error(problems.join('\n'));
  process.exit(1);
}
if (checkOnly) {
  console.log(changed ? `${changed} strings still to replace` : 'bundle is up to date');
  process.exit(changed ? 1 : 0);
}
fs.writeFileSync(file, src);
console.log(`replaced ${changed} strings in ${bundle}`);
