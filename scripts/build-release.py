#!/usr/bin/env python3
"""Build a WordPress-installable Newsly ZIP and validate release versions."""
import re
import sys
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED

root = Path(__file__).resolve().parent.parent
src = root / "src"
if len(sys.argv) != 2 or not re.fullmatch(r"v[0-9]+\.[0-9]+\.[0-9]+", sys.argv[1]):
    sys.exit("Usage: python3 scripts/build-release.py v2.2.1")
version = sys.argv[1][1:]
php = (src / "newsly.php").read_text(encoding="utf-8")
readme = (src / "readme.txt").read_text(encoding="utf-8")
checks = [re.search(r"^\s*\* Version:\s*(\S+)", php, re.M),
          re.search(r"const VERSION\s*=\s*'([^']+)'", php),
          re.search(r"^Stable tag:\s*(\S+)", readme, re.M)]
if any(not match or match.group(1) != version for match in checks):
    sys.exit("Release tag must match plugin header, VERSION constant and readme Stable tag")
files = [src / "newsly.php", src / "readme.txt"]
for folder in ("assets", "includes"):
    files.extend(p for p in (src / folder).rglob("*") if p.is_file() and not any(part.startswith(".") for part in p.relative_to(src).parts))
output = root / "build" / f"newsly-{version}.zip"
output.parent.mkdir(exist_ok=True)
with ZipFile(output, "w", ZIP_DEFLATED) as archive:
    for path in sorted(files):
        archive.write(path, "newsly/" + path.relative_to(src).as_posix())
    archive.write(root / "LICENSE", "newsly/LICENSE")
with ZipFile(output) as archive:
    assert archive.testzip() is None
    assert "newsly/newsly.php" in archive.namelist()
    assert all(name.startswith("newsly/") for name in archive.namelist())
print(output)
