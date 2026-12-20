# Renders the "आख़िरी ट्रेन" Short frames and pipes them to ffmpeg.
import sys, json, math, random, os, subprocess
import numpy as np
from PIL import Image, ImageDraw, ImageFilter, ImageFont, ImageChops

W, H, FPS = 1080, 1920, 30
M = 1.12                       # oversize factor for camera moves
CW, CH = int(W * M), int(H * M)
FONT_DIR = os.environ.get('SV_FONTS', os.path.join(os.path.dirname(os.path.abspath(__file__)), 'fonts'))
RAQM = ImageFont.Layout.RAQM
def font(name, size): return ImageFont.truetype(os.path.join(FONT_DIR, name), size, layout_engine=RAQM)

def ease(x): x = min(max(x, 0.0), 1.0); return x * x * (3 - 2 * x)
def ease_out(x): x = min(max(x, 0.0), 1.0); return 1 - (1 - x) ** 3

# ---------- helpers -------------------------------------------------------
def rgba(size): return Image.new('RGBA', size, (0, 0, 0, 0))
def to_np(img):  # premultiplied float rgb + alpha
    a = np.asarray(img.convert('RGBA'), dtype=np.float32) / 255.0
    rgb = a[..., :3] * a[..., 3:4]
    return rgb, a[..., 3:4]
def over(dst, layer, x=0, y=0, k=1.0):
    rgb, al = layer
    h, w = al.shape[:2]
    x0, y0 = int(round(x)), int(round(y))
    X0, Y0 = max(0, x0), max(0, y0)
    X1, Y1 = min(dst.shape[1], x0 + w), min(dst.shape[0], y0 + h)
    if X1 <= X0 or Y1 <= Y0: return
    sl = (slice(Y0 - y0, Y1 - y0), slice(X0 - x0, X1 - x0))
    d = dst[Y0:Y1, X0:X1]
    a = al[sl] * k
    d *= (1 - a); d += rgb[sl] * k
def add(dst, layer_rgb, x=0, y=0, k=1.0):
    h, w = layer_rgb.shape[:2]
    x0, y0 = int(round(x)), int(round(y))
    X0, Y0 = max(0, x0), max(0, y0)
    X1, Y1 = min(dst.shape[1], x0 + w), min(dst.shape[0], y0 + h)
    if X1 <= X0 or Y1 <= Y0: return
    dst[Y0:Y1, X0:X1] += layer_rgb[Y0 - y0:Y1 - y0, X0 - x0:X1 - x0] * k

GLOW_CACHE = {}
def glow_sprite(radius, color, falloff=2.2):
    key = (int(radius), color, falloff)
    if key in GLOW_CACHE: return GLOW_CACHE[key]
    r = max(2, int(radius)); n = 2 * r
    yy, xx = np.mgrid[0:n, 0:n].astype(np.float32)
    d = np.sqrt((xx - r) ** 2 + (yy - r) ** 2) / r
    g = np.clip(1 - d, 0, 1) ** falloff
    spr = g[..., None] * (np.array(color, np.float32) / 255.0)
    if len(GLOW_CACHE) > 400: GLOW_CACHE.clear()
    GLOW_CACHE[key] = spr
    return spr
def glow(dst, cx, cy, radius, color, k=1.0, falloff=2.2):
    spr = glow_sprite(radius, color, falloff)
    r = spr.shape[0] // 2
    add(dst, spr, cx - r, cy - r, k)

def vgrad(w, h, top, bot):
    t = np.linspace(0, 1, h, dtype=np.float32)[:, None, None]
    a = np.array(top, np.float32) / 255; b = np.array(bot, np.float32) / 255
    return np.broadcast_to(a + (b - a) * t, (h, w, 3)).copy()

def noise_tex(w, h, scale, seed, blur):
    rnd = np.random.RandomState(seed)
    small = rnd.rand(max(2, h // scale), max(2, w // scale)).astype(np.float32)
    img = Image.fromarray((small * 255).astype(np.uint8)).resize((w, h), Image.BICUBIC)
    img = img.filter(ImageFilter.GaussianBlur(blur))
    return np.asarray(img, dtype=np.float32) / 255.0

# ---------- shared overlays (built once per worker) -----------------------
class FX:
    def __init__(self):
        rnd = random.Random(7)
        # rain frames
        self.rain = []
        for f in range(10):
            im = Image.new('L', (W, H), 0); d = ImageDraw.Draw(im)
            for _ in range(420):
                x = rnd.uniform(-200, W); y = rnd.uniform(-200, H)
                L = rnd.uniform(40, 120); b = rnd.randint(50, 150)
                d.line([(x, y), (x + L * 0.18, y + L)], fill=b, width=rnd.choice([1, 1, 2]))
            self.rain.append(np.asarray(im.filter(ImageFilter.GaussianBlur(0.8)), np.float32)[..., None] / 255.0)
        self.fog = noise_tex(W * 2, H, 90, 3, 40)[..., None]
        self.grain = [(np.random.RandomState(i).randn(H // 2, W // 2).astype(np.float32)) for i in range(6)]
        yy, xx = np.mgrid[0:H, 0:W].astype(np.float32)
        d = np.sqrt(((xx - W / 2) / (W * 0.62)) ** 2 + ((yy - H / 2) / (H * 0.62)) ** 2)
        self.vig = np.clip(1.15 - d ** 2.2 * 0.85, 0.12, 1)[..., None]

# ---------- scene art ------------------------------------------------------
def sky(base_top=(6, 10, 20), base_bot=(20, 30, 42)): return vgrad(CW, CH, base_top, base_bot)
SIL = (6, 8, 11, 255)

def person(d, x, y, h, bag=False, cap=False, coat=False, fill=SIL):
    """simple standing silhouette, feet at (x,y), height h"""
    s = h / 100.0
    hr = 7 * s
    d.ellipse([x - hr, y - 100 * s, x + hr, y - 100 * s + 2 * hr], fill=fill)
    if cap:
        d.polygon([(x - 10 * s, y - 92 * s), (x + 10 * s, y - 92 * s), (x + 8 * s, y - 101 * s), (x - 8 * s, y - 101 * s)], fill=fill)
        d.rectangle([x - 12 * s, y - 92 * s, x + 14 * s, y - 89 * s], fill=fill)
    d.rectangle([x - 3 * s, y - 87 * s, x + 3 * s, y - 82 * s], fill=fill)
    w2 = 13 * s if not coat else 16 * s
    d.polygon([(x - 11 * s, y - 83 * s), (x + 11 * s, y - 83 * s), (x + w2, y - (35 if coat else 45) * s), (x - w2, y - (35 if coat else 45) * s)], fill=fill)
    d.polygon([(x - 10 * s, y - 46 * s), (x - 1 * s, y - 46 * s), (x - 3 * s, y), (x - 9 * s, y)], fill=fill)
    d.polygon([(x + 1 * s, y - 46 * s), (x + 10 * s, y - 46 * s), (x + 9 * s, y), (x + 3 * s, y)], fill=fill)
    d.polygon([(x - 11 * s, y - 82 * s), (x - 15 * s, y - 50 * s), (x - 12 * s, y - 49 * s), (x - 8 * s, y - 78 * s)], fill=fill)
    d.polygon([(x + 11 * s, y - 82 * s), (x + 15 * s, y - 50 * s), (x + 12 * s, y - 49 * s), (x + 8 * s, y - 78 * s)], fill=fill)
    if bag:
        d.rounded_rectangle([x - 18 * s, y - 80 * s, x - 6 * s, y - 55 * s], radius=4 * s, fill=fill)

def tracks_layer(vpx, vpy, bottom_w, color=(28, 30, 34, 255), rail=(70, 78, 90, 255)):
    im = rgba((CW, CH)); d = ImageDraw.Draw(im)
    d.rectangle([0, vpy, CW, CH], fill=(10, 12, 15, 255))
    # gravel bed
    d.polygon([(vpx - 6, vpy), (vpx + 6, vpy), (vpx + bottom_w * 0.95, CH), (vpx - bottom_w * 0.95, CH)], fill=(20, 21, 24, 255))
    # sleepers
    for i in range(1, 40):
        z = i / 40.0; t = z ** 2.2
        y = vpy + (CH - vpy) * t; hw = bottom_w * 0.8 * t + 4
        th = max(1, 26 * t)
        d.rectangle([vpx - hw, y, vpx + hw, y + th], fill=(34, 30, 28, 255))
    for side in (-1, 1):
        for off in (0, 10):
            d.line([(vpx + side * 3, vpy), (vpx + side * bottom_w * 0.55 + off, CH)], fill=rail, width=6)
    return im

def scene_hook():
    bg = sky((4, 7, 14), (16, 22, 32))
    vpx, vpy = CW // 2, int(CH * 0.47)
    hills = rgba((CW, CH)); d = ImageDraw.Draw(hills)
    pts = [(0, vpy)]
    rnd = random.Random(2)
    for x in range(0, CW + 60, 60): pts.append((x, vpy - rnd.uniform(10, 70) - (40 if 300 < x < 500 else 0)))
    pts += [(CW, vpy), (CW, CH), (0, CH)]
    d.polygon(pts, fill=(9, 12, 17, 255))
    for x in (120, 210, 930, 1030):  # bare trees
        d.line([(x, vpy), (x, vpy - 260)], fill=(8, 10, 13, 255), width=10)
        for k in range(6):
            yy = vpy - 120 - k * 25; dx = rnd.uniform(40, 110) * (1 if k % 2 else -1)
            d.line([(x, yy), (x + dx, yy - 60)], fill=(8, 10, 13, 255), width=4)
    tr = tracks_layer(vpx, vpy, CW * 0.55)
    # signal post
    sp = rgba((CW, CH)); d = ImageDraw.Draw(sp)
    d.rectangle([CW * 0.78, CH * 0.30, CW * 0.78 + 16, CH], fill=SIL)
    d.rounded_rectangle([CW * 0.78 - 28, CH * 0.30, CW * 0.78 + 44, CH * 0.30 + 150], radius=20, fill=SIL)
    return dict(bg=bg, layers=[(to_np(hills), 0.2), (to_np(tr), 0.5), (to_np(sp), 1.0)], vp=(vpx, vpy))

def draw_hook(S, tl, dur, gt, rnd):
    can = S['bg'].copy()
    for (L, p) in S['layers']: over(can, L, -p * 10 * tl, 0)
    vpx, vpy = S['vp']
    a = ease(tl / dur)
    r = 40 + 260 * a ** 1.6
    fl = 0.85 + 0.15 * math.sin(gt * 37) * math.sin(gt * 11)
    glow(can, vpx, vpy - 18, r * 3.2, (120, 140, 160), 0.35 * fl)
    glow(can, vpx, vpy - 18, r, (255, 250, 220), 1.0 * fl, 1.6)
    # red signal light
    glow(can, CW * 0.78 + 8, CH * 0.30 + 40, 70, (255, 30, 20), 0.9 * (0.6 + 0.4 * math.sin(gt * 6)))
    return can, dict(rain=0.9, fog=0.55, zoom=(1.0, 1.10), shake=0.0)

def scene_platform():
    bg = sky((5, 9, 18), (18, 26, 36))
    L1 = rgba((CW, CH)); d = ImageDraw.Draw(L1)
    hz = int(CH * 0.52)
    d.rectangle([0, hz, CW, CH], fill=(12, 14, 17, 255))
    # far station shed roof
    d.polygon([(0, hz - 380), (CW * 0.62, hz - 230), (CW * 0.62, hz - 210), (0, hz - 330)], fill=(10, 12, 16, 255))
    for i in range(6):
        x = CW * 0.62 * i / 6
        d.rectangle([x, hz - 340 + i * 25, x + 12, hz + 30], fill=(10, 12, 16, 255))
    # platform slab (left), track (right) in perspective
    d.polygon([(0, hz + 10), (CW * 0.58, hz + 10), (CW * 0.95, CH), (0, CH)], fill=(32, 34, 38, 255))
    d.polygon([(CW * 0.58, hz + 10), (CW * 0.6, hz + 10), (CW * 0.99, CH), (CW * 0.95, CH)], fill=(110, 96, 40, 255))  # yellow edge
    d.line([(CW * 0.66, hz + 10), (CW * 1.25, CH)], fill=(80, 88, 100, 255), width=7)
    d.line([(CW * 0.72, hz + 10), (CW * 1.6, CH)], fill=(80, 88, 100, 255), width=7)
    # wet reflections stripes on platform
    L2 = rgba((CW, CH)); d2 = ImageDraw.Draw(L2)
    lx, ly = int(CW * 0.30), int(CH * 0.33)
    d2.rectangle([lx - 9, ly, lx + 9, CH * 0.80], fill=SIL)            # lamp post
    d2.polygon([(lx - 60, ly - 10), (lx + 60, ly - 10), (lx + 30, ly - 50), (lx - 30, ly - 50)], fill=SIL)
    # hanging board
    bx, by = int(CW * 0.52), int(CH * 0.24)
    d2.line([(bx - 140, by - 120), (bx - 140, by)], fill=SIL, width=6)
    d2.line([(bx + 140, by - 120), (bx + 140, by)], fill=SIL, width=6)
    d2.rectangle([bx - 190, by, bx + 190, by + 110], fill=(14, 22, 40, 255), outline=(120, 130, 150, 255), width=5)
    f = font('Hind-Bold.ttf', 64)
    d2.text((bx, by + 58), 'प्लेटफ़ॉर्म 4', font=f, fill=(215, 220, 230, 255), anchor='mm')
    # bench
    d2.rectangle([CW * 0.06, CH * 0.73, CW * 0.24, CH * 0.745], fill=SIL)
    d2.rectangle([CW * 0.06, CH * 0.69, CW * 0.24, CH * 0.70], fill=SIL)
    for x in (CW * 0.08, CW * 0.22): d2.rectangle([x, CH * 0.69, x + 10, CH * 0.79], fill=SIL)
    # Ravi
    P = rgba((CW, CH)); d3 = ImageDraw.Draw(P)
    person(d3, CW * 0.58, CH * 0.86, 520, bag=True)
    return dict(bg=bg, layers=[(to_np(L1), 0.3), (to_np(L2), 0.6), (to_np(P), 1.0)], lamp=(lx, ly - 30))

def draw_platform(S, tl, dur, gt, rnd):
    can = S['bg'].copy()
    for (L, p) in S['layers']: over(can, L, -p * 14 * tl, 0)
    lx, ly = S['lamp']
    # flicker: mostly on, random drop-outs
    fl = 1.0
    ph = (gt * 7.3) % 1.0
    if 0.6 < ph < 0.67 or (int(gt * 10) % 17 == 0): fl = 0.15
    fl *= 0.9 + 0.1 * math.sin(gt * 50)
    x = lx - 0.6 * 14 * tl
    glow(can, x, ly, 760, (255, 140, 50), 0.32 * fl, 1.4)
    glow(can, x, ly, 160, (255, 200, 120), 1.0 * fl, 1.8)
    glow(can, x, CH * 0.80, 420, (255, 130, 40), 0.18 * fl, 2.0)   # pool of light on floor
    return can, dict(rain=1.0, fog=0.35, zoom=(1.0, 1.07), shake=0.0, lampk=fl)

def scene_train():
    bg = sky((6, 10, 18), (22, 30, 40))
    hz = int(CH * 0.58)
    back = rgba((CW, CH)); d = ImageDraw.Draw(back)
    d.rectangle([0, hz, CW, CH], fill=(12, 14, 17, 255))
    for i in range(8):
        x = i * CW / 7; d.rectangle([x, hz - 600, x + 14, hz], fill=(10, 13, 18, 255))
    d.rectangle([0, hz - 610, CW, hz - 590], fill=(10, 13, 18, 255))
    # the train: long strip
    TW = CW * 3
    tr = rgba((int(TW), 700)); d = ImageDraw.Draw(tr)
    body = (38, 44, 50, 255)
    # engine at left front
    d.rounded_rectangle([0, 160, 620, 640], radius=40, fill=body)
    d.rectangle([60, 60, 300, 170], fill=body)               # cab
    d.rectangle([420, 70, 480, 170], fill=body)              # chimney
    d.rectangle([20, 640, 640, 680], fill=(8, 9, 10, 255))
    for cx in (120, 300, 480): d.ellipse([cx - 55, 600, cx + 55, 700], fill=(8, 9, 10, 255))
    x = 650
    while x < TW:
        d.rounded_rectangle([x, 120, x + 760, 640], radius=24, fill=body)
        for wx in range(int(x) + 60, int(x) + 700, 120):
            d.rectangle([wx, 230, wx + 80, 360], fill=(60, 95, 80, 255))  # dim green windows
        d.rectangle([x + 20, 640, x + 740, 680], fill=(8, 9, 10, 255))
        d.rectangle([x + 10, 128, x + 750, 140], fill=(90, 100, 110, 255))
        d.rectangle([x + 10, 520, x + 750, 530], fill=(70, 50, 30, 255))
        x += 790
    d.rectangle([0, 168, 620, 180], fill=(90, 100, 110, 255))
    trn = to_np(tr.filter(ImageFilter.GaussianBlur(1.2)))
    fore = rgba((CW, CH)); d = ImageDraw.Draw(fore)
    d.polygon([(0, CH * 0.82), (CW, CH * 0.78), (CW, CH), (0, CH)], fill=(18, 19, 22, 255))
    d.line([(0, CH * 0.82), (CW, CH * 0.78)], fill=(110, 96, 40, 255), width=8)
    return dict(bg=bg, back=to_np(back), train=trn, fore=to_np(fore), hz=hz, TW=TW)

def draw_train(S, tl, dur, gt, rnd):
    can = S['bg'].copy()
    over(can, S['back'], -6 * tl, 0)
    stop_t = 4.6
    p = ease_out(min(tl / stop_t, 1.0)) ** 1.3
    x0 = CW * 1.15 + (-CW * 0.95 - CW * 1.15) * p      # front moves from right edge to left
    y0 = S['hz'] - 580
    jit = (1 - p) * 3 * math.sin(gt * 40)
    over(can, S['train'], x0, y0 + jit)
    glow(can, x0 + 10, y0 + 330, 520, (200, 210, 220), 0.35)
    glow(can, x0 + 10, y0 + 330, 120, (255, 250, 225), 1.0)
    glow(can, x0 - 200, y0 + 380, 700, (140, 160, 180), 0.25)
    # window flicker
    over(can, S['fore'], 0, 0)
    return can, dict(rain=0.9, fog=0.75, zoom=(1.03, 1.0), shake=(1 - p) * 2.5)

def scene_tt():
    bg = sky((6, 10, 18), (16, 22, 30))
    L = rgba((CW, CH)); d = ImageDraw.Draw(L)
    body = (14, 17, 19, 255)
    d.rectangle([0, 0, CW, CH], fill=body)
    dx0, dx1, dy0, dy1 = CW * 0.30, CW * 0.72, CH * 0.20, CH * 0.86
    d.rectangle([dx0, dy0, dx1, dy1], fill=(0, 0, 0, 0))         # door opening
    for wx in (CW * 0.03, CW * 0.80):
        d.rectangle([wx, CH * 0.28, wx + CW * 0.16, CH * 0.42], fill=(48, 80, 66, 255))
    d.rectangle([dx0 - 14, dy0 - 14, dx0, dy1], fill=(40, 44, 46, 255))
    d.rectangle([dx1, dy0 - 14, dx1 + 14, dy1], fill=(40, 44, 46, 255))
    d.rectangle([0, CH * 0.86, CW, CH], fill=(10, 11, 12, 255))
    for s in range(3): d.rectangle([dx0 + 20, CH * 0.86 + s * 55, dx1 - 20, CH * 0.86 + s * 55 + 18], fill=(30, 32, 34, 255))
    inner = vgrad(CW, CH, (22, 40, 34), (8, 16, 14))
    TT = rgba((CW, CH)); d2 = ImageDraw.Draw(TT)
    person(d2, CW * 0.52, CH * 0.86, 900, cap=True, coat=True, fill=(4, 5, 6, 255))
    return dict(bg=bg, inner=inner, door=to_np(L), tt=to_np(TT), box=(dx0, dx1, dy0, dy1))

def draw_tt(S, tl, dur, gt, rnd):
    can = S['inner'].copy()
    fl = 0.75 + 0.25 * math.sin(gt * 3.1) + (0.0 if int(gt * 9) % 13 else -0.4)
    glow(can, CW * 0.5, CH * 0.25, 600, (80, 160, 120), 0.4 * fl)
    over(can, S['tt'], 0, 0)
    over(can, S['door'], 0, 0)
    # swinging lantern in TT's right hand
    ang = math.sin(gt * 1.9) * 0.25
    hx, hy = CW * 0.52 + 900 / 100 * 15, CH * 0.86 - 900 / 100 * 50
    lx, ly = hx + math.sin(ang) * 90, hy + math.cos(ang) * 90
    im = rgba((CW, CH)); d = ImageDraw.Draw(im)
    d.line([(hx, hy), (lx, ly)], fill=(5, 5, 5, 255), width=5)
    d.rounded_rectangle([lx - 26, ly, lx + 26, ly + 70], radius=8, fill=(30, 22, 12, 255))
    over(can, to_np(im.crop((int(hx - 200), int(hy - 20), int(hx + 200), int(hy + 220)))), hx - 200, hy - 20)
    k = 0.9 + 0.1 * math.sin(gt * 23)
    glow(can, lx, ly + 35, 420, (255, 150, 60), 0.45 * k, 1.5)
    glow(can, lx, ly + 35, 70, (255, 220, 150), 1.0 * k)
    return can, dict(rain=0.8, fog=0.2, zoom=(1.0, 1.08), shake=0.0)

def scene_coach():
    bg = vgrad(CW, CH, (14, 26, 24), (6, 10, 10))
    vpx, vpy = CW * 0.5, CH * 0.44
    L = rgba((CW, CH)); d = ImageDraw.Draw(L)
    # walls/ceiling perspective
    d.polygon([(0, 0), (CW, 0), (vpx + 120, vpy - 160), (vpx - 120, vpy - 160)], fill=(16, 22, 22, 255))
    d.polygon([(0, CH), (CW, CH), (vpx + 120, vpy + 140), (vpx - 120, vpy + 140)], fill=(10, 13, 13, 255))
    d.polygon([(0, 0), (vpx - 120, vpy - 160), (vpx - 120, vpy + 140), (0, CH)], fill=(18, 26, 26, 255))
    d.polygon([(CW, 0), (vpx + 120, vpy - 160), (vpx + 120, vpy + 140), (CW, CH)], fill=(18, 26, 26, 255))
    d.rectangle([vpx - 120, vpy - 160, vpx + 120, vpy + 140], fill=(30, 50, 46, 255))   # far end door
    wins = []
    for i in range(5):
        t0 = (i / 5) ** 1.4; t1 = ((i + 0.6) / 5) ** 1.4
        for side in (-1, 1):
            xa = vpx + side * (120 + (CW / 2 - 120) * (1 - t0)); xb = vpx + side * (120 + (CW / 2 - 120) * (1 - t1))
            def yy(t, a, b): return a + (b - a) * (1 - t)
            poly = [(xa, yy(t0, vpy - 120, CH * 0.22)), (xb, yy(t1, vpy - 120, CH * 0.22)),
                    (xb, yy(t1, vpy - 10, CH * 0.50)), (xa, yy(t0, vpy - 10, CH * 0.50))]
            d.polygon(poly, fill=(28, 44, 70, 255)); wins.append(poly)
    # seated passengers (heads turned to windows)
    P = rgba((CW, CH)); d2 = ImageDraw.Draw(P)
    heads = []
    for i in range(5):
        t = ((i + 0.3) / 5) ** 1.4
        sc = 0.25 + 0.95 * (1 - t)
        for side in (-1, 1):
            x = vpx + side * (120 + (CW / 2 - 200) * (1 - t))
            y = vpy + 40 + (CH * 0.62 - vpy) * (1 - t)
            d2.rounded_rectangle([x - 110 * sc, y - 40 * sc, x + 110 * sc, y + 260 * sc], radius=20 * sc, fill=(8, 11, 12, 255))  # seat back
            d2.ellipse([x - 48 * sc, y - 170 * sc, x + 48 * sc, y - 60 * sc], fill=(3, 4, 5, 255))
            d2.polygon([(x - 100 * sc, y + 30 * sc), (x + 100 * sc, y + 30 * sc), (x + 60 * sc, y - 70 * sc), (x - 60 * sc, y - 70 * sc)], fill=(3, 4, 5, 255))
            heads.append((x, y - 60 * sc, sc))
    return dict(bg=bg, room=to_np(L), people=to_np(P), wins=wins, heads=heads, lamp=(vpx, CH * 0.07))

def draw_coach(S, tl, dur, gt, rnd):
    can = S['bg'].copy()
    over(can, S['room'], 0, 0)
    # rain streaks on windows: bright moving dots inside windows
    over(can, S['people'], 0, 0)
    fl = 1.0 if int(gt * 8) % 11 else 0.3
    glow(can, S['lamp'][0], S['lamp'][1], 900, (120, 200, 160), 0.22 * fl, 1.3)
    glow(can, S['lamp'][0], S['lamp'][1], 90, (200, 255, 220), 0.8 * fl)
    # dripping water from passengers
    r2 = random.Random(5)
    for (x, y, sc) in S['heads']:
        for j in range(2):
            off = r2.uniform(-40, 40) * sc; ph = r2.random()
            u = ((tl * 0.9 + ph) % 1.0)
            yy = y + u * 320 * sc
            glow(can, x + off, yy, max(3, 9 * sc), (170, 210, 255), 0.9 * (1 - u))
    return can, dict(rain=0.0, fog=0.15, zoom=(1.0, 1.09), shake=0.0, window_rain=True)

def scene_clock():
    bg = vgrad(CW, CH, (8, 10, 14), (2, 3, 5))
    cx, cy, R = CW / 2, CH * 0.43, 380
    F = rgba((CW, CH)); d = ImageDraw.Draw(F)
    d.rounded_rectangle([cx - 150, cy - R - 330, cx + 150, cy - R + 40], radius=30, fill=(25, 22, 20, 255))  # strap
    d.rounded_rectangle([cx - 150, cy + R - 40, cx + 150, cy + R + 330], radius=30, fill=(25, 22, 20, 255))
    d.ellipse([cx - R - 40, cy - R - 40, cx + R + 40, cy + R + 40], fill=(90, 84, 70, 255))
    d.ellipse([cx - R, cy - R, cx + R, cy + R], fill=(190, 180, 158, 255))
    f = font('Hind-Bold.ttf', 70)
    for h in range(1, 13):
        a = math.radians(h * 30 - 90)
        d.text((cx + math.cos(a) * (R - 75), cy + math.sin(a) * (R - 75)), str(h), font=f, fill=(30, 26, 22, 255), anchor='mm')
    for m in range(60):
        a = math.radians(m * 6 - 90); r0 = R - (28 if m % 5 == 0 else 14)
        d.line([(cx + math.cos(a) * r0, cy + math.sin(a) * r0), (cx + math.cos(a) * (R - 4), cy + math.sin(a) * (R - 4))], fill=(40, 34, 28, 255), width=5 if m % 5 == 0 else 2)
    def hand(ang, L, w, col):
        a = math.radians(ang - 90)
        d.line([(cx - math.cos(a) * 40, cy - math.sin(a) * 40), (cx + math.cos(a) * L, cy + math.sin(a) * L)], fill=col, width=w)
    hand((2 + 47 / 60) * 30, R * 0.5, 20, (20, 18, 16, 255))
    hand(47 * 6, R * 0.78, 13, (20, 18, 16, 255))
    face = F.filter(ImageFilter.GaussianBlur(0.6))
    # water drops on glass
    G = rgba((CW, CH)); dg = ImageDraw.Draw(G)
    r = random.Random(4)
    for _ in range(40):
        a = r.uniform(0, 6.28); rr = r.uniform(0, R * 0.95); s = r.uniform(6, 22)
        x, y = cx + math.cos(a) * rr, cy + math.sin(a) * rr
        dg.ellipse([x - s, y - s, x + s, y + s], fill=(230, 240, 255, 70))
        dg.ellipse([x - s * 0.4, y - s * 0.6, x, y - s * 0.2], fill=(255, 255, 255, 160))
    return dict(bg=bg, face=to_np(face), glass=to_np(G), c=(cx, cy, R))

def draw_clock(S, tl, dur, gt, rnd):
    can = S['bg'].copy()
    over(can, S['face'], 0, 0)
    cx, cy, R = S['c']
    im = rgba((2 * R, 2 * R)); d = ImageDraw.Draw(im)
    # second hand: ticks normally for first ~2.4s, then stuck twitching at 12s mark
    stuck_at = 2.2
    if tl < stuck_at: sec = int(tl * 1.0) * 6 + 30
    else: sec = 30 + int(stuck_at) * 6 + (1.5 if int(gt * 6) % 2 else -0.5)
    a = math.radians(sec - 90)
    d.line([(R - math.cos(a) * 60, R - math.sin(a) * 60), (R + math.cos(a) * R * 0.88, R + math.sin(a) * R * 0.88)], fill=(170, 20, 20, 255), width=6)
    d.ellipse([R - 18, R - 18, R + 18, R + 18], fill=(170, 20, 20, 255))
    over(can, to_np(im), cx - R, cy - R)
    over(can, S['glass'], 0, 0)
    glow(can, cx - R * 0.45, cy - R * 0.5, 260, (255, 255, 255), 0.10)
    return can, dict(rain=0.25, fog=0.0, zoom=(1.0, 1.16), shake=0.0, tick=sec)

def scene_ask():
    bg = vgrad(CW, CH, (10, 12, 18), (3, 4, 6))
    hd = rgba((CW, CH)); d = ImageDraw.Draw(hd)
    c = (2, 2, 3, 255)
    cx, cy = CW * 0.56, CH * 0.44
    d.ellipse([cx - 230, cy - 290, cx + 230, cy + 260], fill=c)          # head
    d.polygon([(cx - 230, cy - 10), (cx - 275, cy + 40), (cx - 230, cy + 70)], fill=c)  # nose (facing left)
    d.polygon([(cx - 200, cy + 150), (cx - 120, cy + 300), (cx + 120, cy + 320), (cx + 160, cy + 150)], fill=c)  # jaw/beard
    d.polygon([(cx - 250, cy - 190), (cx + 260, cy - 210), (cx + 230, cy - 360), (cx - 200, cy - 360)], fill=c)  # cap
    d.polygon([(cx - 330, cy - 170), (cx - 200, cy - 200), (cx - 200, cy - 160)], fill=c)  # peak
    d.polygon([(cx - 160, cy + 260), (cx + 200, cy + 260), (cx + 600, CH), (cx - 600, CH)], fill=c)  # shoulders
    edge = hd.split()[3].filter(ImageFilter.GaussianBlur(14))
    rim = Image.merge('RGBA', [Image.new('L', (CW, CH), 255), Image.new('L', (CW, CH), 140), Image.new('L', (CW, CH), 50),
                               ImageChops.subtract(edge.filter(ImageFilter.MaxFilter(9)), hd.split()[3])])
    return dict(bg=bg, head=to_np(hd), rim=to_np(rim), eye=(cx - 120, cy - 60))

def draw_ask(S, tl, dur, gt, rnd):
    can = S['bg'].copy()
    glow(can, CW * 0.15, CH * 0.75, 900, (255, 120, 40), 0.28 * (0.9 + 0.1 * math.sin(gt * 19)), 1.4)
    over(can, S['rim'], 0, 0, 0.9)
    over(can, S['head'], 0, 0)
    ex, ey = S['eye']
    k = ease((tl - 1.2) / 1.0)
    glow(can, ex, ey, 26, (220, 230, 255), 0.9 * k)
    return can, dict(rain=0.3, fog=0.25, zoom=(1.02, 1.14), shake=0.0)

def scene_bridge():
    bg = vgrad(CW, CH, (30, 28, 26), (60, 55, 48))
    hz = int(CH * 0.56)
    L = rgba((CW, CH)); d = ImageDraw.Draw(L)
    d.rectangle([0, hz, CW, CH], fill=(36, 34, 30, 255))
    for i in range(30):   # river ripples
        y = hz + 20 + i * 30
        d.line([(0, y), (CW, y + 6)], fill=(60, 56, 50, 255), width=2)
    pc = (14, 13, 12, 255)
    deck = hz - 260
    d.rectangle([0, deck, CW * 0.38, deck + 34], fill=pc)
    d.rectangle([CW * 0.66, deck, CW, deck + 34], fill=pc)
    for x0, x1 in ((0, CW * 0.38), (CW * 0.66, CW)):
        n = 4
        for i in range(n):
            a = x0 + (x1 - x0) * i / n; b = x0 + (x1 - x0) * (i + 1) / n
            d.line([(a, deck), ((a + b) / 2, deck - 200), (b, deck)], fill=pc, width=10)
            d.line([(a, deck - 200 if i else deck), (b, deck - 200)], fill=pc, width=10)
    for x in (CW * 0.2, CW * 0.80): d.rectangle([x - 30, deck + 30, x + 30, hz + 40], fill=pc)
    # broken hanging pieces
    d.polygon([(CW * 0.38, deck), (CW * 0.43, deck + 200), (CW * 0.41, deck + 210), (CW * 0.37, deck + 34)], fill=pc)
    d.polygon([(CW * 0.66, deck), (CW * 0.6, deck + 160), (CW * 0.62, deck + 170), (CW * 0.67, deck + 34)], fill=pc)
    # coaches falling into water
    T = rgba((CW, CH)); d2 = ImageDraw.Draw(T)
    for (x, y, a, w) in ((CW * 0.52, hz + 10, 58, 330), (CW * 0.36, hz + 60, -25, 360)):
        im = rgba((w, 140)); di = ImageDraw.Draw(im)
        di.rounded_rectangle([0, 0, w - 1, 139], radius=12, fill=pc)
        for wx in range(20, w - 40, 60): di.rectangle([wx, 30, wx + 34, 70], fill=(90, 80, 60, 255))
        im = im.rotate(a, expand=True)
        T.alpha_composite(im, (int(x - im.width / 2), int(y - im.height / 2)))
    d2.rectangle([0, hz + 70, CW, CH], fill=(0, 0, 0, 0))
    T2 = to_np(T)
    W2 = rgba((CW, CH)); d3 = ImageDraw.Draw(W2)
    d3.rectangle([0, hz + 70, CW, CH], fill=(34, 32, 28, 200))
    return dict(bg=bg, L=to_np(L), T=T2, water=to_np(W2), hz=hz)

def bolt(d, x, y0, y1, r):
    x0 = x; pts = [(x, y0)]
    y = y0
    while y < y1:
        y += r.uniform(40, 90); x += r.uniform(-60, 60); pts.append((x, y))
    d.line(pts, fill=(255, 255, 255, 255), width=8)
    d.line(pts, fill=(255, 255, 255, 120), width=22)

FLASHES = (0.35, 2.0, 3.6)
def draw_bridge(S, tl, dur, gt, rnd):
    can = S['bg'].copy()
    fk = 0.0
    for f0 in FLASHES:
        if 0 <= tl - f0 < 0.5:
            u = tl - f0; fk = max(fk, (1.0 if u < 0.08 or 0.14 < u < 0.2 else 0.35) * (1 - u / 0.5))
    if fk > 0.05:
        im = rgba((CW, CH)); d = ImageDraw.Draw(im)
        r = random.Random(int(sum(f for f in FLASHES if tl > f) * 100))
        bolt(d, r.uniform(CW * 0.2, CW * 0.8), 0, S['hz'] - 300, r)
        over(can, to_np(im.filter(ImageFilter.GaussianBlur(2))), 0, 0, fk)
        can += fk * 0.45
    over(can, S['L'], 0, 0)
    sink = ease(tl / dur) * 40
    over(can, S['T'], 0, sink)
    over(can, S['water'], 0, 0)
    return can, dict(rain=0.9, fog=0.3, zoom=(1.12, 1.02), shake=1.5 if fk > 0.3 else 0.0, sepia=True, flash=fk)

def scene_door():
    out = vgrad(CW, CH, (10, 16, 30), (30, 40, 60))
    hz = int(CH * 0.50)
    out[hz:] = vgrad(CW, CH - hz, (24, 34, 52), (6, 9, 16))
    fr = rgba((CW, CH)); d = ImageDraw.Draw(fr)
    c = (8, 10, 12, 255)
    d.rectangle([0, 0, CW, CH * 0.12], fill=c); d.rectangle([0, CH * 0.88, CW, CH], fill=c)
    d.rectangle([0, 0, CW * 0.12, CH], fill=c); d.rectangle([CW * 0.88, 0, CW, CH], fill=c)
    d.rectangle([CW * 0.86, CH * 0.3, CW * 0.88, CH * 0.7], fill=(60, 62, 64, 255))  # grab bar
    door = rgba((int(CW * 0.78), int(CH * 0.78))); dd = ImageDraw.Draw(door)
    dd.rectangle([0, 0, door.width, door.height], fill=(22, 25, 27, 255))
    dd.rectangle([door.width * 0.2, door.height * 0.08, door.width * 0.8, door.height * 0.3], fill=(40, 60, 80, 255))
    dd.rectangle([door.width * 0.85, door.height * 0.45, door.width * 0.9, door.height * 0.55], fill=(80, 80, 80, 255))
    return dict(out=out, frame=to_np(fr), door=to_np(door), hz=hz)

def draw_door(S, tl, dur, gt, rnd):
    can = S['out'].copy()
    hz = S['hz']
    mx, my = CW * 0.63, CH * 0.24
    glow(can, mx, my, 400, (150, 170, 210), 0.35)
    glow(can, mx, my, 95, (235, 240, 255), 1.0, 0.6)
    # shimmering moon path on water
    for i in range(70):
        y = hz + 8 + (i ** 1.35) * 4.2
        if y > CH: break
        w = 30 + i * 5 * (0.7 + 0.3 * math.sin(gt * 2 + i * 1.7))
        x = mx + math.sin(gt * 1.3 + i * 0.9) * 18
        add(can, np.full((3, int(w), 3), 0.55 * (1 - i / 80), np.float32), x - w / 2, y)
    # door slides left
    op = ease_out(tl / 1.4)
    over(can, S['door'], CW * 0.11 - op * CW * 0.80, CH * 0.11)
    over(can, S['frame'], 0, 0)
    return can, dict(rain=0.5, fog=0.35, zoom=(1.0, 1.12), shake=0.0, rock=True)

NAMES = [("1", "रामप्रसाद", "14-08-1996"), ("2", "सुनीता देवी", "14-08-1996"), ("3", "मोहन लाल", "14-08-1996"),
         ("4", "अब्दुल करीम", "14-08-1996"), ("5", "गीता", "14-08-1996"), ("6", "हरिओम शर्मा", "14-08-1996"),
         ("7", "कमला", "14-08-1996"), ("8", "", "")]
def scene_register():
    tex = noise_tex(CW, CH, 6, 9, 1.5)[..., None]
    big = noise_tex(CW, CH, 200, 11, 60)[..., None]
    paper = np.array([0.80, 0.72, 0.56], np.float32) * (0.85 + 0.15 * tex) * (0.8 + 0.25 * big)
    im = rgba((CW, CH)); d = ImageDraw.Draw(im)
    hf = font('Hind-Bold.ttf', 58); kf = font('Kalam-Bold.ttf', 64)
    d.text((CW / 2, CH * 0.055), 'यात्री रजिस्टर', font=font('Hind-Bold.ttf', 84), fill=(60, 30, 20, 255), anchor='mm')
    d.text((CW / 2, CH * 0.095), 'प्लेटफ़ॉर्म 4', font=hf, fill=(80, 50, 30, 255), anchor='mm')
    top = CH * 0.125; rh = 128
    cols = (CW * 0.07, CW * 0.20, CW * 0.64, CW * 0.95)
    for i in range(len(NAMES) + 1):
        d.line([(cols[0], top + i * rh), (cols[3], top + i * rh)], fill=(90, 110, 150, 255), width=3)
    for x in cols: d.line([(x, top - rh * 0.0), (x, top + rh * len(NAMES))], fill=(150, 60, 60, 255), width=3)
    for c, txt in ((0, 'क्र.'), (1, 'नाम'), (2, 'दिनांक')):
        pass
    for i, (n, nm, dt) in enumerate(NAMES):
        y = top + i * rh + rh / 2
        d.text(((cols[0] + cols[1]) / 2, y), n, font=kf, fill=(30, 30, 60, 230), anchor='mm')
        if nm:
            d.text((cols[1] + 30, y), nm, font=kf, fill=(25, 28, 55, 225), anchor='lm')
            d.text((cols[2] + 20, y), dt, font=font('Kalam-Bold.ttf', 52), fill=(25, 28, 55, 215), anchor='lm')
    ink = to_np(im.filter(ImageFilter.GaussianBlur(0.7)))
    # the new name (revealed with a wipe)
    nm = rgba((CW, CH)); dn = ImageDraw.Draw(nm)
    y = top + 7 * rh + rh / 2
    dn.text((cols[1] + 30, y), 'रवि', font=font('Kalam-Bold.ttf', 96), fill=(150, 10, 10, 255), anchor='lm')
    dn.text((cols[2] + 20, y), '15-12-2026', font=font('Kalam-Bold.ttf', 52), fill=(150, 10, 10, 235), anchor='lm')
    bbox = nm.getbbox()
    return dict(paper=paper, ink=ink, name=to_np(nm), nbox=bbox, focus_y=y)

def draw_register(S, tl, dur, gt, rnd):
    can = S['paper'].copy()
    over(can, S['ink'], 0, 0)
    reveal_start = dur - 1.75
    u = ease((tl - reveal_start) / 0.9)
    if u > 0:
        rgb, al = S['name']
        x0, y0, x1, y1 = S['nbox']
        xc = int(x0 + (x1 - x0) * u)
        part = (rgb[:, :xc], al[:, :xc])
        over(can, part, 0, 0)
    # morning light from top-left
    glow(can, CW * 0.05, CH * 0.05, 1600, (255, 230, 190), 0.18, 1.2)
    zoom = (1.0, 1.12)
    return can, dict(rain=0.0, fog=0.0, zoom=zoom, shake=0.0, focus=(CW * 0.5, S['focus_y']), warm=True)

def scene_end():
    return dict(bg=vgrad(CW, CH, (4, 4, 6), (12, 6, 6)))
def draw_end(S, tl, dur, gt, rnd):
    can = S['bg'].copy()
    glow(can, CW / 2, CH * 0.72, 140 + 30 * math.sin(gt * 3), (255, 240, 200), 0.5)
    glow(can, CW / 2, CH * 0.72, 600, (120, 20, 20), 0.35)
    return can, dict(rain=0.6, fog=0.4, zoom=(1.0, 1.05), shake=0.0)

SCENE_FUNCS = {'hook': (scene_hook, draw_hook), 'platform': (scene_platform, draw_platform), 'train': (scene_train, draw_train),
               'tt': (scene_tt, draw_tt), 'coach': (scene_coach, draw_coach), 'clock': (scene_clock, draw_clock),
               'ask': (scene_ask, draw_ask), 'bridge': (scene_bridge, draw_bridge), 'door': (scene_door, draw_door),
               'register': (scene_register, draw_register), 'end': (scene_end, draw_end)}

# ---------- captions -------------------------------------------------------
CAP_FONT = None
def build_chunks(lines):
    """split each caption into word chunks with times"""
    chunks = []
    for ln in lines:
        words = ln['cap'].split()
        wts = [max(1, len(w.strip('".,?!'))) for w in words]
        tot = sum(wts); t = ln['start']; span = ln['end'] - ln['start']
        wt = []
        for w, k in zip(words, wts):
            d = span * k / tot; wt.append((w, t, t + d)); t += d
        cur = []; clen = 0
        for item in wt:
            L = len(item[0])
            if cur and (clen + L > 17 or len(cur) >= 4):
                chunks.append(dict(sid=ln['sid'], words=cur)); cur = []; clen = 0
            cur.append(item); clen += L + 1
        if cur: chunks.append(dict(sid=ln['sid'], words=cur))
    for i, c in enumerate(chunks):
        c['t0'] = c['words'][0][1]
        nxt = chunks[i + 1]['words'][0][1] if i + 1 < len(chunks) else c['words'][-1][2] + 1.0
        c['t1'] = min(nxt, c['words'][-1][2] + 0.6)
    return chunks

def text_img(spans, f, stroke=8, gap=18):
    """spans: list of (text, color). returns RGBA image of one line"""
    widths = [f.getlength(t) for t, _ in spans]
    sw = f.getlength(' ')
    asc, desc = f.getmetrics()
    tw = int(sum(widths) + sw * (len(spans) - 1)) + 2 * stroke + 20
    th = asc + desc + 2 * stroke + 40
    im = rgba((tw, th)); d = ImageDraw.Draw(im)
    x = stroke + 10
    for (t, col), w in zip(spans, widths):
        d.text((x, stroke + 20), t, font=f, fill=col, stroke_width=stroke, stroke_fill=(0, 0, 0, 255))
        x += w + sw
    sh = im.split()[3].filter(ImageFilter.GaussianBlur(10))
    shadow = Image.merge('RGBA', [Image.new('L', im.size, 0)] * 3 + [sh.point(lambda v: v * 0.8)])
    shadow.alpha_composite(im)
    return shadow

CAP_CACHE = {}
def caption_layer(chunk, t):
    if t < chunk['t0'] or t >= chunk['t1']: return None
    words = chunk['words']
    active = max([i for i, w in enumerate(words) if t >= w[1]] or [0])
    key = (id(chunk), active)
    if key not in CAP_CACHE:
        spans = [(w[0], (255, 214, 40, 255) if i == active else (255, 255, 255, 255)) for i, w in enumerate(words)]
        f = CAP_FONT
        im = text_img(spans, f)
        if im.width > W - 120:
            s = (W - 120) / im.width; im = im.resize((int(im.width * s), int(im.height * s)), Image.LANCZOS)
        if len(CAP_CACHE) > 60: CAP_CACHE.clear()
        CAP_CACHE[key] = to_np(im)
    L = CAP_CACHE[key]
    age = t - chunk['t0']
    pop = 1.0 if age > 0.12 else 0.85 + 1.25 * age
    return L, pop

# ---------- title cards (hook / end) ---------------------------------------
TITLE_CACHE = {}
def title(key, text, size, color, fname='Hind-Bold.ttf', stroke=10):
    if key not in TITLE_CACHE:
        im = text_img([(text, color)], font(fname, size), stroke=stroke)
        if im.width > W - 80:
            s = (W - 80) / im.width; im = im.resize((int(im.width * s), int(im.height * s)), Image.LANCZOS)
        TITLE_CACHE[key] = to_np(im)
    return TITLE_CACHE[key]

def place(dst, L, cy, k=1.0, scale=1.0, cx=W / 2):
    rgb, al = L
    if scale != 1.0:
        h, w = al.shape[:2]
        nw, nh = max(1, int(w * scale)), max(1, int(h * scale))
        rgb = np.asarray(Image.fromarray((np.clip(rgb, 0, 1) * 255).astype(np.uint8)).resize((nw, nh), Image.BILINEAR), np.float32) / 255
        al = np.asarray(Image.fromarray((al[..., 0] * 255).astype(np.uint8)).resize((nw, nh), Image.BILINEAR), np.float32)[..., None] / 255
    h, w = al.shape[:2]
    over(dst, (rgb, al), cx - w / 2, cy - h / 2, k)

# ---------- frame assembly -------------------------------------------------
class Renderer:
    def __init__(self, tl):
        global CAP_FONT
        CAP_FONT = font('Hind-Bold.ttf', 92)
        self.tl = tl; self.fx = FX(); self.cache = {}
        self.chunks = build_chunks([l for l in tl['lines'] if l['sid'] not in ('hook', 'end')])
        self.hook_line = [l for l in tl['lines'] if l['sid'] == 'hook'][0]
        self.end_line = [l for l in tl['lines'] if l['sid'] == 'end'][0]
    def scene(self, sid):
        if sid not in self.cache:
            if len(self.cache) > 3: self.cache.pop(next(iter(self.cache)))
            self.cache[sid] = SCENE_FUNCS[sid][0]()
        return self.cache[sid]
    def scene_frame(self, sc, t):
        sid = sc['sid']; S = self.scene(sid)
        tl = t - sc['start']; dur = sc['end'] - sc['start']
        rnd = random.Random(int(t * FPS))
        can, o = SCENE_FUNCS[sid][1](S, tl, dur, t, rnd)
        # camera
        z0, z1 = o.get('zoom', (1, 1)); z = z0 + (z1 - z0) * ease(tl / dur)
        cw, ch = CW / z / M * 1.0, CH / z / M
        fx_, fy_ = o.get('focus', (CW / 2, CH / 2))
        cx = CW / 2 + (fx_ - CW / 2) * (z - 1) * 2.2; cy = CH / 2 + (fy_ - CH / 2) * (z - 1) * 2.2
        sh = o.get('shake', 0)
        if sh: cx += rnd.uniform(-sh, sh) * 4; cy += rnd.uniform(-sh, sh) * 4
        if o.get('rock'): cy += math.sin(t * 1.4) * 10; cx += math.sin(t * 0.9) * 6
        x0 = min(max(cx - cw / 2, 0), CW - cw); y0 = min(max(cy - ch / 2, 0), CH - ch)
        img = Image.fromarray((np.clip(can, 0, 1) * 255).astype(np.uint8))
        img = img.resize((W, H), Image.BILINEAR, box=(x0, y0, x0 + cw, y0 + ch))
        f = np.asarray(img, np.float32) / 255.0
        # fog
        fg = o.get('fog', 0)
        if fg:
            off = int((t * 35) % W)
            f += self.fx.fog[:, off:off + W] * np.array([0.30, 0.36, 0.42], np.float32) * fg * 0.55
        # rain
        rn = o.get('rain', 0)
        if rn:
            r = self.fx.rain[int(t * FPS) % len(self.fx.rain)]
            tint = np.array([0.65, 0.72, 0.85], np.float32)
            if 'lampk' in o: tint = tint + np.array([0.4, 0.22, 0.05], np.float32) * o['lampk']
            f += r * tint * rn * 0.55
        if o.get('window_rain'):
            r = self.fx.rain[int(t * FPS * 0.5) % len(self.fx.rain)]
            f += r * np.array([0.3, 0.4, 0.6], np.float32) * 0.25
        # grade
        if o.get('sepia'):
            lum = f @ np.array([0.3, 0.59, 0.11], np.float32)
            f = lum[..., None] * np.array([1.08, 0.92, 0.70], np.float32)
            # scratches
            for _ in range(rnd.randint(0, 3)):
                x = rnd.randint(0, W - 1); f[:, x:x + 2] += 0.25
            f *= 0.92 + 0.08 * rnd.random()
        elif o.get('warm'):
            f = f * np.array([1.02, 0.98, 0.92], np.float32)
        else:
            lum = f @ np.array([0.3, 0.59, 0.11], np.float32)
            f = f * 0.85 + lum[..., None] * np.array([0.08, 0.16, 0.20], np.float32)  # teal shadows
        return f
    def frame(self, n):
        t = n / FPS
        scs = self.tl['scenes']
        i = max(j for j, s in enumerate(scs) if s['start'] <= t + 1e-6)
        f = self.scene_frame(scs[i], t)
        XF = 0.30
        if i + 1 < len(scs) and scs[i + 1]['start'] - t < XF:  # crossfade into next
            pass
        if i > 0 and t - scs[i]['start'] < XF:
            k = ease((t - scs[i]['start']) / XF)
            prev = self.scene_frame(scs[i - 1], t)
            f = prev * (1 - k) + f * k
            f *= 1 - 0.35 * math.sin(math.pi * k)       # dip
        # global fades
        f *= ease(t / 0.25) if t < 0.25 else 1.0
        tot = self.tl['total']
        if t > tot - 0.4: f *= ease((tot - t) / 0.4)
        # vignette + grain
        f *= self.fx.vig
        g = self.fx.grain[n % 6]
        gimg = np.asarray(Image.fromarray(((g * 0.1 + 0.5).clip(0, 1) * 255).astype(np.uint8)).resize((W, H), Image.NEAREST), np.float32) / 255 - 0.5
        f += gimg[..., None] * 0.07
        self.overlays(f, t, scs[i]['sid'])
        return (np.clip(f, 0, 1) * 255).astype(np.uint8)
    def overlays(self, f, t, sid):
        # hook title
        hl = self.hook_line
        if t < hl['end'] + 0.25:
            k = ease(t / 0.2)
            place(f, title('h1', 'रात 2:47...', 150, (255, 40, 30, 255), stroke=12), H * 0.22, k, 1.0 + 0.04 * math.sin(t * 4))
            span = hl['end'] - hl['start']
            if t > hl['start'] + span * 0.40:
                place(f, title('h2', 'प्लेटफ़ॉर्म 4 पर', 104, (255, 255, 255, 255)), H * 0.64, ease((t - hl['start'] - span * 0.40) / 0.2))
            if t > hl['start'] + span * 0.55:
                place(f, title('h3', 'वो ट्रेन', 104, (255, 255, 255, 255)), H * 0.70, ease((t - hl['start'] - span * 0.55) / 0.2))
            if t > hl['start'] + span * 0.72:
                kk = ease((t - hl['start'] - span * 0.72) / 0.15)
                place(f, title('h4', 'नहीं आनी चाहिए थी', 112, (255, 214, 40, 255)), H * 0.765, kk, 1.25 - 0.25 * kk)
        el = self.end_line
        if t >= el['start'] - 0.1:
            u = t - el['start']
            jit = (random.Random(int(t * 30)).uniform(-6, 6) if int(t * 5) % 7 == 0 else 0)
            place(f, title('e1', 'क्या रवि बच पाया?', 120, (255, 40, 30, 255), stroke=12), H * 0.32, ease(u / 0.25), 1.0, W / 2 + jit)
            if u > 1.1: place(f, title('e2', 'पार्ट 2 चाहिए?', 104, (255, 255, 255, 255)), H * 0.47, ease((u - 1.1) / 0.25))
            if u > 1.9:
                kk = ease((u - 1.9) / 0.25)
                place(f, title('e3', 'कमेंट करो', 120, (255, 214, 40, 255)), H * 0.555, kk, 1.2 - 0.2 * kk)
                # bouncing arrow
                ay = H * 0.63 + 14 * math.sin(t * 8)
                im = rgba((120, 120)); d = ImageDraw.Draw(im)
                d.polygon([(20, 30), (100, 30), (60, 100)], fill=(255, 214, 40, 255), outline=(0, 0, 0, 255))
                over(f, to_np(im), W / 2 - 60, ay - 60, kk)
            return
        for c in self.chunks:
            r = caption_layer(c, t)
            if r:
                L, pop = r
                place(f, L, H * 0.665, 1.0, pop)

def main():
    tl = json.load(open(sys.argv[1]))
    out = sys.argv[2]
    mode = sys.argv[3] if len(sys.argv) > 3 else 'video'
    R = Renderer(tl)
    if mode == 'stills':
        for t in [float(x) for x in sys.argv[4].split(',')]:
            Image.fromarray(R.frame(int(t * FPS))).save(f"{out}/still_{t:05.2f}.jpg", quality=88)
        return
    # chunk render: frames [a,b)
    a, b = int(sys.argv[4]), int(sys.argv[5])
    p = subprocess.Popen(['ffmpeg', '-y', '-loglevel', 'error', '-f', 'rawvideo', '-pix_fmt', 'rgb24', '-s', f'{W}x{H}', '-r', str(FPS),
                          '-i', '-', '-c:v', 'libx264', '-preset', 'medium', '-crf', '17', '-pix_fmt', 'yuv420p', out], stdin=subprocess.PIPE)
    for n in range(a, b):
        p.stdin.write(R.frame(n).tobytes())
    p.stdin.close(); p.wait()

if __name__ == '__main__':
    main()
