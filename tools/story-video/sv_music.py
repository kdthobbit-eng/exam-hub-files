# Horror score + sound effects + final mix for story-video.
#   python3 sv_music.py tl.json voice.wav out_mix.wav
# All sounds are made here with maths (no samples), so there is no copyright on them.
import json, sys, os, subprocess, numpy as np, soundfile as sf
from scipy.signal import butter, sosfilt, fftconvolve, resample_poly
SR = 44100

def run(tl, voice_wav, out_wav, work):
    T = tl['total']; N = int((T + 1) * SR)
    rng = np.random.default_rng(11)
    bufs = {k: [np.zeros(N), np.zeros(N)] for k in ('m', 's', 'v')}
    def tt(d): return np.arange(int(max(0.01, d) * SR)) / SR
    def put(sig, t, g=1.0, pan=0.0, b='m'):
        i = int(t * SR); n = min(len(sig), N - i)
        if n <= 0 or i < 0: return
        L, R = bufs[b]; L[i:i+n] += sig[:n] * g * (1 - max(0, pan)); R[i:i+n] += sig[:n] * g * (1 + min(0, pan))
    def put2(sl, sr_, t, g=1.0, b='m'):
        i = int(t * SR); n = min(len(sl), N - i)
        if n > 0 and i >= 0: L, R = bufs[b]; L[i:i+n] += sl[:n] * g; R[i:i+n] += sr_[:n] * g
    def env(n, a, r):
        e = np.ones(n); na, nr = min(n, int(a * SR)), min(n, int(r * SR))
        if na: e[:na] = np.linspace(0, 1, na) ** 2
        if nr: e[-nr:] *= np.linspace(1, 0, nr) ** 1.5
        return e
    def bp(x, lo, hi): return sosfilt(butter(2, [lo, hi], 'bp', fs=SR, output='sos'), x)
    def lp(x, f): return sosfilt(butter(2, f, 'lp', fs=SR, output='sos'), x)
    def hp(x, f): return sosfilt(butter(2, f, 'hp', fs=SR, output='sos'), x)
    def norm(x): return x / (np.abs(x).max() + 1e-9)
    def mkir(sec, decay, seed):
        r = np.random.default_rng(seed); n = int(sec * SR)
        ir = r.standard_normal(n) * np.exp(-np.arange(n) / SR * decay); ir = lp(ir, 4500); ir[:int(0.012 * SR)] = 0
        return ir / np.sqrt((ir ** 2).sum())
    IRL, IRR = mkir(4.0, 1.4, 1), mkir(4.0, 1.4, 2)
    def verb(x, wet=0.4):
        return x * (1 - wet) + fftconvolve(x, IRL)[:len(x)] * wet * 0.9, x * (1 - wet) + fftconvolve(x, IRR)[:len(x)] * wet * 0.9
    def saw(f, t, nh=24): ph = 2 * np.pi * f * t; return sum(np.sin(k * ph) / k for k in range(1, nh + 1) if k * f < 9000)

    scs = tl['scenes']; lines = tl['lines']
    kinds = lambda k: [s for s in scs if s['kind'] == k]
    scares = [s['start'] + 0.2 for s in kinds('scare')]
    stares = [l['start'] for l in lines if l.get('stare')]
    grabs = [s['grab'] for s in kinds('hand') if s.get('grab')]
    ghosts = [l for l in lines if l.get('ghost')]
    end_l = next((l for l in lines if l['kind'] == 'end'), None)
    hook_s = next((s for s in scs if s['kind'] == 'hook'), None)
    hits = sorted(scares + grabs)
    tA = tt(T + 1)
    GATE = np.ones(len(tA))
    for t0 in hits:   # music drops to silence just before each big hit
        a, b = int((t0 - 0.4) * SR), int((t0 + 0.05) * SR); fa = int(0.08 * SR)
        if a > fa: GATE[a:b] = 0; GATE[a - fa:a] = np.minimum(GATE[a - fa:a], np.linspace(1, 0, fa))
    # tension curve: rises toward each hit, relaxes after
    tens = np.full(len(tA), 0.55)
    for t0 in hits:
        tens += 0.6 * np.clip(1 - np.abs(tA - t0) / 8.0, 0, 1) ** 2
    tens = np.clip(tens, 0.4, 1.3)
    # 1. room tone
    rt = hp(lp(np.cumsum(rng.standard_normal(len(tA))) * 0.02, 260), 30)
    put(norm(rt) * 0.5 + 0.02 * np.sin(2 * np.pi * 50 * tA), 0, 0.10, b='s')
    # 2. drone with a filter that opens with the tension
    d = saw(55, tA, 40) * 0.6 + saw(55.4, tA, 40) * 0.6 + saw(82.5, tA, 30) * 0.3
    cut = 200 + 600 * (tens - 0.4); out = np.zeros_like(d); B = 4096
    for i in range(0, len(d), B):
        sos = butter(2, cut[i], 'lp', fs=SR, output='sos'); seg = sosfilt(sos, d[max(0, i - 2048):i + B]); out[i:i+B] = seg[-len(d[i:i+B]):]
    dl, dr = verb(norm(out) * env(len(out), 3, 3), 0.35)
    put2(dl * tens * GATE, dr * tens * GATE, 0, 0.30)
    # 3. low string pad, A minor - F - D minor - E (with a rub)
    chords = [(110.0, 130.8, 164.8), (87.3, 110.0, 130.8), (73.4, 87.3, 110.0), (82.4, 87.3, 123.5)]
    tq, k = 1.0, 0
    while tq < T:
        dur = 6.0; x = tt(dur + 2); sig = np.zeros(len(x))
        for f in chords[k % 4]:
            for det in (-0.004, 0.0, 0.005): sig += saw(f * (1 + det), x, 20) * (1 + 0.15 * np.sin(2 * np.pi * 5.2 * x + f))
        l_, r_ = verb(norm(lp(sig, 1400) * env(len(x), 2.0, 2.5)), 0.5)
        i0 = int(tq * SR); g = 0.15 * float(tens[min(i0, len(tens) - 1)])
        gl = GATE[i0:i0 + len(l_)]; gl = np.pad(gl, (0, max(0, len(l_) - len(gl))), constant_values=1)
        put2(l_ * gl, r_ * gl, tq, g); tq += dur; k += 1
    # 4. high eerie harmonics in the second half
    h0 = T * 0.55; x = tt(T - h0)
    hv = sum(np.sin(2 * np.pi * np.cumsum(f * (1 + 0.04 * x / x[-1]) * (1 + 0.004 * np.sin(2 * np.pi * 6 * x))) / SR) for f in (1318.5, 1396.9, 1480.0))
    hl, hr = verb(hv * env(len(x), 2.5, 1.5), 0.6); put2(hl, hr, h0, 0.03)
    # 5. music box for the start and the end
    notes = [659.25, 587.33, 523.25, 493.88, 523.25, 440.0, 415.3, 440.0]
    def mbox(t0, t1, g):
        t_, k = t0, 0
        while t_ < t1:
            f = notes[k % 8] * (1 + 0.006 * np.sin(k)); x = tt(1.8)
            s = (np.sin(2 * np.pi * f * x) + 0.35 * np.sin(2 * np.pi * 2.76 * f * x) + 0.12 * np.sin(2 * np.pi * 5.4 * f * x)) * np.exp(-x * 2.6)
            l_, r_ = verb(s, 0.55); put2(l_, r_, t_, g); t_ += 0.58 + 0.05 * np.sin(k * 1.7); k += 1
    mbox(0.3, (scs[1]['start'] if len(scs) > 1 else 4) + 4.0, 0.09)
    if end_l: mbox(end_l['start'] + 0.2, T - 0.4, 0.10)
    # 6. heartbeat, speeding up toward the last hit
    hb0 = next((s['start'] for s in scs if s['kind'] in ('descend', 'water')), T * 0.55)
    hb1 = (max(hits) - 0.4) if hits else (end_l['start'] if end_l else T - 2)
    def beat(f=48): x = tt(0.22); return np.sin(2 * np.pi * np.cumsum(f + 40 * np.exp(-x * 30)) / SR) * np.exp(-x * 18)
    tq, per = hb0, 0.95
    while tq < hb1:
        if not any(h - 0.5 < tq < h + 0.3 for h in hits): put(beat(), tq, 0.55); put(beat(44), tq + 0.24, 0.35)
        tq += per; per = max(0.46, per * 0.982)
    # 7. risers and 8. stingers
    def riser(dd):
        x = tt(dd); f = 160 * (8 ** (x / dd))
        return norm(np.sin(2 * np.pi * np.cumsum(f) / SR) * (x / dd) ** 2 * 0.6 + bp(rng.standard_normal(len(x)), 600, 7000) * (x / dd) ** 3)
    def boom(dd=3.0): x = tt(dd); f = 62 * np.exp(-x * 1.2) + 26; return norm(np.sin(2 * np.pi * np.cumsum(f) / SR) * np.exp(-x * 1.3))
    def brass(dd=2.2): x = tt(dd); return norm(lp(sum(saw(f, x, 14) for f in (110, 116.5, 155.6, 164.8, 233.1)), 2200)) * env(len(x), 0.01, dd * 0.85)
    def screech(dd=1.8):
        x = tt(dd); f = 900 + 1500 * (x / dd) ** 0.5
        return norm(np.sin(2 * np.pi * np.cumsum(f * (1 + 0.02 * np.sin(2 * np.pi * 9 * x))) / SR) + 0.4 * bp(rng.standard_normal(len(x)), 2500, 8000)) * env(len(x), 0.005, dd * 0.8)
    for t0 in scares: l_, r_ = verb(riser(3.4), 0.3); put2(l_, r_, t0 - 0.4 - 3.4, 0.22); put(boom(), t0, 0.9); l_, r_ = verb(brass(), 0.45); put2(l_, r_, t0, 0.35)
    for t0 in grabs: l_, r_ = verb(riser(3.6), 0.3); put2(l_, r_, t0 - 0.35 - 3.6, 0.24); put(boom(), t0, 1.0); l_, r_ = verb(brass(), 0.45); put2(l_, r_, t0, 0.4); l_, r_ = verb(screech(), 0.4); put2(l_, r_, t0, 0.22)
    for t0 in stares: l_, r_ = verb(riser(1.8), 0.3); put2(l_, r_, t0 - 1.8, 0.12); put(boom(), t0, 0.5); l_, r_ = verb(screech(), 0.4); put2(l_, r_, t0, 0.10)
    if end_l: put(boom(), end_l['start'] + 1.0, 0.7)
    if hook_s: put(boom(), 0.25, 0.6)
    for g in ghosts:
        x = tt(g['end'] - g['start'] + 1.5)
        ch = sum(np.sin(2 * np.pi * f * x) * (0.5 + 0.5 * np.sin(2 * np.pi * 0.7 * x + f)) for f in (110, 164.8, 174.6))
        l_, r_ = verb(lp(ch, 1500) * env(len(x), 0.6, 1.2), 0.7); put2(l_, r_, g['start'] - 0.2, 0.07)
    # ---- sound effects per scene
    def drip(): x = tt(0.25); f = 1400 * np.exp(-x * 9) + 600; return verb(np.sin(2 * np.pi * np.cumsum(f) / SR) * np.exp(-x * 25), 0.6)
    def step(): x = tt(0.35); s = lp(rng.standard_normal(len(x)), 900) * np.exp(-x * 30) + 0.6 * np.sin(2 * np.pi * 75 * x) * np.exp(-x * 22); return verb(norm(s), 0.55)
    for s in scs:
        a, b, k = s['start'], s['end'], s['kind']; n = int((b - a) * SR)
        if n < SR // 4: continue
        if k in ('well', 'water', 'end', 'descend'):
            tq = a + 0.6
            while tq < b: l_, r_ = drip(); put2(l_, r_, tq, 0.10, b='s'); tq += rng.uniform(1.3, 2.6)
        if k in ('night', 'fog', 'hook', 'end', 'well'):
            w = norm(bp(rng.standard_normal(n), 180, 900)) * (0.6 + 0.4 * np.sin(2 * np.pi * 0.13 * tt(b - a)))
            put(w * env(n, 0.8, 0.8), a, 0.06, b='s')
        if k in ('night', 'well'):
            x = tt(b - a); c = np.sin(2 * np.pi * 4400 * x) * (np.sin(2 * np.pi * 28 * x) > 0.3) * (np.sin(2 * np.pi * 0.9 * x) > -0.2)
            put(c * env(len(x), 0.5, 0.5), a, 0.008, pan=-0.3, b='s')
        if k == 'flash':
            cr = np.zeros(n); idx = rng.integers(0, n, int((b - a) * 60)); cr[idx] = rng.uniform(-1, 1, len(idx)); put(lp(cr, 6000) * env(n, 0.2, 0.3), a, 0.12, b='s')
        if k == 'descend':
            tq = a + 0.4
            while tq < b - 0.3: l_, r_ = step(); put2(l_, r_, tq, 0.3, b='s'); tq += 0.85
        if k == 'hand':
            x = tt(1.2); put(norm(lp(rng.standard_normal(len(x)), 3000) * np.exp(-x * 4)), a + (b - a) * 0.2, 0.35, b='s')
            g0 = s.get('grab')
            if g0:
                x = tt(1.8); ic = np.zeros(len(x)); idx = rng.integers(0, len(x), 900); ic[idx] = rng.uniform(-1, 1, 900)
                put(bp(ic, 2500, 9000) * np.linspace(1, 0, len(x)), g0 + 0.05, 0.6, b='s')
        if k == 'room':
            x = tt(0.3); put(np.sin(2 * np.pi * 2600 * x) * np.exp(-x * 30), a + 0.5, 0.08, b='s')   # cup clink
    # ---- voice (ghost lines darker, with long echo)
    v, vsr = sf.read(voice_wav); v = v.mean(1) if v.ndim > 1 else v
    v = resample_poly(v, SR, vsr); vt = np.zeros(N); i0 = int(tl.get('voice_offset', 0) * SR); vt[i0:i0 + len(v)] = v[:N - i0]
    for g in ghosts:
        a, b = int(g['start'] * SR), int((g['end'] + 0.15) * SR); seg = vt[a:b].copy(); vt[a:b] = 0
        dark = lp(resample_poly(seg, 25, 23)[:len(seg)], 3500); w = verb(dark, 0.7)
        put2(w[0], w[1], g['start'], 0.95, b='v')
    vv = verb(vt, 0.14); put2(vv[0], vv[1], 0, 1.0, b='v')
    os.makedirs(work, exist_ok=True); Tn = int(T * SR); P = {}
    for k in ('m', 's', 'v'):
        M = np.stack(bufs[k], 1)[:Tn]; P[k] = os.path.join(work, k + '.wav'); sf.write(P[k], M / (np.abs(M).max() + 1e-9) * 0.9, SR)
    fc = ("[0:a]loudnorm=I=-16:TP=-2:LRA=9,asplit=2[v][vsc];[1:a]loudnorm=I=-19:TP=-3:LRA=12[m0];"
          "[m0][vsc]sidechaincompress=threshold=0.04:ratio=3:attack=30:release=450:makeup=1[m];[2:a]loudnorm=I=-23:TP=-3:LRA=15[s];"
          "[v][m][s]amix=inputs=3:normalize=0,alimiter=limit=0.89,loudnorm=I=-14:TP=-1.5:LRA=11[o]")
    subprocess.run(['ffmpeg', '-y', '-loglevel', 'error', '-i', P['v'], '-i', P['m'], '-i', P['s'], '-filter_complex', fc, '-map', '[o]', '-ar', '44100', out_wav], check=True)

if __name__ == '__main__':
    tl = json.load(open(sys.argv[1])); run(tl, sys.argv[2], sys.argv[3], os.path.join(os.path.dirname(os.path.abspath(sys.argv[3])), 'stems'))
