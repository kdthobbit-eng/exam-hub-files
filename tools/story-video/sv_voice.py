# Voice: clean a recorded voice, get word times (faster-whisper), or make a voice with edge-tts.
import os, json, subprocess, asyncio, difflib, re
import numpy as np, soundfile as sf
from sv_story import norm

def sh(*a): subprocess.run(a, check=True)

def clean_own(src, dst, tempo=1.10):
    """noise cut, EQ, light compression, faster speech without pitch change, trims silence at both ends."""
    af = ("highpass=f=85,lowpass=f=11000,afftdn=nr=14:nf=-62:tn=1,equalizer=f=280:t=q:w=1.2:g=-2.5,"
          "equalizer=f=3200:t=q:w=1.5:g=3,equalizer=f=120:t=q:w=1:g=1.5,"
          "acompressor=threshold=-24dB:ratio=3:attack=8:release=120:makeup=4,"
          f"atempo={tempo:.3f},"
          "silenceremove=start_periods=1:start_threshold=-45dB:start_silence=0.15,"
          "areverse,silenceremove=start_periods=1:start_threshold=-45dB:start_silence=0.25,areverse,afade=t=in:d=0.04")
    sh('ffmpeg', '-y', '-loglevel', 'error', '-i', src, '-af', af, '-ac', '1', '-ar', '24000', dst)

def whisper_words(wav, prompt='', model_name=None):
    from faster_whisper import WhisperModel
    m = WhisperModel(model_name or os.environ.get('SV_WHISPER', 'small'), device='cpu', compute_type='int8')
    segs, _ = m.transcribe(wav, language='hi', word_timestamps=True, vad_filter=True, initial_prompt=prompt[:220], beam_size=5)
    out = []
    for s in segs:
        for w in (s.words or []):
            t = w.word.strip()
            if t: out.append((t, float(w.start), float(w.end)))
    return out

def align(script, heard, total):
    """script: list of spoken words; heard: list of (word, t0, t1). Returns [(t0, t1)] per script word."""
    A = [norm(w) for w in script]; B = [norm(w) for w, _, _ in heard]
    times = [None] * len(script)
    sm = difflib.SequenceMatcher(None, A, B, autojunk=False)
    for op, a0, a1, b0, b1 in sm.get_opcodes():
        if op == 'equal':
            for k in range(a1 - a0): times[a0 + k] = (heard[b0 + k][1], heard[b0 + k][2])
        elif op == 'replace':
            t0, t1 = heard[b0][1], heard[b1 - 1][2]; ln = [max(1, len(A[i])) for i in range(a0, a1)]; tot = sum(ln); t = t0
            for i, L in zip(range(a0, a1), ln):
                d = (t1 - t0) * L / tot; times[i] = (t, t + d); t += d
    # fill words that were not heard: spread them between known neighbours
    i = 0; n = len(times)
    while i < n:
        if times[i] is None:
            j = i
            while j < n and times[j] is None: j += 1
            t0 = times[i - 1][1] if i > 0 else 0.0
            t1 = times[j][0] if j < n else total
            ln = [max(1, len(A[k])) for k in range(i, j)]; tot = sum(ln); t = t0
            for k, L in zip(range(i, j), ln):
                d = (t1 - t0) * L / tot; times[k] = (t, t + d); t += d
            i = j
        else: i += 1
    matched = sum(1 for op in sm.get_opcodes() if op[0] == 'equal' for _ in range(op[2] - op[1]))
    return times, matched / max(1, len(script))

def pause_split(wav, script):
    """no whisper: spread words over the speech, using pauses (fallback)."""
    y, sr = sf.read(wav); y = y if y.ndim == 1 else y.mean(1)
    hop = sr // 100; e = np.array([np.sqrt(np.mean(y[i:i + hop] ** 2)) for i in range(0, len(y), hop)])
    speech = e > (np.percentile(e, 30) * 2.5)
    st = np.where(speech)[0]; t0, t1 = st[0] / 100, st[-1] / 100
    ln = [max(1, len(norm(w))) for w in script]; tot = sum(ln); t = t0; out = []
    for L in ln:
        d = (t1 - t0) * L / tot; out.append((t, t + d)); t += d
    return out

VOICES = {None: ('hi-IN-MadhurNeural', '-6%', '-6Hz'), 'f': ('hi-IN-SwaraNeural', '-10%', '-10Hz'), 'm2': ('hi-IN-MadhurNeural', '+6%', '+10Hz')}

async def _edge_line(text, voice, rate, pitch, mp3):
    import edge_tts
    try: c = edge_tts.Communicate(text, voice, rate=rate, pitch=pitch, boundary='WordBoundary')
    except TypeError: c = edge_tts.Communicate(text, voice, rate=rate, pitch=pitch)
    words = []
    with open(mp3, 'wb') as f:
        async for ch in c.stream():
            if ch['type'] == 'audio': f.write(ch['data'])
            elif ch['type'] == 'WordBoundary':
                words.append((ch['text'], ch['offset'] / 1e7, (ch['offset'] + ch['duration']) / 1e7))
    return words

def edge_voice(utts, workdir, out_wav, gap=0.35):
    """utts: list of dicts with 'spoken', 'speaker', 'pause_after'. Builds one wav; returns per-utterance (offset, words)."""
    os.makedirs(workdir, exist_ok=True); sr = 24000; parts = []; info = []; t = 0.3
    parts.append(np.zeros(int(0.3 * sr)))
    for i, u in enumerate(utts):
        v, rate, pitch = VOICES.get(u.get('speaker'), VOICES[None])
        mp3 = os.path.join(workdir, f'u{i:03d}.mp3'); wav = mp3[:-4] + '.wav'
        words = asyncio.run(_edge_line(u['spoken'], v, rate, pitch, mp3))
        sh('ffmpeg', '-y', '-loglevel', 'error', '-i', mp3, '-ac', '1', '-ar', str(sr), wav)
        y, _ = sf.read(wav)
        parts.append(y); info.append((t, words, len(y) / sr)); t += len(y) / sr
        g = gap + u.get('pause_after', 0.0); parts.append(np.zeros(int(g * sr))); t += g
    sf.write(out_wav, np.concatenate(parts), sr)
    return info
