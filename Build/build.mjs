/*
 * Compiles the TypeScript sources 1:1 into Resources/Public/JavaScript, without a bundler: lit and the TYPO3
 * modules are resolved at runtime through the import map of the TYPO3 backend.
 */
import { execFileSync } from 'node:child_process';
import { readdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const output = '../Resources/Public/JavaScript';
const header = `/*
 * This file is part of the package calien/notifications.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */
`;

rmSync(output, { recursive: true, force: true });
execFileSync('node_modules/.bin/tsc', ['--project', 'tsconfig.json'], { stdio: 'inherit' });

const addHeader = (directory) => {
  for (const entry of readdirSync(directory, { withFileTypes: true })) {
    const path = join(directory, entry.name);
    if (entry.isDirectory()) {
      addHeader(path);
    } else if (entry.name.endsWith('.js')) {
      writeFileSync(path, header + readFileSync(path, 'utf8'));
    }
  }
};
addHeader(output);
