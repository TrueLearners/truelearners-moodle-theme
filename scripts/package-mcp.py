from pathlib import Path
from tempfile import TemporaryDirectory
from zipfile import ZipFile, ZIP_DEFLATED
source = Path("plugins/webservice/trueagent")
version = next(line.split("=")[1].strip(" ;") for line in (source / "version.php").read_text().splitlines()
               if line.startswith("$plugin->version"))
import os
output = Path(os.environ.get("TL_PACKAGE_OUTPUT", "dist"))
output.mkdir(parents=True, exist_ok=True)
target = output / f"webservice-trueagent-{version}.zip"
files = [p for p in sorted(source.rglob("*")) if p.is_file() and
         not any((x.startswith(".") and x != ".htaccess") or x == "node_modules" for x in p.relative_to(source).parts)]
with ZipFile(target, "w", ZIP_DEFLATED) as archive:
    for file in files:
        from zipfile import ZipInfo
        info = ZipInfo((Path("trueagent") / file.relative_to(source)).as_posix())
        info.external_attr = 0o100644 << 16
        archive.writestr(info, file.read_bytes(), compress_type=ZIP_DEFLATED)
with ZipFile(target) as archive, TemporaryDirectory() as temp:
    assert archive.testzip() is None
    archive.extractall(temp)
    assert all((Path(temp) / "trueagent" / f.relative_to(source)).read_bytes() == f.read_bytes() for f in files)
print(target)
