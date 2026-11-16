#!/bin/sh
# Build dist/sanctoria-companion-<version>.zip (excludes dev files).
set -e
cd "$(dirname "$0")"
VERSION=$(sed -n "s/^ \* Version: *//p" sanctoria-companion.php)
mkdir -p languages dist
if command -v wp >/dev/null 2>&1; then
	wp i18n make-pot . languages/sanctoria-companion.pot --slug=sanctoria-companion --domain=sanctoria-companion --exclude=tools,screens,dist --skip-audit >/dev/null
fi
rm -f "dist/sanctoria-companion-$VERSION.zip"
python3 - "$VERSION" << 'ENDPY'
import os, sys, zipfile
skip_dirs = {'.git', 'tools', 'screens', 'dist', 'node_modules', 'vendor', 'docs'}
skip_files = {'build.sh', 'phpcs.xml.dist', '.gitignore', '.pcpignore', 'README.md'}
out = 'dist/sanctoria-companion-%s.zip' % sys.argv[1]
with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as z:
    for root, dirs, files in os.walk('.'):
        dirs[:] = sorted(d for d in dirs if d not in skip_dirs and not (root == '.' and d.startswith('.')))
        for f in sorted(files):
            if root == '.' and f in skip_files:
                continue
            if f.startswith('.') and root == '.':
                continue
            p = os.path.join(root, f)
            z.write(p, os.path.join('sanctoria-companion', os.path.relpath(p, '.')))
print('Built', out)
ENDPY
