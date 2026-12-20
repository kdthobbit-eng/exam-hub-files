# Story file parsing (Hindi) -> list of lines with scene kinds and tokens.
import re
KIND = [('झटका', 'scare'), ('याद', 'flash'), ('बावड़ी', 'well'), ('कुआँ', 'well'), ('कमरा', 'room'), ('घर', 'room'),
        ('उतरना', 'descend'), ('सीढ़ी', 'descend'), ('पानी', 'water'), ('हाथ', 'hand'), ('कोहरा', 'fog'), ('जंगल', 'fog'),
        ('रात', 'night'), ('गाँव', 'night'), ('अंत', 'end')]
AUTO = [('बावड़ी', 'well'), ('कुआँ', 'well'), ('साल पहले', 'flash'), ('दादी', 'room'), ('माँ', 'room'), ('कमरे', 'room'),
        ('उतरा', 'descend'), ('सीढ़ि', 'descend'), ('पानी', 'water'), ('प्रतिबिंब', 'water'), ('हाथ', 'hand'), ('कलाई', 'hand'),
        ('जंगल', 'fog'), ('कोहरा', 'fog'), ('रात', 'night'), ('दोस्त', 'night')]
PUNCT = '।,.!?"\'“”‘’…:;-—'

def norm(w):
    w = w.replace('\u093c', '').replace('\u0901', '\u0902').strip(PUNCT + ' ')
    return w

def tokens(text):
    """'(108=एक सौ आठ)' => shown 108, spoken 'एक सौ आठ'. Returns list of (spoken_word, shown_or_None) and full spoken text."""
    out = []
    pos = 0
    for m in re.finditer(r'\(([^=()]+)=([^()]+)\)', text):
        for w in text[pos:m.start()].split(): out.append((w, w))
        sp = m.group(2).split(); out.append((sp[0], m.group(1).strip()))
        for w in sp[1:]: out.append((w, ''))     # extra spoken words show nothing
        pos = m.end()
    for w in text[pos:].split(): out.append((w, w))
    spoken = ' '.join(w for w, _ in out)
    return out, spoken

def parse(path):
    meta = dict(title='', part='', hook=None, end=None)
    lines = []; cur = None; mods = set()
    for raw in open(path, encoding='utf-8'):
        s = raw.strip()
        if not s or s.startswith('#') or s == '---': continue
        m = re.match(r'^(शीर्षक|भाग|शुरुआत|अंत)\s*[:：]\s*(.+)$', s)
        if m:
            k, v = m.group(1), m.group(2).strip()
            if k == 'शीर्षक': meta['title'] = v
            elif k == 'भाग': meta['part'] = v
            else:
                parts = [p.strip() for p in v.split('|') if p.strip()]
                meta['hook' if k == 'शुरुआत' else 'end'] = parts
            continue
        tag = None
        m = re.match(r'^\[([^\]]+)\]\s*(.*)$', s)
        if m:
            tag, s = m.group(1).strip(), m.group(2).strip()
            words = tag.split(); cur = None; mods = set()
            for wd in words:
                for key, kd in KIND:
                    if wd.startswith(key) and cur is None: cur = kd
                if wd.startswith('लॉकेट'): mods.add('locket')
                if wd.startswith('अशुभ'): mods.add('omen')
            big = ' '.join(w for w in words[1:]) if cur == 'scare' else None
            if cur == 'scare': mods.add('big:' + (big or ''))
            newscene = True
            if not s: lines.append(dict(marker=True, kind=cur, mods=set(mods), newscene=True)); continue
        else:
            newscene = False
        flags = set(re.findall(r'\{(पलक|घूर|स्त्री|पुरुष)\}', s)); s = re.sub(r'\{[^}]*\}', '', s).strip()
        quoted = s.startswith(('"', '“'))
        toks, spoken = tokens(s.strip('"“”'))
        lines.append(dict(text=s, toks=toks, spoken=spoken, quoted=quoted, kind=cur, mods=set(mods), newscene=newscene,
                          blink='पलक' in flags, stare='घूर' in flags,
                          speaker='f' if 'स्त्री' in flags else ('m2' if 'पुरुष' in flags else None)))
    # resolve scenes: carry kind, auto-pick when missing
    out = []; pend = None
    for l in lines:
        if l.get('marker'): pend = l; continue
        if pend: l['kind'], l['mods'], l['newscene'] = pend['kind'], pend['mods'], True; pend = None
        out.append(l)
    prev = None
    for i, l in enumerate(out):
        if l['kind'] is None:
            if i == 0 or l['newscene']:
                l['kind'] = next((k for key, k in AUTO if key in l['spoken']), 'fog'); l['newscene'] = True
            else: l['kind'] = prev
        if i == 0: l['newscene'] = True
        prev = l['kind']
    return meta, out

def chunk_line(toks):
    """split tokens into 2-4 word chunks at punctuation."""
    idx = list(range(len(toks)))
    phr, cur = [], []
    for i in idx:
        cur.append(i)
        if toks[i][0].endswith((',', '।', '...', '?', '!')): phr.append(cur); cur = []
    if cur: phr.append(cur)
    m = []
    for p in phr:
        if m and (len(p) == 1 or len(m[-1]) == 1) and len(m[-1]) + len(p) <= 4: m[-1] = m[-1] + p
        else: m.append(p)
    out = []
    for p in m:
        n = len(p); k = max(1, -(-n // 4)); sizes = [n // k + (1 if j < n % k else 0) for j in range(k)]; j = 0
        for sz in sizes: out.append(p[j:j + sz]); j += sz
    return out
