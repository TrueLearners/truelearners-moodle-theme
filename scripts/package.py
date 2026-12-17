from pathlib import Path
import sys
from tempfile import TemporaryDirectory
from zipfile import ZIP_DEFLATED, ZipFile

out = Path(sys.argv[1] if len(sys.argv) > 1 else "dist")
out.mkdir(parents=True, exist_ok=True)
plugins = {
    "truelearners-theme": Path("truelearners"),
    "local-trueagent": Path("plugins/local/trueagent"),
    "aiprovider-trueagent": Path("plugins/ai/provider/trueagent"),
    "webservice-trueagent": Path("plugins/webservice/trueagent"),
    "local-brevomail": Path("plugins/local/brevomail"),
    "local-tlstudio": Path("plugins/local/tlstudio"),
}
for name, source in plugins.items():
    version = next(line.split("=")[1].strip(" ;") for line in
                   (source / "version.php").read_text().splitlines() if line.startswith("$plugin->version"))
    output = out / f"{name}-{version}.zip"
    files = [p for p in sorted(source.rglob("*")) if p.is_file()
             and not any((part.startswith(".") and part != ".htaccess") or part == "node_modules" for part in p.relative_to(source).parts)]
    with ZipFile(output, "w", ZIP_DEFLATED) as archive:
        for item in files:
            archive.write(item, Path(source.name) / item.relative_to(source))
    with ZipFile(output) as archive, TemporaryDirectory() as temp:
        assert archive.testzip() is None
        assert {path.split("/")[0] for path in archive.namelist()} == {source.name}
        archive.extractall(temp)
        assert all((Path(temp) / source.name / item.relative_to(source)).read_bytes() == item.read_bytes()
                   for item in files)
    print(output)
