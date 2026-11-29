"""Record Blade guard context for literal route references (manual review, not a proof)."""
import re,csv,json
from pathlib import Path
ROOT=Path(__file__).resolve().parents[1];OUT=ROOT/'docs/audits/permissions-2026-11-29'
routes={r['name']:r for r in json.loads((OUT/'routes.json').read_text()) if r['name']}
rows=[]
pattern=re.compile(r'@(if|elseif|else|endif|canany|endcanany|cannot|endcannot|can|endcan)\b|\broute\(\s*[\'\"]([^\'\"]+)[\'\"]')
def condition(s,pos):
 while pos<len(s) and s[pos].isspace():pos+=1
 if pos>=len(s) or s[pos]!='(':return ''
 start=pos;depth=0;quote=None;escaped=False
 for i in range(pos,len(s)):
  ch=s[i]
  if quote:
   if escaped:escaped=False
   elif ch=='\\':escaped=True
   elif ch==quote:quote=None
  elif ch in "\"'":quote=ch
  elif ch=='(':depth+=1
  elif ch==')':
   depth-=1
   if depth==0:return s[start:i+1].replace('\n',' ')
 return '(unparsed)'
for p in (ROOT/'resources/views').rglob('*.blade.php'):
 s=p.read_text();s=re.sub(r'\{\{--.*?--\}\}|<!--.*?-->',lambda m:'\n'*m[0].count('\n'),s,flags=re.S)
 stack=[]
 for m in pattern.finditer(s):
  directive=m[1]
  if directive:
   if directive in ['if','can','canany','cannot']:stack.append('@'+directive+condition(s,m.end()))
   elif directive.startswith('end'):
    if stack:stack.pop()
   elif directive in ['elseif','else']:
    if stack:stack[-1]='@'+directive+condition(s,m.end())
  else:
   name=m[2];r=routes.get(name)
   rows.append({'file':str(p.relative_to(ROOT)),'line':s[:m.start()].count('\n')+1,'route':name,'local_blade_conditions':' AND '.join(stack),'route_exists':bool(r),'backend_permission_middleware':' AND '.join(x for x in r['middleware'] if 'PermissionMiddleware:' in x) if r else '', 'context':'active modular menu' if 'layouts/menu/modular/' in str(p) else 'legacy menu' if 'layouts/menu/' in str(p) else 'view/action reference'})
with (OUT/'ui-permission-context.csv').open('w') as f:
 w=csv.DictWriter(f,fieldnames=list(rows[0]));w.writeheader();w.writerows(rows)
print('UI references:',len(rows),'including menu:',sum('menu' in r['context'] for r in rows))
