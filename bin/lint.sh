#!/usr/bin/env bash
# Syntax check every PHP and JSON file, then run the smoke tests.
# Usage: bash bin/lint.sh   (from the plugin folder)
set -u
cd "$(dirname "$0")/.." || exit 1
fail=0
while IFS= read -r -d '' file; do
	out=$(php -l "$file" 2>&1) || { echo "$out"; fail=1; }
done < <(find . -name '*.php' -not -path './vendor/*' -not -path './.patch-backups/*' -print0)
while IFS= read -r -d '' file; do
	python3 -c "import json,sys; json.load(open(sys.argv[1]))" "$file" 2>/dev/null || { echo "Bad JSON: $file"; fail=1; }
done < <(find . -name '*.json' -not -path './vendor/*' -not -path './.patch-backups/*' -print0)
if [ -f tests/smoke.php ]; then
	php tests/smoke.php || fail=1
fi
if [ -f tests/ai-ready.php ]; then
	php tests/ai-ready.php || fail=1
fi
if [ -f tests/glossary-suggest.php ]; then
	php tests/glossary-suggest.php || fail=1
fi
[ "$fail" -eq 0 ] && echo "lint: OK" || echo "lint: FAILED"
exit "$fail"
