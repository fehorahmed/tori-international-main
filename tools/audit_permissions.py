"""Static permission inventory; candidates require manual access-control review."""
import csv,json,re
from pathlib import Path
from collections import Counter,defaultdict
ROOT=Path(__file__).resolve().parents[1]
OUT=ROOT/'docs/audits/permissions-2026-11-29'
routes=json.loads((OUT/'routes.json').read_text());db=json.loads((OUT/'database.json').read_text())
names={p['name'] for p in db['permissions']}; refs=defaultdict(list)
def permissions(s):
    result=[]
    for m in re.finditer(r"(?:->(?:can|cannot|hasPermissionTo|checkPermissionTo)|@(?:can|cannot|permission))\s*\(\s*(['\"])([^'\"]+)\1",s):result.append((m[2],m.start()))
    for m in re.finditer(r"(?:['\"])permission:([^'\"]+)",s):
        for x in m[1].split(',')[0].split('|'):result.append((x,m.start()))
    for m in re.finditer(r"(?:@canany|->hasAnyPermission|->hasAllPermissions)\s*\(\s*\[([^\]]+)\]",s):
        for x in re.findall(r"['\"]([^'\"]+)['\"]",m[1]):result.append((x,m.start()))
    return result
files=[]
for folder in ['app','routes','resources/views']:
    files.extend((ROOT/folder).rglob('*.php'))
for p in files:
    s=p.read_text(errors='replace')
    # Ignore comments for reference inventory; preserve newlines for source locations.
    s=re.sub(r'\{\{--.*?--\}\}|/\*.*?\*/',lambda m:'\n'*m[0].count('\n'),s,flags=re.S)
    s=re.sub(r'(?m)^\s*//[^\n]*','',s)
    for name,pos in permissions(s):refs[name].append(f'{p.relative_to(ROOT)}:{s[:pos].count(chr(10))+1}')
rows=[]
for r in routes:
    if not r['uri'].startswith('admin/'):continue
    mid=r['middleware'];perm=[m.split('PermissionMiddleware:',1)[1] for m in mid if 'PermissionMiddleware:' in m]
    action=r['action'];body='';source='';method=''
    if '@' in action and action.startswith('App\\'):
        cls,method=action.split('@',1);p=ROOT/(cls.replace('App\\','app/',1).replace('\\','/')+'.php')
        if p.exists():
            text=p.read_text();m=re.search(r'\b(?:public|protected|private)\s+function\s+'+re.escape(method)+r'\s*\(',text,re.I)
            if m:
                following=re.search(r'\b(?:public|protected|private)\s+function\s+',text[m.end():]);end=m.end()+following.start() if following else len(text)
                body=text[m.start():end];source=f'{p.relative_to(ROOT)}:{text[:m.start()].count(chr(10))+1}'
    # Include class-local guard helpers (e.g. admin(), authorizeEdit()).
    helper_bodies=[]
    if body and p.exists():
        for helper in set(re.findall(r'\$this->(\w+)\(',body)):
            hm=re.search(r'\b(?:public|protected|private)\s+function\s+'+re.escape(helper)+r'\s*\(',text)
            if hm:
                following=re.search(r'\b(?:public|protected|private)\s+function\s+',text[hm.end():])
                he=hm.end()+following.start() if following else len(text)
                helper_bodies.append(text[hm.start():he])
    body='\n'.join([body]+helper_bodies)
    checks=sorted({n for n,_ in permissions(body)})
    rolecheck=bool(re.search(r"(?:->role\b|->hasRole\(|abort_unless\([^\n]*Admin)",body))
    immutable=bool(re.search(r'function\s+\w+\([^)]*\)\s*\{\s*abort\(403\)',body))
    mutating=bool(set(r['method'].split('|'))&{'POST','PUT','PATCH','DELETE'})
    hasfine=any(x.endswith(('_create','_edit','_delete','_approve','_publish','_manage')) for x in perm+checks)
    dynamiccheck=bool(re.search(r'(?:hasPermissionTo|authorize|Gate::|can)\s*\(\s*\$',body))
    status='permission middleware' if perm else 'controller checks (review)' if checks or rolecheck or dynamiccheck else 'no explicit permission found (review)'
    if not source and '@' in action and action.startswith('App\\'):status='controller method unresolved (review)'
    if immutable:status='disabled by unconditional 403'
    rows.append(dict(method=r['method'],uri=r['uri'],route=r['name'],action=action,permissions=' & '.join(perm),controller_permission_references=' | '.join(checks),controller_role_check=rolecheck,dynamic_permission_check=dynamiccheck,mutating=mutating,action_specific_permission_detected=hasfine,status=status,source=source))
with (OUT/'route-permission-matrix.csv').open('w') as f:
 w=csv.DictWriter(f,fieldnames=list(rows[0]));w.writeheader();w.writerows(rows)
missing={n:locations for n,locations in sorted(refs.items()) if n not in names}
route_missing=defaultdict(list)
for r in rows:
 for part in r['permissions'].split(' & '):
  for name in part.split(',')[0].split('|'):
   if name and name not in names:route_missing[name].append(r['route'])
menus=[]
for p in (ROOT/'resources/views/layouts/menu').rglob('*.blade.php'):
 s=p.read_text()
 for m in re.finditer(r"\broute\(\s*['\"]([^'\"]+)['\"]",s):
  name=m[1];match=next((r for r in rows if r['route']==name),None)
  menus.append(dict(file=str(p.relative_to(ROOT)),line=s[:m.start()].count('\n')+1,route=name,route_exists=match is not None,backend_permissions=match['permissions'] if match else '',backend_status=match['status'] if match else 'unresolved'))
with (OUT/'menu-route-matrix.csv').open('w') as f:
 w=csv.DictWriter(f,fieldnames=list(menus[0]));w.writeheader();w.writerows(menus)
summary=dict(total_routes=len(routes),admin_routes=len(rows),database_permissions=len(names),roles=len(db['roles']),literal_permission_names_referenced=len(refs),missing_permission_references=missing,missing_route_permissions=dict(route_missing),unreferenced_database_permissions=sorted(names-set(refs)),menu_links=len(menus),unresolved_menu_routes=[m for m in menus if not m['route_exists']],route_statuses=dict(Counter(r['status'] for r in rows)),mutation_routes=sum(r['mutating'] for r in rows),mutation_no_explicit_permission=sum(r['mutating'] and r['status'].startswith('no explicit') for r in rows),direct_assignments=db['direct_assignment_count'],role_assignments=db['role_assignment_count'])
(OUT/'summary.json').write_text(json.dumps(summary,indent=2))
print(json.dumps({k:v for k,v in summary.items() if k not in ['missing_permission_references','missing_route_permissions','unreferenced_database_permissions','unresolved_menu_routes']},indent=2))
print('MISSING PERMISSIONS:',json.dumps(missing,indent=2));print('MISSING ROUTE PERMISSIONS:',dict(route_missing));print('UNRESOLVED MENUS:',summary['unresolved_menu_routes'])
