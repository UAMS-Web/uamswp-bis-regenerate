#!/usr/bin/env node
// Build the upload ZIP from the download keep-list in .gitattributes.
//
// The ZIP is `git archive` of a ref with the keep-list applied, so it holds exactly
// what a branch download holds: only what the plugin runs. Nothing is committed;
// the ZIP lands in build/ (ignored) and the release workflow attaches it to a
// GitHub release. The finished ZIP is then read back and every path in it is put
// through the same offending-path rules the download-archive check applies
// (.claude/skills/download-archive-check/check-download-archive.mjs, synced),
// so a ZIP that holds a file the plugin does not run fails the build.
//
// Usage: node scripts/build-zip.mjs [ref] [--version <version>]
//   ref        the commit-ish to archive (default HEAD)
//   --version  the version in the file name (default: the Version header of the main file).
//              It names the file and nothing more: no file inside the ZIP is edited or stamped.

import { execFileSync } from 'node:child_process';
import { mkdirSync, readFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

import { offendingPaths } from '../.claude/skills/download-archive-check/check-download-archive.mjs';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const slug = 'uamswp-bis-regenerate';

/**
 * The file paths in a ZIP, read from its central directory.
 *
 * @param {Buffer} zip
 * @returns {Array<string>}
 */
export function zipPaths(zip) {
  // The end-of-central-directory record is the last 22 bytes unless a comment follows it.
  let endRecord = -1;
  for (let i = zip.length - 22; i >= Math.max(0, zip.length - 22 - 65535); i--) {
    if (zip.readUInt32LE(i) === 0x06054b50) {
      endRecord = i;
      break;
    }
  }

  if (endRecord < 0) {
    throw new Error('Not a ZIP: no end-of-central-directory record');
  }

  const count = zip.readUInt16LE(endRecord + 10);
  let offset = zip.readUInt32LE(endRecord + 16);
  const paths = [];

  for (let n = 0; n < count; n++) {
    if (zip.readUInt32LE(offset) !== 0x02014b50) {
      throw new Error('Corrupt ZIP central directory');
    }

    const nameLength = zip.readUInt16LE(offset + 28);
    const extraLength = zip.readUInt16LE(offset + 30);
    const commentLength = zip.readUInt16LE(offset + 32);
    paths.push(zip.toString('utf8', offset + 46, offset + 46 + nameLength));
    offset += 46 + nameLength + extraLength + commentLength;
  }

  return paths;
}

function headerVersion() {
  const source = readFileSync(join(root, `${slug}.php`), 'utf8');
  const match = source.match(/^\s*\*\s*Version:\s*(\S+)/m);

  if (!match) {
    throw new Error(`No Version header in ${slug}.php`);
  }

  return match[1];
}

function main() {
  const args = process.argv.slice(2);
  const versionFlag = args.indexOf('--version');
  const version = versionFlag >= 0 ? args.splice(versionFlag, 2)[1] : null;
  const ref = args[0] ?? 'HEAD';
  const label = version ?? headerVersion();

  // The version becomes part of a file name, so a tag that is not a version is refused.
  if (!/^\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?$/.test(label)) {
    throw new Error(`"${label}" is not a version such as 1.2.3`);
  }

  const out = join(root, 'build');
  mkdirSync(out, { recursive: true });

  const file = join(out, `${slug}-${label}.zip`);

  execFileSync(
    'git',
    ['-C', root, 'archive', '--worktree-attributes', '--format=zip', `--prefix=${slug}/`, '-o', file, ref],
    { stdio: 'inherit' },
  );

  const prefix = `${slug}/`;
  const paths = zipPaths(readFileSync(file))
    .filter((path) => !path.endsWith('/'))
    .map((path) => (path.startsWith(prefix) ? path.slice(prefix.length) : path));
  console.log(`zip: ${paths.length} file(s)`);

  if (paths.length === 0) {
    throw new Error('The ZIP is empty; check the keep-list in .gitattributes');
  }

  const offending = offendingPaths(paths);
  for (const path of offending) console.log(`  not for the download: ${path}`);

  if (offending.length > 0) {
    throw new Error(`${offending.length} of ${paths.length} file(s) in the ZIP are not what the plugin runs; fix the keep-list in .gitattributes`);
  }

  console.log(`Built ${file}`);
}

try {
  main();
} catch (error) {
  console.error(`build-zip: ${error.message}`);
  process.exit(1);
}
