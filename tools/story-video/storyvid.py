#!/usr/bin/env python3
"""कहानी-वीडियो: कहानी की फ़ाइल (और चाहें तो आपकी रिकॉर्ड की आवाज़) से 9:16 डरावनी वीडियो।

  storyvid.py kahani.txt -o video.mp4                 # एज की हिंदी आवाज़ से
  storyvid.py kahani.txt --awaaz meri.aac -o v.mp4     # आपकी आवाज़ से (साफ़ करके, 1.10 गुना तेज़)
"""
import argparse, json, os, sys, subprocess, shutil, tempfile, re
import numpy as np, soundfile as sf
HERE = os.path.dirname(os.path.abspath(__file__)); sys.path.insert(0, HERE)
import sv_story as ST
import sv_voice as SV

def log(*a): print(*a, flush=True)

def build(args):
    meta, lines = ST.parse(args.kahani)
    work = args.work or tempfile.mkdtemp(prefix='sv_'); os.makedirs(work, exist_ok=True)
    # utterances in speaking order: hook, lines, end
    utts = []
    if meta['hook']:
        hk = ' '.join(meta['hook']); toks, sp = ST.tokens(hk)
        utts.append(dict(kind='hook', toks=toks, spoken=sp, title_parts=[p.rstrip('।') for p in meta['hook']], pause_after=0.25))
    for l in lines:
        utts.append(dict(kind='scare' if l['kind'] == 'scare' else 'line', line=l, toks=l['toks'], spoken=l['spoken'], speaker=l['speaker'],
                         pause_after=0.45 if l['kind'] == 'scare' or l.get('stare') else (0.15 if l['toks'][-1][0].endswith(('।', '...', '?')) else 0.0)))
    if meta['end']:
        en = ' '.join(meta['end']); toks, sp = ST.tokens(en)
        utts.append(dict(kind='end', toks=toks, spoken=sp, title_parts=[p.rstrip('।') for p in meta['end']], pause_after=0))
    # ---- voice + word times
    voice = os.path.join(work, 'voice.wav')
    if args.awaaz:
        log('1/5 आपकी आवाज़ साफ़ हो रही है...')
        SV.clean_own(args.awaaz, voice, args.tempo)
        total = sf.info(voice).duration
        script = [w for u in utts for w, _ in u['toks']]
        if args.words:
            heard = [tuple(x) for x in json.load(open(args.words))]
        else:
            log('2/5 आपके बोले शब्द पहचाने जा रहे हैं (कुछ मिनट)...')
            try: heard = SV.whisper_words(voice, prompt=' '.join(u['spoken'] for u in utts))
            except Exception as e:
                log('   ⚠️ शब्द पहचानने वाला औज़ार नहीं चला:', e); heard = []
        if heard:
            times, ratio = SV.align(script, heard, total); log(f'   {int(ratio * 100)}% शब्द सीधे मिले')
        else:
            times = SV.pause_split(voice, script); log('   ठहराव के हिसाब से समय बाँटा गया')
        k = 0
        for u in utts:
            u['times'] = times[k:k + len(u['toks'])]; k += len(u['toks'])
        off = 0.45
    else:
        log('1/5 एज की हिंदी आवाज़ बन रही है...')
        info = SV.edge_voice(utts, os.path.join(work, 'tts'), voice)
        for u, (t0, words, dur) in zip(utts, info):
            sw = [w for w, _ in u['toks']]
            if words:
                tms, _ = SV.align(sw, [(w, a + t0, b + t0) for w, a, b in words], t0 + dur)
            else:
                tms = [(t0 + dur * i / len(sw), t0 + dur * (i + 1) / len(sw)) for i in range(len(sw))]
            u['times'] = tms
        off = 0.0
        log('2/5 (शब्दों का समय एज से मिल गया)')
    # ---- timeline
    tl_lines = []; scenes = []
    for u in utts:
        tms = u['times']; st, en = tms[0][0] + off, tms[-1][1] + off
        chunks = []
        for grp in ST.chunk_line(u['toks']):
            shown = ' '.join(u['toks'][i][1] for i in grp if u['toks'][i][1]).replace('।', '').replace(',', '').strip()
            if not shown: continue
            chunks.append(dict(shown=shown, start=round(tms[grp[0]][0] + off, 3), end=round(tms[grp[-1]][1] + off, 3)))
        L = u.get('line') or {}
        q = L.get('quoted')
        if q and chunks: chunks[0]['shown'] = '"' + chunks[0]['shown'].lstrip('"'); chunks[-1]['shown'] = chunks[-1]['shown'].rstrip('"') + '"'
        rec = dict(kind=u['kind'], start=round(st, 3), end=round(en, 3), chunks=chunks, quoted=bool(q), blink=L.get('blink', False),
                   stare=L.get('stare', False), title_parts=u.get('title_parts'))
        if u['kind'] == 'hook': scenes.append(dict(kind='hook', lines=[]))
        elif u['kind'] == 'end': scenes.append(dict(kind='end', lines=[]))
        elif L.get('newscene') or not scenes:
            mods = L.get('mods', set()); sc = dict(kind=L['kind'], lines=[])
            if 'omen' in mods: sc['omen'] = True
            if 'locket' in mods: sc['locket'] = True
            for m in mods:
                if m.startswith('big:'): sc['big'] = m[4:] or chunks[0]['shown'] if chunks else ''
            if L['kind'] == 'flash' and 'साल पहले' in u['spoken']:
                mm = re.search(r'(\S+)\s+साल पहले', ' '.join(t[1] or t[0] for t in u['toks']))
                sc['label'] = (mm.group(1) + ' साल पहले...') if mm else 'बरसों पहले...'
            scenes.append(sc)
        if q and scenes[-1]['kind'] == 'water': rec['ghost'] = True
        scenes[-1]['lines'].append(len(tl_lines)); tl_lines.append(rec)
    for i, sc in enumerate(scenes):
        f = tl_lines[sc['lines'][0]]['start']
        sc['start'] = 0.0 if i == 0 else round(f - 0.25, 3); sc['seed'] = i
        if sc['kind'] == 'hand': sc['grab'] = round(tl_lines[sc['lines'][-1]]['end'] - 1.0, 3)
    total = round(tl_lines[-1]['end'] + 2.6, 3)
    for i, sc in enumerate(scenes): sc['end'] = scenes[i + 1]['start'] if i + 1 < len(scenes) else total
    for sc in scenes:   # the renderer ends the hand grab 1.6 s before the scene end
        if sc['kind'] == 'hand': sc['end'] = max(sc['end'], sc['grab'] + 1.6)
    for i in range(len(scenes) - 1): scenes[i + 1]['start'] = scenes[i]['end'] if scenes[i + 1]['start'] < scenes[i]['end'] else scenes[i + 1]['start']
    # mouth movement for ghost lines
    y, sr = sf.read(voice); y = y if y.ndim == 1 else y.mean(1)
    for l in tl_lines:
        if l.get('ghost'):
            seg = y[int((l['start'] - off) * sr):int((l['end'] - off) * sr)]; hop = sr // 50
            e = np.array([np.abs(seg[i:i + hop]).mean() for i in range(0, max(1, len(seg)), hop)]) if len(seg) else np.zeros(1)
            l['env'] = list(np.clip(e / (e.max() * 0.6 + 1e-9), 0, 1).round(3))
    part = meta['part']
    tl = dict(lines=tl_lines, scenes=scenes, total=total, voice_offset=off,
              series=(meta['title'] + ('  •  भाग ' + part if part else '')) if meta['title'] else '',
              follow=('भाग ' + str(int(part) + 1) + ' के लिए फ़ॉलो करें') if part.isdigit() else 'अगले भाग के लिए फ़ॉलो करें')
    json.dump(tl, open(os.path.join(work, 'tl.json'), 'w'), ensure_ascii=False, indent=1)
    return tl, voice, work

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('kahani'); ap.add_argument('-o', '--out', default='kahani.mp4')
    ap.add_argument('--awaaz', help='आपकी रिकॉर्ड की आवाज़ (aac/mp3/ogg/m4a/wav)')
    ap.add_argument('--tempo', type=float, default=1.10); ap.add_argument('--work'); ap.add_argument('--words', help=argparse.SUPPRESS)
    ap.add_argument('--jobs', type=int, default=0)
    args = ap.parse_args()
    if not args.jobs:
        try: mem = int(open('/proc/meminfo').read().split('MemAvailable:')[1].split()[0]) / 1e6
        except Exception: mem = 2.0
        args.jobs = max(1, min(os.cpu_count() or 1, int(mem / 0.8)))
    tl, voice, work = build(args)
    log(f'3/5 संगीत और ध्वनियाँ बन रही हैं... (वीडियो {tl["total"]:.0f} सेकंड)')
    import sv_music; mix = os.path.join(work, 'mix.wav'); sv_music.run(tl, voice, mix, os.path.join(work, 'stems'))
    log(f'4/5 दृश्य बन रहे हैं ({args.jobs} हिस्सों में, कुछ मिनट)...')
    N = int(tl['total'] * 30); Q = -(-N // args.jobs); procs = []; parts = []
    for k in range(args.jobs):
        a, b = k * Q, min(N, (k + 1) * Q)
        if a >= b: break
        p = os.path.join(work, f'c{k}.mp4'); parts.append(p)
        procs.append(subprocess.Popen([sys.executable, os.path.join(HERE, 'sv_render.py'), os.path.join(work, 'tl.json'), p, 'video', str(a), str(b)]))
    for p in procs:
        if p.wait() != 0: sys.exit('दृश्य बनाने में गड़बड़ हुई')
    lst = os.path.join(work, 'list.txt'); open(lst, 'w').write(''.join(f"file '{p}'\n" for p in parts))
    log('5/5 वीडियो जोड़ी जा रही है...')
    subprocess.run(['ffmpeg', '-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', lst, '-i', mix, '-map', '0:v', '-map', '1:a',
                    '-c:v', 'libx264', '-preset', 'medium', '-crf', '23', '-pix_fmt', 'yuv420p', '-c:a', 'aac', '-b:a', '192k',
                    '-movflags', '+faststart', '-shortest', args.out], check=True)
    log('✅ बन गई:', args.out)

if __name__ == '__main__': main()
