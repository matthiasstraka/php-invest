const fs = require('fs');
const path = require('path');

const root = path.join(__dirname, '..');

const files = {
  'jquery/dist/jquery.min.js': 'public/npm/js/jquery.min.js',
  'datatables.net/js/jquery.dataTables.min.js': 'public/npm/js/datatables.min.js',
  'datatables.net-bs5/js/dataTables.bootstrap5.min.js': 'public/npm/js/dataTables.bootstrap5.min.js',
  'datatables.net-bs5/css/dataTables.bootstrap5.min.css': 'public/npm/css/dataTables.bootstrap5.min.css',
};

for (const [src, dest] of Object.entries(files)) {
  const from = path.join(root, 'node_modules', src);
  const to = path.join(root, dest);

  if (!fs.existsSync(from)) {
    throw new Error(`Source file not found: ${from}`);
  }

  fs.mkdirSync(path.dirname(to), { recursive: true });
  fs.rmSync(to, { force: true });
  fs.symlinkSync(path.relative(path.dirname(to), from), to);
  console.log(`Created link ${dest} -> ${src}`);
}
