import path from 'node:path';
import { existsSync, readFileSync } from 'node:fs';
import { filesIn, entry, readVersion } from './package-package.mjs';
export function runtimeEntries(root, development = false) {
  for (const required of ['Resources/Public/admin/veratag-admin-ui.js','Resources/Public/admin/veratag-admin-ui.css','src/php/Bootstrap/GeneratedBuildConfig.php']) {
    if (!existsSync(path.join(root,required))) throw new Error(`Missing runtime input: ${required}`);
  }
  const version = readVersion(root);
  const buildConfig = readFileSync(path.join(root,'src/php/Bootstrap/GeneratedBuildConfig.php'),'utf8');
  if (!buildConfig.includes(`public const RELEASE_VERSION = '${version}';`)) throw new Error('Generated runtime version does not match package.json.');
  const directories = ['Configuration','Migrations','Resources','src/php'];
  if (development) directories.push('development/mock-data');
  return [...directories.flatMap(dir=>filesIn(path.join(root,dir),dir)), ...['composer.json','LICENSE','TRADEMARKS.md','THIRD_PARTY_NOTICES.txt'].map(file=>entry(path.join(root,file),file))];
}
