from pathlib import Path
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED
from tempfile import TemporaryDirectory
import re, hashlib, json, os
root=Path(__file__).resolve().parent.parent
output=Path(os.environ.get('TL_PACKAGE_OUTPUT',str(root/'dist')))
output.mkdir(parents=True,exist_ok=True)
packages=[('local',root/'plugins/local/tlentry'),('local',root/'plugins/local/teamdirectory'),('theme',root/'truelearners'),('local',root/'plugins/local/tlsparks'),('local',root/'plugins/local/tlaccounts'),('local',root/'plugins/local/tlreferrals'),('webservice',root/'plugins/webservice/trueagent'),('repository',root/'plugins/repository/tlgithub')]
manifest=[]
for kind,source in packages:
    version=re.search(r'\$plugin->version\s*=\s*(\d+)',(source/'version.php').read_text()).group(1)
    target=output/f'{kind}-{source.name}-{version}.zip'
    files=[p for p in sorted(source.rglob('*')) if p.is_file() and not any(x in {'node_modules','ui','tests','tools','.git'} or (x.startswith('.') and x!='.htaccess') for x in p.relative_to(source).parts) and p.name not in {'package-lock.json','package.json','tsconfig.json'}]
    assert files
    with ZipFile(target,'w',ZIP_DEFLATED) as archive:
        directories={Path(source.name)}
        for path in files:
            parent=Path(source.name)/path.relative_to(source).parent
            while parent!=Path('.'):
                directories.add(parent)
                parent=parent.parent
        for directory in sorted(directories):
            info=ZipInfo(directory.as_posix()+'/')
            info.external_attr=(0o40755<<16)|0x10
            archive.writestr(info,b'')
        for path in files:
            name=(Path(source.name)/path.relative_to(source)).as_posix()
            info=ZipInfo(name);info.external_attr=0o100644<<16
            archive.writestr(info,path.read_bytes(),compress_type=ZIP_DEFLATED)
    with ZipFile(target) as archive, TemporaryDirectory() as temp:
        assert archive.testzip() is None
        assert {n.split('/')[0] for n in archive.namelist()}=={source.name}
        archive.extractall(temp)
        for path in files: assert (Path(temp)/source.name/path.relative_to(source)).read_bytes()==path.read_bytes()
    manifest.append({'file':target.name,'component':kind+'_'+source.name,'version':version,'bytes':target.stat().st_size,'sha256':hashlib.sha256(target.read_bytes()).hexdigest()})
(output/'sparks-manifest.json').write_text(json.dumps(manifest,indent=2)+'\n')
print(json.dumps(manifest,indent=2))
