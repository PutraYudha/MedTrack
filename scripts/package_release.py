#!/usr/bin/env python3
"""Create a source archive without Git data or private runtime files."""

from __future__ import annotations

import sys
import zipfile
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
EXCLUDED_PARTS = {".git", "dist", "__pycache__", ".pytest_cache"}


def include_path(path: Path) -> bool:
    relative = path.relative_to(ROOT)
    parts = relative.parts
    if any(part in EXCLUDED_PARTS for part in parts):
        return False
    if relative.name.startswith(".env") and relative.name != ".env.example":
        return False
    if parts[0] == "storage":
        return relative.name == ".gitkeep"
    return path.is_file() and not path.is_symlink()


def main() -> int:
    stamp = datetime.now(timezone.utc).strftime("%Y%m%d-%H%M%S")
    target = Path(sys.argv[1]).expanduser().resolve() if len(sys.argv) > 1 else ROOT / "dist" / f"medtrack-{stamp}.zip"
    if len(sys.argv) > 2:
        print("Usage: python3 scripts/package_release.py [output.zip]", file=sys.stderr)
        return 2
    if target.is_relative_to(ROOT / "public"):
        print("Output cannot be written inside the public web root.", file=sys.stderr)
        return 2
    if target.is_relative_to(ROOT) and not target.is_relative_to(ROOT / "dist"):
        print("Output inside the project must be placed in dist/.", file=sys.stderr)
        return 2
    if target.exists():
        print("Output already exists; choose a new path.", file=sys.stderr)
        return 2

    target.parent.mkdir(parents=True, exist_ok=True)
    try:
        with zipfile.ZipFile(target, "x", compression=zipfile.ZIP_DEFLATED, compresslevel=8) as archive:
            for path in sorted(ROOT.rglob("*")):
                if include_path(path):
                    archive.write(path, path.relative_to(ROOT).as_posix())
    except Exception:
        target.unlink(missing_ok=True)
        raise

    print(f"Release package created: {target}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
