# Generic renderer: timeline JSON -> 1080x1920 frames piped to ffmpeg.
#   python3 sv_render.py tl.json out.mp4 video A B     (frames A..B-1)
#   python3 sv_render.py tl.json outdir stills 1.0,5.5
import sys, os, json, math, random, subprocess
import numpy as np
from PIL import Image, ImageDraw
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from sv_scenes import *
import sv_scenes as SC

class Rend:
    def __init__(self, tl):
        SC.CAPF = font('Hind-Bold.ttf', 86)
        self.tl = tl; self.fx = R0.FX(); self.cache = {}
        self.lines = tl['lines']; self.scs = tl['scenes']
        self.chunks = []
        for l in self.lines:
            if l['kind'] in ('hook', 'end', 'scare'): continue
            for c in l['chunks']:
                ws = c['shown'].split(); wt = [max(1, len(w.strip('".,?!'))) for w in ws]; tot = sum(wt) or 1
                t0 = c['start']; span = max(0.2, c['end'] - c['start']); words = []
                for w, k in zip(ws, wt):
                    d = span * k / tot; words.append((w, t0, t0 + d)); t0 += d
                self.chunks.append(dict(words=words, t0=c['start'], t1=c['end']))
        for i, c in enumerate(self.chunks):
            nxt = self.chunks[i + 1]['t0'] if i + 1 < len(self.chunks) else c['t1'] + 0.6
            c['t1'] = min(nxt, c['t1'] + 0.45)
        rd = random.Random(21)
        self.dust = [(rd.uniform(0, W), rd.uniform(0, H), rd.uniform(-8, 8), rd.uniform(-14, -3), rd.uniform(2, 6), rd.uniform(0, 6.28)) for _ in range(70)]
        self.env = {}
        for l in self.lines:
            if l.get('env'): self.env[id(l)] = l['env']
    def get(self, k, fn):
        if k not in self.cache:
            if len(self.cache) > 6: self.cache.pop(next(iter(self.cache)))
            self.cache[k] = fn()
        return self.cache[k]
    def flick(self, t): return 0.86 + 0.08 * math.sin(t * 23) + 0.06 * math.sin(t * 37 + 1.3)
    def sc_lines(self, sc): return [self.lines[i] for i in sc['lines']]
    def speaking(self, sc, t, quoted_only=True):
        for l in self.sc_lines(sc):
            if l['start'] <= t < l['end'] and (l.get('quoted') or not quoted_only): return l
        return None
    def mouth(self, l, t):
        e = l.get('env')
        if not e: return 0.4 * abs(math.sin(t * 14))
        i = int((t - l['start']) * 50); return float(e[min(max(i, 0), len(e) - 1)])

    def scene(self, si, t, n):
        sc = self.scs[si]; kind = sc['kind']
        u = t - sc['start']; dur = max(0.1, sc['end'] - sc['start']); p = clamp(u / dur)
        rnd = random.Random(n); fl = self.flick(t); seed = sc.get('seed', si)
        if kind == 'hook':
            can, (cx, cy) = self.get('td', topdown_img)
            return grade(cam(can, 1.0 + 0.30 * ease(p), cx, cy), 'cold'), dict(fog=0.6)
        if kind == 'well':
            can, P = self.get(('well', seed % 3), lambda: well_img(0.0, amb=0.34, seed=3 + seed % 3))
            can = can.copy()
            red = clamp((p - 0.55) / 0.3) * (0.85 + 0.15 * math.sin(t * 6)) if sc.get('omen') else 0
            if red > 0:
                x, y = P(0, step_d(NSTEP - 1) + 0.075, step_h(NSTEP - 1)); glow(can, x, y, CW * 0.28, (255, 40, 25), 0.9 * red)
            return grade(cam(can, 1.0 + 0.16 * ease(p), CW / 2, CH * 0.42), 'cold'), dict(fog=0.7)
        if kind == 'flash':
            fi = lerp(4, 26, clamp(p / 0.8)); lk = clamp(1 - (p - 0.82) / 0.1) * fl; fa = clamp(1 - (p - 0.88) / 0.1)
            can, P = well_img(0.0, figure=(fi, fa, lk), amb=0.30, seed=4)
            f = grade(cam(can, 1.04 + 0.10 * ease(p), CW / 2, CH * 0.5), 'sepia')
            for _ in range(rnd.randint(0, 3)):
                x = rnd.randint(0, W - 2); f[:, x:x + 2] += 0.18
            f *= 0.9 + 0.1 * rnd.random()
            return f, dict(label=sc.get('label'))
        if kind == 'room':
            can, (dx, dy, S_) = self.get('room', dadi_img); can = can.copy()
            sp = self.speaking(sc, t)
            tilt = 0.6 * math.sin(t * 3.1) * (1 if sp else 0.2)
            L = rgba((CW, CH)); d = ImageDraw.Draw(L); dadi_head(d, dx, dy, S_, tilt)
            cxp, cyp = dx - 230 * S_, dy - 230 * S_
            d.line([(dx - 80 * S_, dy - 270 * S_), (cxp + 30, cyp + 10)], fill=(12, 8, 6, 255), width=int(46 * S_))
            d.polygon([(cxp - 40, cyp - 45), (cxp + 40, cyp - 45), (cxp + 28, cyp + 40), (cxp - 28, cyp + 40)], fill=(150, 80, 40, 255))
            over(can, to_np(L))
            for j in range(3):
                for s_ in range(14):
                    yy = cyp - 60 - s_ * 22 - ((t * 40) % 22); xx = cxp - 15 + j * 15 + 18 * math.sin(s_ * 0.6 + t * 2 + j)
                    glow(can, xx, yy, 26, (200, 190, 180), 0.05 * (1 - s_ / 14))
            can *= light_map(CH, CW, [(CW * 0.24, CH * 0.415, CW * 0.55, 1.6 * fl, LAMP)], (0.32, 0.27, 0.24))
            glow(can, CW * 0.24, CH * 0.418, 46 * fl, (255, 200, 120), 1.0)
            return grade(cam(can, 1.02 + 0.10 * ease(p), CW * 0.6, CH * 0.45), 'warm'), {}
        if kind in ('night', 'fog'):
            can, gy = self.get('night', mohan_img); can = can.copy()
            lx, ly = CW * 0.36 - CH * 0.38 * 0.15, CH * 0.90 - CH * 0.38 * 0.48
            if kind == 'night':
                L = rgba((CW, CH)); d = ImageDraw.Draw(L)
                bob = 10 * abs(math.sin(t * 14)) if self.speaking(sc, t, False) and p < 0.5 else 0
                person(d, CW * 0.36, CH * 0.90, CH * 0.38, fill=(4, 4, 6, 255))
                person(d, CW * 0.66, CH * 0.905 - bob, CH * 0.40, fill=(4, 4, 6, 255))
                over(can, to_np(L))
                can *= light_map(CH, CW, [(lx, ly, CW * 0.5, 1.2 * fl, LAMP)], (0.55, 0.6, 0.7))
                over(can, lant(0.45, fl), lx - 58, ly - 40); glow(can, lx, ly + 30, 60, (255, 200, 120), 0.9 * fl)
            else:
                can *= light_map(CH, CW, [(CW * 0.5, CH * 0.75, CW * 0.6, 0.7 * fl, LAMP)], (0.55, 0.6, 0.7))
            return grade(cam(can, 1.03 + 0.08 * ease(p), CW / 2, CH * 0.6), 'cold'), dict(fog=0.4 if kind == 'night' else 1.0)
        if kind == 'descend':
            camc = 6 + ease(p) * (NSTEP - 9) + math.sin(u * 3.5) * 0.15
            can, P = well_img(camc, size=(W, H), amb=0.30, sky=False, seed=3)
            sw = math.sin(t * 2.4) * 18
            can *= light_map(H, W, [(W * 0.55, H * 0.86, W * 1.0, 1.6 * fl, LAMP)], (1, 1, 1)) * 0.75
            # light rays from the lantern
            if 'rays' not in self.cache:
                yy, xx = np.mgrid[0:H // 4, 0:W // 4].astype(np.float32)
                self.cache['rays'] = (xx, yy)
            xx, yy = self.cache['rays']
            ang = np.arctan2(yy - H * 0.86 / 4, xx - (W * 0.62 + sw) / 4)
            ry = (0.5 + 0.5 * np.sin(ang * 23 + t * 0.6)) * (0.5 + 0.5 * np.sin(ang * 9 - t * 0.4))
            dist = np.sqrt((yy - H * 0.86 / 4) ** 2 + (xx - W * 0.62 / 4) ** 2) / (H / 4)
            ray = np.clip(ry ** 3 * np.exp(-dist * 2.2), 0, 1)
            ray = np.asarray(Image.fromarray((ray * 255).astype(np.uint8)).resize((W, H), Image.BILINEAR), np.float32)[..., None] / 255
            can += ray * np.array([0.35, 0.22, 0.10], np.float32) * fl
            over(can, lant(1.1, fl), W * 0.62 - 143 + sw, H * 0.80)
            glow(can, W * 0.62 + sw, H * 0.80 + 250, 170, (255, 190, 110), 0.7 * fl)
            return grade(can, 'cold'), dict(fog=0.3)
        if kind == 'scare':
            can, P = self.get('wsc', lambda: well_img(NSTEP - 3, size=(W, H), amb=0.12, sky=False)); can = can.copy()
            glow(can, W / 2, H * 0.62, W * 0.7, (255, 20, 10), 0.75 * (0.8 + 0.2 * math.sin(t * 9)))
            f = cam(can, 1.0 + 0.25 * ease_out(p), W / 2, H * 0.6, shake=8 if u < 0.5 else 0, rnd=rnd)
            return grade(f, 'none'), dict(big=sc.get('big'), ab=clamp(1 - u / 0.6))
        if kind in ('water', 'end'):
            f = water_base(t, 1.0 if kind == 'water' else 1.6)
            o = {}
            if kind == 'water':
                fk = clamp((p - 0.12) / 0.2)
                sp = self.speaking(sc, t)
                m = self.mouth(sp, t) if sp else 0.0
                g = clamp((t - sp['start']) / 1.5) if sp else (0.35 * clamp((p - 0.7) / 0.2) if sc.get('omen') else 0.0)
                rgb, al = face(m, g)
                over(f, (rgb * np.array([0.55, 0.85, 0.80], np.float32), al * 0.85), W / 2 - rgb.shape[1] / 2, H * 0.43 - rgb.shape[0] / 2, fk)
                if sc.get('locket'):
                    rise = ease(clamp((p - 0.15) / 0.3))
                    if rise > 0:
                        x, y = fist_locket(f, W * 0.76, lerp(H * 1.10, H * 0.52, rise), t, 0.95)
                        glow(f, x - 20, y - 20, 40, (255, 255, 255), 0.3 + 0.3 * math.sin(t * 7))
                f = ripple(f, t, 8)
                glow(f, W * 0.80, H * 0.88, 220, LAMP, 0.35 * fl)
                f *= light_map(H, W, [(W * 0.5, H * 0.45, W * 0.7, 0.4, (90, 140, 130))], (0.75, 0.8, 0.82))
                f[int(H * 0.93):] = f[int(H * 0.93):] * 0.2 + np.array([0.12, 0.11, 0.10], np.float32)
                # blink + stare: on lines marked "blink" the screen eyelids close, then the face zooms
                for l in self.sc_lines(sc):
                    if l.get('blink'):
                        bk = clamp(1 - abs(t - (l['end'] - 0.3)) / 0.22)
                        if bk > 0:
                            lid = int(H * 0.5 * ease(bk)); f[:lid] *= 0.02; f[H - lid:] *= 0.02
                    if l.get('stare') and t >= l['start'] - 0.1:
                        f = cam(f, 1.0 + 0.45 * ease_out((t - l['start'] + 0.1) / 0.5), W / 2, H * 0.40); o['ab'] = clamp(1 - (t - l['start']) / 0.6)
                f = cam(f, 1.0 + 0.10 * ease(p), W / 2, H * 0.45)
            return grade(f, 'cold'), o
        if kind == 'hand':
            rise = ease(clamp((p - 0.2) / 0.35)); tg = sc['end'] - 1.6
            grip = ease(clamp((t - tg) / 0.22))
            f = water_base(t, 1.8); f = ripple(f, t, 12 + 10 * rise, speed=4)
            shake = 16 * clamp(1 - (t - tg) / 1.4) if t > tg else 2; sh = rnd.uniform(-shake, shake)
            wx, wy = wrist_arm(f, t, 1.0, sh)
            dy = (t - tg) ** 2 * 1400 if t > tg + 0.15 else 0
            over(f, lant(0.85, fl * (clamp(1 - (t - tg) / 1.6) if t > tg else 1)), wx - 110 + sh, H * 0.585 + dy)
            if rise > 0:
                if grip < 0.5:
                    hr = hand(0.0)
                    im = Image.fromarray((np.clip(hr[0] / np.maximum(hr[1], 1e-3), 0, 1) * 255).astype(np.uint8))
                    im.putalpha(Image.fromarray((hr[1][..., 0] * 255).astype(np.uint8)))
                    im = im.resize((420, 660)).rotate(-38, expand=True, resample=Image.BICUBIC)
                    tx, ty = lerp(-W * 0.2, wx - 60, rise), lerp(H * 1.25, wy + 40, rise)
                    over(f, to_np(im), tx - im.width * 0.62, ty - im.height * 0.18, 0.95)
                else:
                    L = rgba((W, H)); d = ImageDraw.Draw(L); c, ol = (186, 210, 224, 255), (60, 90, 110, 255)
                    d.polygon([(wx - 260 + sh, H * 1.05), (wx - 120 + sh, H * 1.05), (wx + 10 + sh, wy + 80), (wx - 110 + sh, wy + 60)], fill=c, outline=ol)
                    for j in range(4):
                        y = wy - 30 + j * 34; d.rounded_rectangle([wx - 105 + sh, y, wx + 105 + sh, y + 30], radius=15, fill=c, outline=ol, width=4)
                    d.rounded_rectangle([wx - 120 + sh, wy + 20, wx - 40 + sh, wy + 140], radius=30, fill=c, outline=ol, width=4)
                    over(f, to_np(L))
            f *= light_map(H, W, [(wx, H * 0.68, W * 0.8, 1.2 * fl * (1 if t < tg + 0.8 else 0.35), LAMP)], (0.55, 0.65, 0.75))
            fr = clamp((t - tg + 0.3) / 1.5)
            if fr > 0:
                v = 1 - self.fx.vig[..., 0] / self.fx.vig.max(); f += (v[..., None] ** 1.5) * np.array([0.7, 0.85, 1.0], np.float32) * fr * 1.2
            f += clamp(1 - abs(t - tg) / 0.15) * 0.7
            return grade(cam(f, 1.0 + 0.12 * grip, W / 2, H * 0.47), 'cold'), dict(ab=clamp(1 - abs(t - tg) / 0.5))
        return np.zeros((H, W, 3), np.float32), {}

    def frame(self, n):
        t = n / FPS; scs = self.scs
        i = max(j for j, s in enumerate(scs) if s['start'] <= t + 1e-6)
        f, o = self.scene(i, t, n); kind = scs[i]['kind']
        XF = {'scare': 0.18, 'hand': 0.40}.get(kind, 0.75)
        if i > 0 and t - scs[i]['start'] < XF:
            k = ease((t - scs[i]['start']) / XF)
            pf, _ = self.scene(i - 1, t, n)
            f = pf * (1 - k) + f * k; f *= 1 - 0.18 * math.sin(math.pi * k)
            if kind == 'scare': f += np.array([0.9, 0.15, 0.08], np.float32) * math.sin(math.pi * k) * 0.8
            else:
                lk = math.sin(math.pi * k)
                glow(f, lerp(-0.2 * W, 1.2 * W, k), H * 0.32, W * 0.95, (255, 140, 70), 0.30 * lk, 1.6)
                glow(f, lerp(1.1 * W, -0.1 * W, k), H * 0.78, W * 0.7, (90, 140, 255), 0.16 * lk, 1.6)
        if kind not in ('hook', 'end'):
            for (x0, y0, vx, vy, r, ph) in self.dust:
                glow(f, (x0 + vx * t * 3) % W, (y0 + vy * t * 3) % H, r * 3, (255, 225, 190), 0.10 + 0.08 * math.sin(t * 1.7 + ph))
        f *= 1.0 + 0.025 * math.sin(t * 17.3) * math.sin(t * 5.1)
        f *= ease(t / 0.3) if t < 0.3 else 1.0
        tot = self.tl['total']
        if t > tot - 0.5: f *= ease((tot - t) / 0.5)
        fg = o.get('fog', 0)
        if fg:
            off = int((t * 30) % W); off2 = int((-t * 18) % W)
            f += self.fx.fog[:, off:off + W] * np.array([0.22, 0.28, 0.32], np.float32) * fg * 0.5
            f += self.fx.fog[::-1, off2:off2 + W] * np.array([0.18, 0.22, 0.26], np.float32) * fg * 0.3
        f *= self.fx.vig
        # handheld drift
        f = cam(f, 1.025, W / 2 + 9 * math.sin(t * 0.7), H / 2 + 11 * math.sin(t * 0.53 + 1))
        ab = o.get('ab', 0)
        if ab > 0.02:   # chromatic split on scares
            s = int(10 * ab); f[..., 0] = np.roll(f[..., 0], s, 1); f[..., 2] = np.roll(f[..., 2], -s, 1)
        g = self.fx.grain[n % 6]
        gi = np.asarray(Image.fromarray(((g * 0.1 + 0.5).clip(0, 1) * 255).astype(np.uint8)).resize((W, H), Image.NEAREST), np.float32) / 255 - 0.5
        f += gi[..., None] * 0.08
        self.overlays(f, t, scs[i], o)
        return (np.clip(f, 0, 1) * 255).astype(np.uint8)

    def overlays(self, f, t, sc, o):
        kind = sc['kind']; tl = self.tl
        hk = next((l for l in self.lines if l['kind'] == 'hook'), None)
        if hk and t < hk['end'] + 0.4:
            parts = hk['title_parts']; span = hk['end'] - hk['start']
            place(f, ttl('h1', parts[0], 150, (255, 45, 35, 255), 'Amita-Bold.ttf', 12), H * 0.20, ease(t / 0.25), 1.0 + 0.03 * math.sin(t * 4))
            if len(parts) > 1 and t > hk['start'] + span * 0.38:
                place(f, ttl('h2', parts[1], 112, (255, 255, 255, 255)), H * 0.68, ease((t - hk['start'] - span * 0.38) / 0.2))
            if len(parts) > 2 and t > hk['start'] + span * 0.62:
                kk = ease((t - hk['start'] - span * 0.62) / 0.18)
                place(f, ttl('h3', parts[2], 120, (255, 214, 40, 255)), H * 0.765, kk, 1.25 - 0.25 * kk)
            return
        if kind != 'end' and tl.get('series'):
            place(f, ttl('ser', tl['series'], 50, (230, 225, 215, 255), stroke=6), H * 0.055, 0.85)
        if o.get('label') and t - sc['start'] < 3.5:
            place(f, ttl('lb' + o['label'], o['label'], 92, (235, 210, 160, 255), 'Kalam-Bold.ttf', 8), H * 0.16, ease((t - sc['start'] - 0.2) / 0.4))
        if o.get('big'):
            jit = random.Random(int(t * 30)).uniform(-5, 5)
            place(f, ttl('big' + o['big'], o['big'], 210, (255, 40, 30, 255), 'RozhaOne-Regular.ttf', 12), H * 0.36, 1.0, 1.0 + 0.06 * math.sin(t * 10), W / 2 + jit)
        el = next((l for l in self.lines if l['kind'] == 'end'), None)
        if el and (kind == 'end' or t >= el['start'] - 0.1):
            u = t - el['start']; parts = el['title_parts']
            if u > -0.1:
                jit = random.Random(int(t * 30)).uniform(-6, 6) if int(t * 5) % 6 == 0 else 0
                place(f, ttl('e1', parts[0], 130, (255, 45, 35, 255), 'Amita-Bold.ttf', 12), H * 0.36, ease(u / 0.3), 1.0, W / 2 + jit)
            if len(parts) > 1 and u > 1.0:
                place(f, ttl('e2', parts[1], 110, (255, 255, 255, 255)), H * 0.50, ease((u - 1.0) / 0.3))
            if tl.get('follow') and u > 2.1:
                kk = ease((u - 2.1) / 0.3)
                place(f, ttl('e3', tl['follow'], 76, (255, 214, 40, 255)), H * 0.60, kk, 1.15 - 0.15 * kk)
            return
        if kind == 'scare': return
        for c in self.chunks:
            r = caption(c, t)
            if r: place(f, r[0], H * 0.75, 1.0, r[1])

def main():
    tl = json.load(open(sys.argv[1])); out = sys.argv[2]; mode = sys.argv[3]
    R = Rend(tl)
    if mode == 'stills':
        for t in [float(x) for x in sys.argv[4].split(',')]:
            Image.fromarray(R.frame(int(round(t * FPS)))).save(f"{out}/still_{t:05.2f}.jpg", quality=85)
        return
    a, b = int(sys.argv[4]), int(sys.argv[5])
    p = subprocess.Popen(['ffmpeg', '-y', '-loglevel', 'error', '-f', 'rawvideo', '-pix_fmt', 'rgb24', '-s', f'{W}x{H}', '-r', str(FPS),
                          '-i', '-', '-c:v', 'libx264', '-preset', 'medium', '-crf', '21', '-pix_fmt', 'yuv420p', out], stdin=subprocess.PIPE)
    for n in range(a, b): p.stdin.write(R.frame(n).tobytes())
    p.stdin.close(); p.wait()

if __name__ == '__main__': main()
