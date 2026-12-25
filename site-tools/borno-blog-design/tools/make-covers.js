/* Draws a 1200x630 cover for every published post, plus one per category.
 * Usage: node make-covers.js <folder with the @fontsource/hind-siliguri "files"> <output folder> */
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path');
const [fontDir, out] = process.argv.slice(2);
const S = 'https://bornostationery.store/wp-json/wp/v2/';
const BROAD = ['education', 'job', 'uncategorized']; // Used for the label only when nothing more specific is set.
const ACC = [['#16834b', '#6ee7a8'], ['#0e7490', '#67e8f9'], ['#b45309', '#fbbf24'], ['#be185d', '#f9a8d4'], ['#6d28d9', '#c4b5fd'], ['#c2410c', '#fdba74']];
const b64 = f => fs.readFileSync(path.join(fontDir, f)).toString('base64');
const face = (s, w, r) => `@font-face{font-family:HS;font-weight:${w};src:url(data:font/woff2;base64,${b64(`hind-siliguri-${s}-${w}-normal.woff2`)}) format("woff2");unicode-range:${r}}`;
const css = [600, 700].map(w => face('latin', w, 'U+0-2FF,U+2000-200B,U+200E-206F,U+20AC') + face('bengali', w, 'U+951-952,U+964-965,U+980-9FE,U+200C-200D,U+20B9,U+25CC')).join('') + `
*{box-sizing:border-box;margin:0}body{width:1200px;height:630px;overflow:hidden;position:relative;font-family:HS;color:#fff;background:linear-gradient(135deg,#0b2a1e,#176b45)}
i{position:absolute;border-radius:50%}.g1{width:520px;height:520px;left:820px;top:-170px;background:var(--b);opacity:.13}.g2{width:420px;height:420px;left:940px;top:390px;background:var(--a);opacity:.35}
.g3{width:260px;height:260px;left:850px;top:340px;border:2px solid #ffffff24}.d{position:absolute;left:898px;top:58px;width:144px;height:96px;background:radial-gradient(circle 2.5px at 3px 3px,#ffffff38 98%,#0000) 0 0/24px 24px}
.p{position:absolute;left:72px;top:58px;background:var(--a);border-radius:30px;padding:7px 24px 5px;font-weight:600;font-size:27px;line-height:1.5}
.t{position:absolute;left:72px;top:130px;width:1000px;height:390px;display:flex;align-items:center;font-weight:700;line-height:1.32}
.f{position:absolute;left:72px;top:535px;border-left:5px solid var(--b);padding-left:17px;font-weight:700;font-size:27px;line-height:1.25}.f small{display:block;font-weight:600;font-size:19px;color:#cfe5d5}
.bar{position:absolute;left:0;right:0;bottom:0;height:8px;background:linear-gradient(90deg,var(--a) 50%,var(--b) 50%)}`;
const esc = s => s.replace(/&/g, '&amp;').replace(/</g, '&lt;');
const html = (t, l, a) => `<!doctype html><meta charset=utf-8><style>${css}</style><body style="--a:${a[0]};--b:${a[1]}"><i class=g1></i><i class=g2></i><i class=g3></i><div class=d></div>${l ? `<div class=p>${esc(l)}</div>` : ''}<div class=t><span>${esc(t)}</span></div><div class=f>বর্ণ স্টেশনারি<small>bornostationery.store</small></div><div class=bar></div>`;
(async () => {
  const get = async u => { const r = await fetch(S + u); if (!r.ok) throw Error(u + ' ' + r.status); return [await r.json(), +r.headers.get('x-wp-totalpages')]; };
  const local = process.env.DATA; // Optional folder with posts*.json and cats.json already downloaded.
  let posts = [], cats;
  if (local) {
    cats = JSON.parse(fs.readFileSync(local + '/cats.json'));
    for (const f of fs.readdirSync(local).filter(f => /^posts\d+\.json$/.test(f))) posts.push(...JSON.parse(fs.readFileSync(local + '/' + f)));
  } else {
    cats = (await get('categories?per_page=100'))[0];
    for (let p = 1, n = 1; p <= n; p++) { const [d, t] = await get(`posts?per_page=100&page=${p}`); n = t; posts.push(...d); }
  }
  const b = await chromium.launch();
  const dec = await b.newPage();
  const titles = await dec.evaluate(a => a.map(h => new DOMParser().parseFromString(h, 'text/html').body.textContent.trim()), posts.map(p => p.title.rendered));
  const color = Object.fromEntries(cats.map((c, i) => [c.id, ACC[i % ACC.length]]));
  const jobs = posts.map((p, i) => {
    const own = p.categories.map(id => cats.find(c => c.id === id)).filter(Boolean);
    const c = own.find(c => !BROAD.includes(c.slug)) || own.find(c => c.slug !== 'uncategorized');
    return { file: new URL(p.link).pathname.split('/').filter(Boolean).pop(), title: titles[i], label: c ? c.name : '', acc: c ? color[c.id] : ACC[0] };
  });
  const manifest = Object.fromEntries(jobs.map(j => [j.file, j.title]));
  for (const c of cats) if (c.slug !== 'uncategorized') jobs.push({ file: '_cat-' + c.slug, title: c.name, label: '', acc: color[c.id] });
  jobs.push({ file: '_cat-default', title: 'শিক্ষা ও চাকরির তথ্য', label: '', acc: ACC[0] });
  fs.mkdirSync(out, { recursive: true });
  let bad = 0;
  await Promise.all([0, 1, 2, 3].map(async () => {
    const pg = await b.newPage({ viewport: { width: 1200, height: 630 } });
    for (let j; (j = jobs.shift());) {
      await pg.setContent(html(j.title, j.label, j.acc));
      const ok = await pg.evaluate(async () => {
        await document.fonts.ready;
        const box = document.querySelector('.t'), s = box.firstChild;
        for (let z = 84; z >= 40; z -= 2) { box.style.fontSize = z + 'px'; if (s.offsetHeight <= box.clientHeight && Math.round(s.offsetHeight / (z * 1.32)) <= 4 && s.offsetWidth <= 1000) return true; }
        return false;
      });
      if (!ok) { bad++; console.log('TOO LONG', j.title); }
      await pg.screenshot({ path: path.join(out, j.file + '.jpg'), type: 'jpeg', quality: 84 });
    }
  }));
  fs.writeFileSync(path.join(out, 'manifest.json'), JSON.stringify(manifest));
  await b.close();
  console.log(Object.keys(manifest).length, 'post covers;', bad, 'did not fit');
})();
