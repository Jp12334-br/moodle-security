"""Build source archives from an allowlist, with no local configuration or data."""
import argparse
from io import BytesIO
from pathlib import Path
import re
import tomllib
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo


ROOT = Path(__file__).resolve().parents[1]
PLUGIN = ROOT / "plugins/question/bank/assessmentimporter"
ENGINE = ROOT / "services/assessment-engine"
DOCS = ("README.md", "CHANGELOG.md", "CONTRIBUTING.md", "SECURITY.md", "LICENSE")


def package(destination, base, top, files):
    buffer = BytesIO()
    with ZipFile(buffer, "w") as archive:
        for path in sorted(files):
            if not path.is_file() or path.is_symlink() or not path.resolve().is_relative_to(base.resolve()):
                raise ValueError("Missing or unexpected release file: " + path.name)
            name = f"{top}/{path.relative_to(base).as_posix()}"
            info = ZipInfo(name, (2026, 12, 1, 0, 0, 0))
            archive.writestr(info, path.read_bytes(), compress_type=ZIP_DEFLATED)
    with ZipFile(buffer) as archive:
        if archive.testzip() is not None:
            raise ValueError(f"Invalid ZIP: {destination}")
    handle = destination.open("xb")
    try:
        with handle:
            handle.write(buffer.getbuffer())
    except OSError:
        destination.unlink(missing_ok=True)
        raise


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("output", type=Path)
    out = parser.parse_args().output
    out.mkdir(parents=True, exist_ok=True)
    manifest = (PLUGIN / "version.php").read_text(encoding="utf-8")
    release = re.search(r"\$plugin->release\s*=\s*'([0-9]+\.[0-9]+\.[0-9]+)'", manifest)
    if not release:
        raise ValueError("Missing plugin release in version.php")
    engine_version = tomllib.loads((ENGINE / "pyproject.toml").read_text(encoding="utf-8"))["project"]["version"]
    package(out / f"moodle-qbank_assessmentimporter-{release[1]}.zip", PLUGIN, "assessmentimporter", [
        *(PLUGIN / name for name in DOCS),
        *PLUGIN.glob("*.php"),
        *(path for folder in ("classes", "db", "lang", "tests") for path in (PLUGIN / folder).rglob("*.php")),
        *(PLUGIN / "templates").glob("*.mustache"),
    ])
    package(out / f"assessment-engine-{engine_version}.zip", ENGINE, "assessment-engine", [
        *(ENGINE / name for name in DOCS + ("THIRD_PARTY.md", "pyproject.toml", "Dockerfile", ".dockerignore")),
        *(ENGINE / "app").glob("*.py"), *(ENGINE / "tests").glob("test_*.py"),
        *(ENGINE / "tests/fixtures").glob("*.txt"), *(ENGINE / "tests/fixtures").glob("*.json"),
    ])


if __name__ == "__main__":
    main()
