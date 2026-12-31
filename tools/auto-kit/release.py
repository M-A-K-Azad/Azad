#!/usr/bin/env python3
"""Prepares a release of plugins made with build.py.

    python3 tools/auto-kit/release.py OUT slug [slug ...]

Zips the plugins, adds them to WBW License Manager and docs/README.md, raises the versions of the two site tools,
and writes OUT/lm.zip and OUT/pf.zip. Stops when the live website has a newer or a different file than dist/.
Run it once for each release, after merging the branch that published last.
"""
import concurrent.futures as cf, json, pathlib, re, shutil, subprocess, sys, urllib.request
R = pathlib.Path(__file__).resolve().parent.parent.parent
OUT = pathlib.Path(sys.argv[1]).resolve(); NEW = sys.argv[2:]
LM, PF = R / 'site-tools/wbw-license-manager', R / 'site-tools/wbw-product-files'
OUT.mkdir(parents=True)
sub = lambda *a, **k: subprocess.run(a, check=True, **k)

def live(z):
    r = subprocess.run(['curl', '-sS', '-m', '60', '--retry', '3', '-o', str(OUT / 'x' / z.name), '-w', '%{http_code}', 'https://webbuilderwordpress.com/downloads/' + z.name], capture_output=True, text=True)
    same = r.stdout == '200' and (OUT / 'x' / z.name).read_bytes() == z.read_bytes()
    return z.name, r.stdout, same
(OUT / 'x').mkdir()
old = [z for z in sorted((R / 'dist').glob('*.zip')) if z.stem not in NEW]
with cf.ThreadPoolExecutor(8) as ex:
    res = list(ex.map(live, old))
bad = [x for x in res if not x[2]]
print('live downloads the same:', len(res) - len(bad), 'of', len(res), bad)
if bad:
    sys.exit('Stopped: compare these first.')

# Products that the live key form offers but this branch does not know: another branch published them.
page = subprocess.run(['curl', '-sSL', '-m', '60', '--retry', '3', 'https://webbuilderwordpress.com/get-license-key/?r=%d' % __import__('time').time()], capture_output=True, text=True, check=True).stdout
offered = set(re.findall(r'(?:value|data-slug|data-value)="(wbw-[a-z0-9-]+)"', page))
known = (LM / 'includes/class-wbwlm-store.php').read_text()
missing = sorted(x for x in offered if "'%s'" % x not in known)
print('products in the live key form:', len(offered), '| unknown here:', missing)
if missing or len(offered) < 40:
    sys.exit('Stopped: merge the branch that published last first.')

main = LM / 'wbw-license-manager.php'; store = LM / 'includes/class-wbwlm-store.php'; pfm = PF / 'wbw-product-files.php'; doc = R / 'docs/README.md'
s = store.read_text(); d = doc.read_text()
for slug in NEW:
    c = json.loads((R / 'tools/auto-kit/plugins' / slug / 'conf.json').read_text())
    if "'%s'" % slug not in s:
        # After the last plugin of its category, or of the car plugins when it is the first one.
        cat = c.get('category', 'automotive')
        rows = {k: list(re.finditer(r"\t\t\t'[a-z0-9-]+' => array\( '[^\n]+'%s' \),\n" % k, s)) for k in (cat, 'automotive')}
        last = (rows[cat] or rows['automotive'])[-1]
        s = s[:last.end()] + "\t\t\t'%s' => array( '%s Plugin', 'plugin', '/%s-plugin/', '%s' ),\n" % (slug, c['name'], slug, cat) + s[last.end():]
    row = '| %s | %s | `plugins/%s/` | `dist/%s.zip` | /%s-plugin/ |\n' % (c['name'], c.get('version', '1.0.0'), slug, slug, slug)
    if row not in d:
        rows = list(re.finditer(r"\| WBW [^\n]+-plugin/ \|\n", d))
        at = [m for m in rows if any('plugins/%s/' % p in m[0] for p in ['wbw-vehicle-comparison-tool'] + [x.name for x in (R / 'tools/auto-kit/plugins').iterdir()])][-1]
        d = d[:at.end()] + row + d[at.end():]
    z = R / 'dist' / (slug + '.zip')
    z.unlink(missing_ok=True)
    sub('zip', '-qrX', str(z), slug, cwd=R / 'plugins')
db = int(re.search(r"DB_VERSION = '(\d+)'", s)[1])
s = s.replace("DB_VERSION = '%d'" % db, "DB_VERSION = '%d'" % (db + 1))
store.write_text(s)
def bump(p):
    t = p.read_text(); v = re.search(r'\* Version:\s+([\d.]+)', t)[1]; n = v.rsplit('.', 1); n = n[0] + '.' + str(int(n[1]) + 1)
    p.write_text(t.replace(v, n)); return n
lv, pv = bump(main), bump(pfm)
for slug in NEW:
    # The restaurant plan in docs/README.md is a list with a box for each plugin.
    name = json.loads((R / 'tools/auto-kit/plugins' / slug / 'conf.json').read_text())['name'].replace('WBW ', '')
    d = d.replace('- [ ] %s:' % name, '- [x] %s:' % name)
doc.write_text(d)
sub('php', '-l', str(store), stdout=subprocess.DEVNULL); sub('php', '-l', str(pfm), stdout=subprocess.DEVNULL)
shutil.copytree(LM, OUT / 'wbw-license-manager'); shutil.copytree(PF, OUT / 'wbw-product-files')
for z in (R / 'dist').glob('*.zip'):
    shutil.copy(z, OUT / 'wbw-product-files/files' / z.name)
sub('zip', '-qrX', 'lm.zip', 'wbw-license-manager', cwd=OUT); sub('zip', '-qrX', 'pf.zip', 'wbw-product-files', cwd=OUT)
(OUT / 'media').mkdir()
from PIL import Image
for slug in NEW:
    for src, n in (('landing-pages/%s-featured.jpg' % slug, 'featured'), ('screenshots/%s-1.png' % slug, 'page'), ('screenshots/%s-2.png' % slug, 'dashboard')):
        Image.open(R / 'docs' / src).convert('RGB').save(OUT / 'media' / ('%s-%s.jpg' % (slug, n)), quality=84, optimize=True)
print('License Manager', lv, 'DB', db + 1, '| Product Files', pv, '| ZIPs', len(list((R / 'dist').glob('*.zip'))))
sub('sha256sum', *[str(p.relative_to(OUT)) for p in sorted((OUT / 'media').iterdir())], 'pf.zip', 'lm.zip', cwd=OUT)
