from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
import hashlib,json,shutil,re
root=Path(__file__).resolve().parent.parent
out=root/'dist-pocket';out.mkdir(exist_ok=True)
app=root/'meetings-app'
room=root/'plugins/mod/truelearnerszoom/room'
if room.exists():shutil.rmtree(room)
room.mkdir()
for name in ['index.php','api.php','bootstrap.php','.htaccess','ZOOM-SDK-LICENSE.md','21ST-LICENSE.txt']:
 shutil.copy2(app/name,room/name)
shutil.copytree(app/'assets',room/'assets')
items=[]
for component,source,top in [('local_tlpwa',root/'plugins/local/tlpwa','tlpwa'),('mod_truelearnerszoom',root/'plugins/mod/truelearnerszoom','truelearnerszoom'),('meetings_app',app,'meetings-app')]:
 version='2026122800';target=out/f'{component}-{version}.zip'
 with ZipFile(target,'w',ZIP_DEFLATED) as z:
  for directory in sorted({top+'/', *(top+'/'+p.relative_to(source).as_posix()+'/' for p in source.rglob('*') if p.is_dir() and not any(x in {'node_modules','src','tests','tools','.git'} for x in p.relative_to(source).parts))}):
   z.writestr(directory,b'')
  for p in sorted(source.rglob('*')):
   if not p.is_file() or any(x in {'node_modules','src','tests','tools','.git'} for x in p.relative_to(source).parts) or p.name in {'package.json','package-lock.json'}:continue
   z.write(p,top+'/'+p.relative_to(source).as_posix())
 with ZipFile(target) as z:
  assert z.testzip() is None
  assert {p.split('/')[0] for p in z.namelist()}=={top}
 items.append({'component':component,'version':version,'file':target.name,'sha256':hashlib.sha256(target.read_bytes()).hexdigest(),'bytes':target.stat().st_size})
(out/'manifest.json').write_text(json.dumps(items,indent=2)+'\n')
# Native Moodle ZIP validator consumes just the two actual plugins.
(out/'sparks-manifest.json').write_text(json.dumps([x for x in items if x['component']!='meetings_app'],indent=2)+'\n')
print(json.dumps(items,indent=2))
