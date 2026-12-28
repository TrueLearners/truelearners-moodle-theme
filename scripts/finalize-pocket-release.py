from pathlib import Path
import hashlib,json,shutil
root=Path(__file__).resolve().parent.parent
out=root/'dist-pocket'
items=json.loads((out/'manifest.json').read_text())
items=[item for item in items if item['component'] not in {'theme_truelearners','repository_tlgithub'}]
for name,component in [('theme-truelearners-2026122800.zip','theme_truelearners'),('repository-tlgithub-2026122800.zip','repository_tlgithub')]:
    source=root/'dist'/name
    target=out/name
    shutil.copy2(source,target)
    items.append(dict(file=name,component=component,version='2026122800',sha256=hashlib.sha256(target.read_bytes()).hexdigest(),bytes=target.stat().st_size))
(out/'manifest.json').write_text(json.dumps(items,indent=2)+'\n')
(out/'sparks-manifest.json').write_text(json.dumps([item for item in items if item['component']!='meetings_app'],indent=2)+'\n')
