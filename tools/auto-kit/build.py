#!/usr/bin/env python3
"""Makes a plugin (automotive, restaurant) from the shared base in src/ and its own files in plugins/<slug>/.

    python3 tools/auto-kit/build.py [slug ...]     (no slug: all)

Each finished plugin stands on its own in /plugins/<slug>/. Change the files here, not there.
"""
import json, os, pathlib, re, shutil, subprocess, sys
K = pathlib.Path(__file__).resolve().parent
R = K.parent.parent
MODULES = ['kit', 'records', 'forms', 'browse', 'single', 'portal', 'slots', 'fitment', 'calc', 'settings']
CLASS = {'csv': 'CSV'}
NO_INIT = {'browse', 'calc'}

def build(slug):
    src = K / 'plugins' / slug
    c = json.loads((src / 'conf.json').read_text())
    out = R / 'plugins' / slug
    low, up = c['prefix'].lower(), c['prefix'].upper()
    # Two plugins with one prefix cannot be active together.
    for other in sorted((R / 'plugins').iterdir()):
        if other.is_dir() and other.name != slug and any(re.search(r'\b%s_' % up, f.read_text(errors='ignore')) for f in other.rglob('*.php')):
            sys.exit('%s: the prefix %s is used by %s' % (slug, up, other.name))
    mods = [m for m in MODULES if m in c['modules'] or m in ('kit', 'settings')]
    extra = c.get('extra', [])  # more PHP files of this plugin: <name>.php next to plugin.php
    req = ["require_once WBWQQ_DIR . 'includes/class-wbwqq-%s.php';" % m for m in ['plugin'] + mods + extra]
    ini = ["\t// On init, so that translations are ready.", "\tadd_action(", "\t\t'init',", "\t\tstatic function () {"]
    for m in mods:
        if m in NO_INIT:
            continue
        name = 'WBWQQ_' + m.capitalize()
        if m == 'settings':
            ini.append("\t\t\tif ( is_admin() ) {\n\t\t\t\tWBWQQ_Settings::init();\n\t\t\t}")
        else:
            ini.append("\t\t\t%s::init();" % name)
    ini += ["\t\t\tif ( method_exists( 'WBWQQ_Plugin', 'init' ) ) {\n\t\t\t\tWBWQQ_Plugin::init();\n\t\t\t}", "\t\t},", "\t\t0", "\t);"]
    lst = lambda a: ', '.join("'%s'" % x for x in a)
    tok = [('WBWQQ', up), ('QQ_TITLE', c['title']), ('QQ_DESC', c['desc']), ('QQ_VERSION', c.get('version', '1.0.0')), ('QQ_NAME', c['name']),
           ('QQ_REQUIRES', '\n'.join(req)), ('QQ_INITS', '\n'.join(ini)), ('QQ_TAGS', lst(c['tags'])), ('QQ_TYPES', lst(c.get('types', []))),
           ('QQ_TABLES', lst(c.get('tables', []))), ('QQ_ACCENT', c['accent']),
           ('wbw-qq-slug', slug), ('WBWQQ', up), ('wbwqq', low)]
    def put(a, b):
        t = a.read_text()
        for x, y in tok:
            t = t.replace(x, y)
        t = re.sub(r'\barray\(  \)', 'array()', t)
        b.parent.mkdir(parents=True, exist_ok=True)
        b.write_text(t)
    if out.exists():
        for old in list(out.rglob('*')):
            if old.is_file():
                old.unlink()
    put(K / 'src/main.php', out / (slug + '.php'))
    put(K / 'src/uninstall.php', out / 'uninstall.php')
    text = (src / 'readme.txt').read_text()
    if not text.startswith('==='):
        about, rest = text.split('\n---\n', 1)
        text = (K / 'src/readme.txt').read_text().replace('QQ_ABOUT', about.strip()).replace('QQ_REST', rest.strip()).replace('QQ_SHORT', c['short']).replace('QQ_WPTAGS', c['wptags']).replace('QQ_SENT', c.get('sent', 'nothing about your visitors')).replace('QQ_KEEPS', c.get('off', 'the plugin shows nothing on your pages, and everything you saved is kept')).replace('QQ_MORE\n', c['privacy'] + '\n' if 'privacy' in c else '')
    (out / 'readme.txt').parent.mkdir(parents=True, exist_ok=True)
    (K / '.readme.tmp').write_text(text)
    put(K / '.readme.tmp', out / 'readme.txt')
    (K / '.readme.tmp').unlink()
    put(src / 'plugin.php', out / ('includes/class-%s-plugin.php' % low))
    for m in mods:
        put(K / 'src/inc' / (m + '.php'), out / ('includes/class-%s-%s.php' % (low, m)))
    for m in extra:
        put(src / (m + '.php'), out / ('includes/class-%s-%s.php' % (low, m)))
    for a in ['front.css', 'front.js', 'admin.css', 'admin.js', 'block.js'] + (['edit.js'] if 'records' in mods else []):
        put(K / 'src/assets' / a, out / 'assets' / a)
    if 'calc' in mods:
        put(K / 'src/assets/calc.js', out / 'assets/calc.js')
    if 'fitment' in mods:
        put(K / 'src/assets/fitment.js', out / 'assets/fitment.js')
        put(K / 'src/assets/fitment.css', out / 'assets/fitment.css')
    if 'slots' in mods:
        put(K / 'src/assets/slots.js', out / 'assets/slots.js')
        put(K / 'src/assets/slots.css', out / 'assets/slots.css')
    if 'portal' in mods:
        put(K / 'src/assets/portal.css', out / 'assets/portal.css')
    for a in ['app.css', 'app.js']:
        if (src / a).exists():
            put(src / a, out / 'assets' / a)
    (out / 'inc').mkdir(exist_ok=True)
    shutil.copy(R / 'plugins/wbw-vehicle-specification-database/inc/class-wbw-license-client.php', out / 'inc/class-wbw-license-client.php')
    bad = []
    for f in out.rglob('*'):
        if f.suffix == '.php':
            r = subprocess.run(['php', '-l', str(f)], capture_output=True, text=True)
            if r.returncode: bad.append(r.stdout + r.stderr)
        if f.suffix == '.js':
            r = subprocess.run(['node', '--check', str(f)], capture_output=True, text=True)
            if r.returncode: bad.append(r.stderr)
        if f.is_file() and re.search('QQ', f.read_text(), re.I) and f.suffix in ('.php', '.js', '.css', '.txt'):
            bad.append('token left in %s' % f)
    print(slug, 'OK' if not bad else 'PROBLEMS\n' + '\n'.join(bad))
    return not bad

if __name__ == '__main__':
    names = sys.argv[1:] or sorted(p.name for p in (K / 'plugins').iterdir())
    sys.exit(0 if all([build(n) for n in names]) else 1)
