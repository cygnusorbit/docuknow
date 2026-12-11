#!/usr/bin/env python3
"""Build the DocuKnow (core) release zip for WordPress.org: ~/Desktop/docuknow-plugin/docuknow-<version>.zip

Run after update_version.py:
    python3 scripts/build_zip.py

The zip holds one top folder, docuknow/, with the files not listed in .distignore
(dev folders, tests, patch backups, .wordpress-org assets, hidden files and backups never ship).
Override the output folder with DOCUKNOW_BUILD_DIR.
"""
import fnmatch
import os
import re
import sys
import zipfile
from pathlib import Path

root = Path(__file__).resolve().parent.parent
main = root / "docuknow.php"
if not main.exists():
    print("[ERROR] docuknow.php not found. Run this from the DocuKnow folder.")
    sys.exit(1)

m = re.search(r"\*\s*Version:\s*(\S+)", main.read_text(encoding="utf-8"), re.IGNORECASE)
if not m:
    print("[ERROR] No Version header found.")
    sys.exit(1)
version = m.group(1)

stable = re.search(r"^Stable tag:\s*(\S+)", (root / "readme.txt").read_text(encoding="utf-8"), re.MULTILINE)
if not stable or stable.group(1) != version:
    print(f"[ERROR] readme.txt Stable tag ({stable.group(1) if stable else 'missing'}) does not match the plugin Version ({version}).")
    sys.exit(1)

patterns = []
ignore = root / ".distignore"
if ignore.exists():
    for line in ignore.read_text(encoding="utf-8").splitlines():
        line = line.strip()
        if line and not line.startswith("#"):
            patterns.append(line.strip("/"))


def skipped(rel: Path) -> bool:
    """True when a path matches .distignore, is hidden, or is a backup/zip."""
    posix = rel.as_posix()
    for part in rel.parts:
        if part.startswith("."):
            return True
    if rel.suffix in (".zip", ".bak", ".orig", ".log") or rel.name.endswith("~"):
        return True
    for pat in patterns:
        if fnmatch.fnmatch(posix, pat) or fnmatch.fnmatch(rel.name, pat):
            return True
        if any(fnmatch.fnmatch(part, pat) for part in rel.parts):
            return True
    return False


out_dir = Path(os.environ.get("DOCUKNOW_BUILD_DIR") or Path.home() / "Desktop" / "docuknow-plugin")
out_dir.mkdir(parents=True, exist_ok=True)
out = out_dir / f"docuknow-{version}.zip"  # an existing zip is overwritten in place

count = 0
with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED) as z:
    for path in sorted(root.rglob("*")):
        rel = path.relative_to(root)
        if not path.is_file() or skipped(rel):
            continue
        z.write(path, f"docuknow/{rel.as_posix()}")
        count += 1

print(f"[OK] {out}  ({count} files, version {version})")
