# Scene art for story-video (drawn with PIL + numpy)
import sys, os, json, math, random
import numpy as np
from PIL import Image, ImageDraw, ImageFilter
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import sv_base as R0
from sv_base import font, ease, ease_out, rgba, to_np, over, add, glow, vgrad, noise_tex, text_img, place, person

W, H, FPS = 1080, 1920, 30
S = 1.12
CW, CH = int(W * S), int(H * S)
LAMP = (255, 150, 60)

def lerp(a, b, k): return a + (b - a) * k
def clamp(x, a=0.0, b=1.0): return max(a, min(b, x))
def pil2f(im): return np.asarray(im.convert('RGB'), np.float32) / 255.0

def cam(can, zoom=1.0, fx=None, fy=None, shake=0.0, rnd=None, ox=0.0, oy=0.0):
    h, w = can.shape[:2]
    fx = w / 2 if fx is None else fx; fy = h / 2 if fy is None else fy
    cw, ch = W / zoom, H / zoom
    cx = lerp(w / 2, fx, clamp((zoom - 1) * 3)) + ox; cy = lerp(h / 2, fy, clamp((zoom - 1) * 3)) + oy
    if shake and rnd: cx += rnd.uniform(-1, 1) * shake; cy += rnd.uniform(-1, 1) * shake
    x0 = clamp(cx - cw / 2, 0, w - cw); y0 = clamp(cy - ch / 2, 0, h - ch)
    img = Image.fromarray((np.clip(can, 0, 1) * 255).astype(np.uint8))
    img = img.resize((W, H), Image.BILINEAR, box=(x0, y0, x0 + cw, y0 + ch))
    return pil2f(img)

def light_map(h, w, pts, amb):
    yy, xx = np.mgrid[0:h, 0:w].astype(np.float32)
    L = np.ones((h, w, 3), np.float32) * np.array(amb, np.float32)
    for (x, y, r, k, col) in pts:
        g = np.exp(-(((xx - x) ** 2 + (yy - y) ** 2) / (r * r)))[..., None]
        L += g * k * (np.array(col, np.float32) / 255.0)
    return L

def grade(f, mode):
    lum = f @ np.array([0.3, 0.59, 0.11], np.float32)
    if mode == 'cold':
        return f * 0.80 + lum[..., None] * np.array([0.05, 0.15, 0.22], np.float32)
    if mode == 'sepia':
        return lum[..., None] * np.array([1.10, 0.90, 0.64], np.float32)
    if mode == 'warm':
        return f * np.array([1.05, 0.95, 0.82], np.float32)
    return f

STONE = None
def stone_tex(w, h):
    global STONE
    if STONE is None or STONE.shape[:2] != (h, w):
        a = noise_tex(w, h, 6, 11, 1.2); b = noise_tex(w, h, 40, 12, 8)
        STONE = (0.72 + 0.28 * a * 0.6 + 0.4 * b * 0.5)[..., None]
    return STONE

# ------------------------------------------------------------------ stepwell (perspective)
W0, DFAR, HW, NSTEP = 3.0, 8.0, -3.9, 36
def step_d(i): return 1.0 + 0.15 * i
def step_h(i): return -0.1 * i

def well_img(camc=0.0, size=(CW, CH), red=0.0, seed=3, sky=True, lamp=None, amb=0.22, figure=None):
    """camc: how far the camera walked down the steps (in steps). figure: (step_i, alpha, lantern_k) for old man."""
    w, h = size
    camd = 0.15 * camc; camh = -0.1 * camc
    vpx, vpy, F, H0 = w / 2, h * 0.20, h * 0.40, 2.0
    def P(x, dd, hh):
        z = max(0.06, dd - camd)
        return (vpx + F * x / z, vpy + F * ((camh + H0) - hh) / z)
    im = Image.new('RGB', (w, h), (0, 0, 0)); d = ImageDraw.Draw(im)
    # sky
    if sky:
        sk = vgrad(w, h, (3, 5, 12), (12, 18, 30))
        im = Image.fromarray((sk * 255).astype(np.uint8)); d = ImageDraw.Draw(im)
        r = random.Random(seed)
        for _ in range(260):
            x, y = r.uniform(0, w), r.uniform(0, h * 0.45); b = r.randint(60, 200); s = r.choice([1, 1, 1, 2])
            d.ellipse([x, y, x + s, y + s], fill=(b, b, min(255, b + 20)))
    # far wall
    tl, br = P(-W0, DFAR, 0), P(W0, DFAR, HW)
    d.rectangle([tl[0], tl[1], br[0], br[1]], fill=(70, 66, 60))
    for k, (h1, h2) in enumerate([(-0.3, -1.4), (-1.7, -2.8)]):
        n = 5 - k
        for j in range(n):
            x1 = -W0 + (j + 0.5) * (2 * W0 / n) - 0.35; x2 = x1 + 0.7
            a, b = P(x1, DFAR, h1), P(x2, DFAR, h2)
            d.rectangle([a[0], a[1] + (b[0] - a[0]) * 0.5, b[0], b[1]], fill=(8, 8, 10))
            d.pieslice([a[0], a[1], b[0], a[1] + (b[0] - a[0])], 180, 360, fill=(8, 8, 10))
    a, b = P(-0.5, DFAR, -2.9), P(0.5, DFAR, HW)
    d.rectangle([a[0], a[1], b[0], b[1]], fill=(2, 2, 3))
    # water
    wl, wr = P(-W0, step_d(NSTEP), HW), P(W0, step_d(NSTEP), HW)
    d.polygon([P(-W0, DFAR, HW), P(W0, DFAR, HW), wr, wl], fill=(10, 22, 24))
    # side walls (staircase bottom edge)
    dn = camd + 0.07
    for side in (-1, 1):
        top = [P(side * W0, dd, 0) for dd in np.linspace(dn, DFAR, 30)]
        bot = []
        for i in range(NSTEP + 1):
            dd0, dd1 = step_d(i), step_d(i + 1) if i < NSTEP else DFAR
            if dd1 < dn: continue
            dd0 = max(dd0, dn)
            hh = step_h(i) if i < NSTEP else HW
            bot += [P(side * W0, dd0, hh), P(side * W0, dd1, hh)]
        d.polygon(top + bot[::-1], fill=(62, 58, 52))
        # niches on the wall
        for tier, (h1, h2) in enumerate([(-0.25, -1.05), (-1.35, -2.15), (-2.45, -3.2)]):
            for dd in np.arange(1.6, DFAR - 0.4, 0.75):
                if dd < dn + 0.1: continue
                # niche must stay above the steps at that depth
                si = int((dd + 0.4 - 1.0) / 0.15)
                if step_h(min(si, NSTEP)) > h2 - 0.05: continue
                q = [P(side * W0, dd, h1 - 0.12), P(side * W0, dd + 0.42, h1 - 0.12), P(side * W0, dd + 0.42, h2), P(side * W0, dd, h2)]
                d.polygon(q, fill=(10, 9, 9))
                d.polygon([P(side * W0, dd, h1 - 0.12), P(side * W0, dd + 0.21, h1), P(side * W0, dd + 0.42, h1 - 0.12)], fill=(10, 9, 9))
    # treads
    for i in range(NSTEP):
        dd0, dd1 = step_d(i), step_d(i + 1)
        if dd1 < dn: continue
        dd0 = max(dd0, dn); hh = step_h(i)
        c = 84 if i % 2 else 78
        q = [P(-W0, dd0, hh), P(W0, dd0, hh), P(W0, dd1, hh), P(-W0, dd1, hh)]
        d.polygon(q, fill=(c, c - 4, c - 10))
        a, b = P(-W0, dd0, hh), P(W0, dd0, hh)
        d.line([a, b], fill=(118, 112, 100), width=max(1, int(F * 0.012 / max(0.06, dd0 - camd))))
        a, b = P(-W0, dd1, hh), P(W0, dd1, hh)
        d.line([a, b], fill=(18, 16, 14), width=max(1, int(F * 0.02 / max(0.06, dd1 - camd))))
    # peepal tree on the rim
    if sky and camc < 6:
        rt = random.Random(5)
        bx, by = P(-W0 * 0.9, DFAR + 0.5, 0)
        def br(x, y, ang, ln, wd, dep):
            if dep == 0 or ln < 6: return
            x2, y2 = x + math.cos(ang) * ln, y - math.sin(ang) * ln
            d.line([(x, y), (x2, y2)], fill=(2, 3, 5), width=max(1, int(wd)))
            for _ in range(2):
                br(x2, y2, ang + rt.uniform(-0.7, 0.7), ln * rt.uniform(0.6, 0.78), wd * 0.68, dep - 1)
        br(bx, by + 4, math.pi / 2 + 0.15, h * 0.08, 18, 8)
    f = pil2f(im) * stone_tex(w, h)
    # old man figure (flashback)
    pts = []
    if figure is not None:
        fi, fa, lk = figure
        dd = step_d(fi) + 0.07; hh = step_h(int(fi))
        x, y = P(0.25, dd, hh); z = max(0.06, dd - camd); ph = F * 1.75 / z
        fl = rgba((w, h)); fd = ImageDraw.Draw(fl)
        person(fd, x, y, ph, fill=(6, 5, 4, int(255 * fa)))
        # stick
        fd.line([(x + ph * 0.13, y - ph * 0.55), (x + ph * 0.2, y)], fill=(6, 5, 4, int(255 * fa)), width=max(2, int(ph * 0.025)))
        over(f, to_np(fl))
        if lk > 0: pts.append((x - ph * 0.17, y - ph * 0.48, ph * 1.6, 1.3 * lk, LAMP))
    if lamp: pts.append(lamp)
    if red > 0:
        x, y = P(0, step_d(NSTEP - 1) + 0.075, step_h(NSTEP - 1))
        pts.append((x, y, w * 0.35, 1.2 * red, (255, 30, 20)))
    f *= light_map(h, w, pts, (amb, amb, amb * 1.15))
    return f, P

# ------------------------------------------------------------------ top-down stepwell (hook)
def topdown_img():
    w, h = CW, CH
    im = Image.new('RGB', (w, h), (0, 0, 0)); d = ImageDraw.Draw(im)
    cx, cy = w / 2, h * 0.47
    N = 16
    for i in range(N):
        k = i / N
        hw, hh = w * 0.62 * (1 - k * 0.88), h * 0.40 * (1 - k * 0.88)
        c = int(95 * (1 - k * 0.75))
        d.rectangle([cx - hw, cy - hh, cx + hw, cy + hh], fill=(c, c - 4, c - 10), outline=(int(c * 1.35), int(c * 1.3), int(c * 1.2)), width=3)
        if i % 2 == 0 and i < N - 2:
            # zig-zag stair flights on each side
            hw2, hh2 = w * 0.62 * (1 - (k + 1 / N) * 0.88), h * 0.40 * (1 - (k + 1 / N) * 0.88)
            nz = 7
            for j in range(nz):
                x1 = cx - hw + (2 * hw) * j / nz; x2 = cx - hw + (2 * hw) * (j + 1) / nz
                d.polygon([(x1, cy - hh), ((x1 + x2) / 2, cy - hh2), (x2, cy - hh)], outline=(int(c * 0.5),) * 3, fill=(int(c * 0.82), int(c * 0.8), int(c * 0.75)))
                d.polygon([(x1, cy + hh), ((x1 + x2) / 2, cy + hh2), (x2, cy + hh)], outline=(int(c * 0.5),) * 3, fill=(int(c * 0.82), int(c * 0.8), int(c * 0.75)))
    hw, hh = w * 0.62 * 0.12 * 0.9, h * 0.40 * 0.12 * 0.9
    d.rectangle([cx - hw, cy - hh, cx + hw, cy + hh], fill=(4, 10, 12))
    f = pil2f(im) * stone_tex(w, h)
    f *= light_map(h, w, [(cx, cy, w * 0.9, 0.6, (140, 160, 170))], (0.40, 0.42, 0.48))
    return f, (cx, cy)

# ------------------------------------------------------------------ lantern sprite
def lantern_sprite(sc=1.0, k=1.0):
    s = int(260 * sc); im = rgba((s, int(s * 1.6))); d = ImageDraw.Draw(im)
    u = s / 260
    d.arc([60 * u, 0, 200 * u, 120 * u], 180, 360, fill=(40, 34, 28, 255), width=max(2, int(8 * u)))
    d.rectangle([70 * u, 60 * u, 190 * u, 90 * u], fill=(52, 44, 34, 255))
    d.ellipse([60 * u, 85 * u, 200 * u, 300 * u], fill=(int(255 * k), int(190 * k), int(110 * k), 210), outline=(40, 34, 28, 255), width=max(2, int(8 * u)))
    d.rectangle([118 * u, 150 * u, 142 * u, 230 * u], fill=(int(255 * k), int(240 * k), int(200 * k), 255))
    d.line([(80 * u, 100 * u), (80 * u, 290 * u)], fill=(40, 34, 28, 255), width=max(2, int(6 * u)))
    d.line([(180 * u, 100 * u), (180 * u, 290 * u)], fill=(40, 34, 28, 255), width=max(2, int(6 * u)))
    d.rectangle([55 * u, 290 * u, 205 * u, 340 * u], fill=(45, 38, 30, 255))
    return to_np(im)
LANT = {}
def lant(sc, k):
    key = (round(sc, 2), round(k, 1))
    if key not in LANT:
        if len(LANT) > 30: LANT.clear()
        LANT[key] = lantern_sprite(sc, k)
    return LANT[key]

# ------------------------------------------------------------------ dadi room
def dadi_img():
    w, h = CW, CH
    base = vgrad(w, h, (58, 36, 22), (30, 18, 12)) * (0.8 + 0.4 * noise_tex(w, h, 30, 21, 6)[..., None])
    im = Image.fromarray((np.clip(base, 0, 1) * 255).astype(np.uint8)); d = ImageDraw.Draw(im)
    # floor
    d.rectangle([0, h * 0.72, w, h], fill=(26, 16, 10))
    # wall niche with diya
    d.rectangle([w * 0.12, h * 0.30, w * 0.36, h * 0.44], fill=(14, 8, 5))
    d.pieslice([w * 0.12, h * 0.25, w * 0.36, h * 0.35], 180, 360, fill=(14, 8, 5))
    d.ellipse([w * 0.19, h * 0.425, w * 0.29, h * 0.445], fill=(90, 50, 25))
    # framed photo of dadaji with garland
    fx0, fy0, fx1, fy1 = w * 0.56, h * 0.16, w * 0.84, h * 0.36
    d.rectangle([fx0, fy0, fx1, fy1], fill=(40, 28, 16), outline=(120, 90, 40), width=10)
    d.rectangle([fx0 + 22, fy0 + 22, fx1 - 22, fy1 - 22], fill=(150, 130, 100))
    px, py = (fx0 + fx1) / 2, fy1 - 22
    d.ellipse([px - 55, py - 300, px + 55, py - 180], fill=(60, 48, 36))          # head
    d.chord([px - 120, py - 190, px + 120, py + 60], 180, 360, fill=(60, 48, 36))  # shoulders
    d.rectangle([px - 70, py - 215, px + 70, py - 195], fill=(235, 235, 225))      # white topi line
    d.ellipse([px - 12, py - 140, px + 12, py - 112], fill=(200, 200, 210))         # locket
    for j in range(22):                                                             # marigold garland
        a = math.pi * j / 21; gx = fx0 + 10 + (fx1 - fx0 - 20) * j / 21; gy = fy0 + 30 + math.sin(a) * (fy1 - fy0) * 0.55
        d.ellipse([gx - 13, gy - 13, gx + 13, gy + 13], fill=(230, 130, 20))
    # dadi silhouette (seated, saree over head), facing left
    dx, dy = w * 0.68, h * 0.80
    S_ = h / 1000
    sil = (12, 8, 6)
    d.polygon([(dx - 160 * S_, dy), (dx - 120 * S_, dy - 260 * S_), (dx - 95 * S_, dy - 330 * S_), (dx - 40 * S_, dy - 372 * S_),
               (dx + 40 * S_, dy - 372 * S_), (dx + 90 * S_, dy - 320 * S_), (dx + 120 * S_, dy - 200 * S_), (dx + 170 * S_, dy)], fill=sil)
    d.rectangle([w * 0.45, dy, w * 0.98, dy + 40 * S_], fill=(30, 18, 10))   # charpai
    f = pil2f(im)
    return f, (dx, dy, S_)

def dadi_head(d, dx, dy, S_, tilt):
    sil = (12, 8, 6, 255)
    hx, hy = dx - 30 * S_ + tilt * 8 * S_, dy - 420 * S_ + abs(tilt) * 3 * S_
    d.ellipse([hx - 62 * S_, hy - 70 * S_, hx + 62 * S_, hy + 70 * S_], fill=sil)
    d.polygon([(hx - 70 * S_, hy - 10 * S_), (hx - 5 * S_, hy - 85 * S_), (hx + 75 * S_, hy - 40 * S_), (hx + 95 * S_, hy + 90 * S_), (hx + 40 * S_, hy + 70 * S_)], fill=sil)
    d.polygon([(hx - 62 * S_, hy - 5 * S_), (hx - 78 * S_, hy + 18 * S_), (hx - 58 * S_, hy + 25 * S_)], fill=sil)  # nose

# ------------------------------------------------------------------ mohan night
def mohan_img():
    w, h = CW, CH
    f = vgrad(w, h, (2, 4, 10), (14, 20, 30))
    im = Image.fromarray((f * 255).astype(np.uint8)); d = ImageDraw.Draw(im)
    r = random.Random(9)
    for _ in range(350):
        x, y = r.uniform(0, w), r.uniform(0, h * 0.6); b = r.randint(60, 220); s = r.choice([1, 1, 2])
        d.ellipse([x, y, x + s, y + s], fill=(b, b, min(255, b + 25)))
    gy = h * 0.70
    # village silhouettes
    for x0 in range(-40, w, 150):
        hh = r.uniform(60, 120); ww = r.uniform(110, 150)
        d.rectangle([x0, gy - hh, x0 + ww, gy], fill=(5, 6, 9))
        d.polygon([(x0 - 15, gy - hh), (x0 + ww / 2, gy - hh - 70), (x0 + ww + 15, gy - hh)], fill=(5, 6, 9))
    for tx in (w * 0.1, w * 0.85):
        d.ellipse([tx - 160, gy - 520, tx + 160, gy - 200], fill=(3, 4, 7)); d.rectangle([tx - 18, gy - 260, tx + 18, gy], fill=(3, 4, 7))
    d.rectangle([0, gy, w, h], fill=(10, 9, 9))
    # stepwell parapet in the middle distance
    d.rectangle([w * 0.18, gy - 40, w * 0.82, gy + 30], fill=(40, 38, 34))
    d.rectangle([w * 0.18, gy - 52, w * 0.82, gy - 40], fill=(58, 55, 48))
    for k in range(7): d.rectangle([w * (0.2 + 0.1 * k), gy - 120, w * (0.2 + 0.1 * k) + 18, gy - 52], fill=(36, 34, 30))
    return pil2f(im), gy

# ------------------------------------------------------------------ water + face
def water_base(t, agit=1.0):
    w, h = W, H
    if not hasattr(water_base, 'tex'):
        water_base.tex = [noise_tex(w * 2, h, 60, 30 + i, 18) for i in range(2)]
    a = water_base.tex[0]; b = water_base.tex[1]
    o1 = int((t * 20) % w); o2 = int((-t * 14) % w)
    n = (a[:, o1:o1 + w] + b[:, o2:o2 + w]) * 0.5
    base = vgrad(w, h, (6, 16, 16), (2, 8, 9))
    return base * (0.75 + 0.6 * n[..., None] * agit)

def face_img(mouth=0.0, eye_glow=0.0, scale=1.0):
    s = int(820 * scale); im = rgba((s, int(s * 1.25))); d = ImageDraw.Draw(im); u = s / 820
    cx, cy = s / 2, s * 0.62
    skin = (128, 104, 88, 255)
    d.chord([cx - 380 * u, cy + 300 * u, cx + 380 * u, cy + 900 * u], 180, 360, fill=(30, 34, 36, 255))   # shoulders
    d.rectangle([cx - 70 * u, cy + 150 * u, cx + 70 * u, cy + 360 * u], fill=(100, 80, 68, 255))         # neck
    d.ellipse([cx - 230 * u, cy - 300 * u, cx + 230 * u, cy + 290 * u], fill=skin)                     # face
    d.ellipse([cx - 255 * u, cy - 60 * u, cx - 200 * u, cy + 70 * u], fill=skin); d.ellipse([cx + 200 * u, cy - 60 * u, cx + 255 * u, cy + 70 * u], fill=skin)
    d.chord([cx - 245 * u, cy - 360 * u, cx + 245 * u, cy - 40 * u], 180, 360, fill=(14, 12, 12, 255))  # hair
    d.polygon([(cx - 245 * u, cy - 200 * u), (cx - 230 * u, cy - 60 * u), (cx - 190 * u, cy - 170 * u)], fill=(14, 12, 12, 255))
    d.polygon([(cx + 245 * u, cy - 200 * u), (cx + 230 * u, cy - 60 * u), (cx + 190 * u, cy - 170 * u)], fill=(14, 12, 12, 255))
    for side in (-1, 1):
        ex = cx + side * 95 * u; ey = cy - 30 * u
        d.line([(ex - 60 * u, ey - 70 * u + side * 0), (ex + 60 * u, ey - 82 * u)][::side], fill=(20, 16, 14, 255), width=int(16 * u))
        d.ellipse([ex - 52 * u, ey - 28 * u, ex + 52 * u, ey + 28 * u], fill=(205, 205, 195, 255))
        pc = (int(lerp(20, 255, eye_glow)), int(lerp(18, 40, eye_glow)), int(lerp(16, 30, eye_glow)), 255)
        d.ellipse([ex - 24 * u, ey - 24 * u, ex + 24 * u, ey + 24 * u], fill=pc)
        d.ellipse([ex - 8 * u, ey - 16 * u, ex + 2 * u, ey - 6 * u], fill=(240, 240, 240, 255))
        d.arc([ex - 60 * u, ey - 40 * u, ex + 60 * u, ey + 40 * u], 200, 340, fill=(60, 44, 38, 255), width=int(8 * u))
    d.polygon([(cx, cy - 10 * u), (cx - 34 * u, cy + 95 * u), (cx + 30 * u, cy + 100 * u)], fill=(104, 82, 70, 255))
    mo = mouth * 50 * u
    d.ellipse([cx - 70 * u, cy + 150 * u - mo * 0.3, cx + 70 * u, cy + 170 * u + mo], fill=(40, 16, 16, 255))
    d.line([(cx - 74 * u, cy + 160 * u), (cx + 74 * u, cy + 160 * u)], fill=(70, 40, 36, 255), width=int(8 * u))
    im = im.filter(ImageFilter.GaussianBlur(2.5 * u))
    return to_np(im)
FACE = {}
def face(m, g):
    key = (round(m, 1), round(g, 1))
    if key not in FACE: FACE[key] = face_img(*key)
    return FACE[key]

def fist_locket(f, x, y, t, k=1.0, swing=1.0):
    """raised fist at (x,y) with chain + silver locket hanging below"""
    L = rgba((420, 900)); d = ImageDraw.Draw(L)
    hx, hy = 210, 150
    sk = (118, 96, 82, 255)
    d.rectangle([hx - 70, hy + 40, hx + 70, 900], fill=(30, 34, 36, 255))               # sleeve/arm
    d.rounded_rectangle([hx - 95, hy - 70, hx + 95, hy + 90], radius=45, fill=sk)         # fist
    for j in range(4): d.line([(hx - 75 + j * 48, hy - 60), (hx - 75 + j * 48, hy + 20)], fill=(80, 62, 52, 255), width=6)
    ang = 0.35 * math.sin(t * 2.3) * swing
    ln = 330; lx, ly = hx + math.sin(ang) * ln, hy + 60 + math.cos(ang) * ln
    d.line([(hx, hy + 60), (lx, ly)], fill=(190, 195, 205, 255), width=5)
    d.ellipse([lx - 62, ly - 10, lx + 62, ly + 114], fill=(170, 175, 185, 255), outline=(230, 235, 245, 255), width=8)
    d.ellipse([lx - 30, ly + 22, lx + 30, ly + 82], outline=(110, 115, 125, 255), width=6)
    over(f, to_np(L), x - 210, y - 150, k)
    return lx + x - 210, ly + y - 150 + 52

def ripple(f, t, amp, freq=0.018, speed=2.5):
    yy = np.arange(H, dtype=np.float32)
    dx = (amp * np.sin(yy * freq + t * speed) + amp * 0.5 * np.sin(yy * freq * 2.7 - t * speed * 1.6)).astype(np.int32)
    idx = np.clip(np.arange(W)[None, :] + dx[:, None], 0, W - 1)
    return np.take_along_axis(f, idx[..., None].repeat(3, 2), 1)

# ------------------------------------------------------------------ icy hand
def ice_hand(grip=0.0):
    L = rgba((700, 1100)); d = ImageDraw.Draw(L)
    c, o = (186, 210, 224, 255), (60, 90, 110, 255)
    cx = 350
    d.polygon([(cx - 120, 1100), (cx + 120, 1100), (cx + 135, 560), (cx - 135, 560)], fill=c, outline=o)   # forearm
    d.rounded_rectangle([cx - 160, 360, cx + 160, 620], radius=70, fill=c, outline=o, width=6)              # palm
    for j, (dx, ln) in enumerate([(-120, 280), (-40, 330), (40, 320), (115, 260)]):
        a0 = math.radians(lerp(-8 + j * 5, 0, grip))
        x0, y0 = cx + dx, 380
        L2 = ln * lerp(1.0, 0.45, grip)
        x1, y1 = x0 + math.sin(a0) * L2, y0 - math.cos(a0) * L2
        d.line([(x0, y0), (x1, y1)], fill=o, width=64); d.line([(x0, y0), (x1, y1)], fill=c, width=52)
        d.ellipse([x1 - 26, y1 - 26, x1 + 26, y1 + 26], fill=c)
        d.ellipse([x1 - 14, y1 - 20, x1 + 14, y1 + 2], fill=(150, 170, 190, 255))   # nail
    d.line([(cx - 160, 520), (cx - 250, 400 + grip * 80)], fill=o, width=66); d.line([(cx - 160, 520), (cx - 250, 400 + grip * 80)], fill=c, width=54)
    for v in range(5): d.line([(cx - 60 + v * 30, 1100), (cx - 50 + v * 25, 650)], fill=(120, 150, 175, 160), width=4)
    return to_np(L)
HAND = {}
def hand(g):
    k = round(g, 1)
    if k not in HAND: HAND[k] = ice_hand(k)
    return HAND[k]

def wrist_arm(f, t, k=1.0, shake=0.0):
    """narrator's arm reaching down from the top, holding the lantern"""
    L = rgba((W, H)); d = ImageDraw.Draw(L)
    x = W * 0.5 + shake
    d.polygon([(x - 150, -10), (x + 90, -10), (x + 70, H * 0.42), (x - 70, H * 0.42)], fill=(40, 44, 50, 255))
    d.rectangle([x - 72, H * 0.40, x + 72, H * 0.52], fill=(140, 110, 92, 255))
    d.rounded_rectangle([x - 95, H * 0.50, x + 95, H * 0.60], radius=40, fill=(140, 110, 92, 255))
    over(f, to_np(L), 0, 0, k)
    return x, H * 0.46

# ------------------------------------------------------------------ captions
CAPF = None; CAP = {}
def caption(chunk, t):
    if t < chunk['t0'] or t >= chunk['t1']: return None
    words = chunk['words']
    act = max([i for i, w in enumerate(words) if t >= w[1]] or [0])
    key = (id(chunk), act)
    if key not in CAP:
        spans = [(w[0], (255, 70, 50, 255) if i == act else (245, 245, 240, 255)) for i, w in enumerate(words)]
        im = text_img(spans, CAPF, stroke=9)
        if im.width > W - 110:
            s = (W - 110) / im.width; im = im.resize((int(im.width * s), int(im.height * s)), Image.LANCZOS)
        if len(CAP) > 60: CAP.clear()
        CAP[key] = to_np(im)
    age = t - chunk['t0']
    return CAP[key], (1.0 if age > 0.12 else 0.86 + 1.15 * age)

TT = {}
def ttl(key, text, size, color, fname='Hind-Bold.ttf', stroke=10):
    if key not in TT:
        im = text_img([(text, color)], font(fname, size), stroke=stroke)
        if im.width > W - 70:
            s = (W - 70) / im.width; im = im.resize((int(im.width * s), int(im.height * s)), Image.LANCZOS)
        TT[key] = to_np(im)
    return TT[key]

