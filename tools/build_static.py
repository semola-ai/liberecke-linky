"""Sestaví statický web Libereckých linek do dist/liberecke-linky/ (Cloudflare Worker se statickými soubory).

Stránky renderuje stávající PHP (php-cli, bez databáze: obsah je v obsah/linky/*.md),
každou zvlášť přes tools/render_page.php. Použití z kořene repa:  python tools/build_static.py
"""
import json, os, re, shutil, subprocess, sys
from concurrent.futures import ThreadPoolExecutor

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
BASE = '/liberecke-linky'
OUT = os.path.join(ROOT, 'dist')
SITE = os.path.join(OUT, BASE.strip('/'))
LANGS = ['cz', 'en']
ASSETS = ['css', 'images', 'scripts/js', 'mapa-assets']


def slug(linka):
    return linka.replace('♿', 'bezbarierovy-').lower()


def lines_from_obsah():
    out = []
    for name in sorted(os.listdir(os.path.join(ROOT, 'obsah', 'linky'))):
        with open(os.path.join(ROOT, 'obsah', 'linky', name), encoding='utf-8') as f:
            m = re.search(r'^linka: (.+)$', f.read(), re.M)
        out.append(m.group(1).strip())
    return out


def pages():
    """(skript, cesta pod BASE, GET) pro každou stránku."""
    years = sorted(d for d in os.listdir(os.path.join(ROOT, 'mapa-assets', 'data')) if re.fullmatch(r'\d{4}', d))
    nav = json.load(open(os.path.join(ROOT, 'mapa-assets', 'data', 'navigace.json'), encoding='utf-8'))
    for ja in LANGS:
        pre = '/en' if ja == 'en' else ''
        yield 'index.php', pre + '/', {'ja': ja}
        for linka in lines_from_obsah():
            yield 'index.php', f'{pre}/linka/{slug(linka)}/', {'ja': ja, 'linka': linka}
        yield 'mapa.php', pre + '/mapa/', {'ja': ja}
        for y in years:
            yield 'mapa.php', f'{pre}/mapa/{y}/', {'ja': ja, 'rok': y}
        yield 'plany.php', pre + '/plany/', {'ja': ja}
        yield 'kody.php', pre + '/kody/', {'ja': ja}
        yield 'navigace.php', pre + '/navigace/', {'ja': ja}
        for sn, L in nav.get('lines', {}).items():
            yield 'navigace.php', f"{pre}/navigace/{L.get('slug') or sn}/", {'ja': ja, 'linka': L.get('slug') or sn}


def render(job):
    script, path, get = job
    uri = BASE + path
    r = subprocess.run(['php', os.path.join(ROOT, 'tools', 'render_page.php'), script, uri, json.dumps(get)],
                       cwd=ROOT, capture_output=True, text=True)
    if r.returncode != 0 or r.stderr.strip() or 'Warning:' in r.stdout or 'Fatal error' in r.stdout:
        raise SystemExit(f'Chyba při renderu {uri}:\n{r.stderr}\n{r.stdout[-2000:]}')
    target = os.path.join(SITE, path.strip('/'), 'index.html')
    os.makedirs(os.path.dirname(target), exist_ok=True)
    with open(target, 'w', encoding='utf-8') as f:
        f.write(r.stdout)
    return uri


def main():
    if not os.path.exists(os.path.join(ROOT, 'config.php')):
        shutil.copy(os.path.join(ROOT, 'config.web.php'), os.path.join(ROOT, 'config.php'))
    shutil.rmtree(OUT, ignore_errors=True)
    os.makedirs(SITE)
    for a in ASSETS:
        src = os.path.join(ROOT, a)
        dst = os.path.join(SITE, a)
        if a == 'mapa-assets':   # GPX patří na /navigace/<id>.gpx, ne do mapa-assets
            shutil.copytree(src, dst, ignore=shutil.ignore_patterns('navigace'))
            shutil.copytree(os.path.join(src, 'navigace'), os.path.join(SITE, 'navigace'))
        else:
            shutil.copytree(src, dst)

    jobs = list(pages())
    with ThreadPoolExecutor(max_workers=os.cpu_count() or 4) as ex:
        n = len(list(ex.map(render, jobs)))

    # Přesměrování: staré PHP adresy a zrušené varianty GPX (dřív hláška 410) → stránka linky.
    nav = json.load(open(os.path.join(ROOT, 'mapa-assets', 'data', 'navigace.json'), encoding='utf-8'))
    slugs = {sn: (L.get('slug') or sn) for sn, L in nav.get('lines', {}).items()}
    redirects = [
        f'{BASE}/index.php {BASE}/ 301',
        f'{BASE}/mapa.php {BASE}/mapa/ 301',
        f'{BASE}/navigace.php {BASE}/navigace/ 301',
    ]
    for gid, r in sorted(nav.get('removed', {}).items()):
        line = str(r.get('line', ''))
        target = f'{BASE}/navigace/{slugs[line]}/' if line in slugs else f'{BASE}/navigace/'
        redirects.append(f'{BASE}/navigace/{gid}.gpx {target} 302')
    with open(os.path.join(OUT, '_redirects'), 'w', encoding='utf-8') as f:
        f.write('# Generuje tools/build_static.py\n' + '\n'.join(redirects) + '\n')

    with open(os.path.join(OUT, '_headers'), 'w', encoding='utf-8') as f:
        f.write(f'''# Generuje tools/build_static.py
{BASE}/*
  X-Content-Type-Options: nosniff
  X-Frame-Options: SAMEORIGIN

{BASE}/navigace/*.gpx
  Content-Type: application/gpx+xml; charset=utf-8
  Content-Disposition: attachment
  Cache-Control: no-cache

{BASE}/mapa-assets/data/*
  Cache-Control: public, max-age=3600

{BASE}/css/*
  Cache-Control: public, max-age=604800

{BASE}/images/*
  Cache-Control: public, max-age=2592000
''')
    print(f'{n} stránek, {len(redirects)} přesměrování → {SITE}')


if __name__ == '__main__':
    main()
