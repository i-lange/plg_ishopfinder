import fs from 'node:fs';
import archiver from 'archiver';
import pkg from './package.json' with { type: 'json' };

const filename = `tpl_itheme-${pkg.version}.zip`;
const output = fs.createWriteStream(filename);
const archive = archiver('zip', { zlib: { level: 9 } });

archive.pipe(output);

for (const dir of ['language', 'services', 'src']) {
  archive.directory(dir, dir);
}

for (const file of [
    'ishopfinder.xml',
    'README.md',
    'script.php',
]) {
  archive.file(file, { name: file });
}

await archive.finalize();

console.log('\n✅ Создан архив для установки! Файл: ' + filename);