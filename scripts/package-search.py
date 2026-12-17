from pathlib import Path
from tempfile import TemporaryDirectory
from zipfile import ZipFile, ZIP_DEFLATED
source = Path("plugins/local/trueagent")
version = next(line.split("=")[1].strip(" ;") for line in (source / "version.php").read_text().splitlines()
               if line.startswith("$plugin->version"))
Path("dist").mkdir(exist_ok=True)
target = Path("dist") / f"local-trueagent-{version}.zip"
files = [p for p in sorted(source.rglob("*")) if p.is_file() and
         not any(x.startswith(".") or x == "node_modules" for x in p.relative_to(source).parts)]
with ZipFile(target, "w", ZIP_DEFLATED) as archive:
    for file in files:
        archive.write(file, Path("trueagent") / file.relative_to(source))
with ZipFile(target) as archive, TemporaryDirectory() as temp:
    assert archive.testzip() is None
    archive.extractall(temp)
    assert all((Path(temp) / "trueagent" / f.relative_to(source)).read_bytes() == f.read_bytes() for f in files)
print(target)
