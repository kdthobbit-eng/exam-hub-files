"""Reels Bot: Telegram par bheji video -> YouTube Shorts + Instagram Reels.

Sirf malik (owner) ki baat sunta hai. Har video par title/description/tags/hashtags
banakar dikhata hai, aur "haan" button dabane par hi post karta hai.
Config: /opt/reels-bot/.env   Data: /opt/reels-bot/data/
"""
import asyncio, datetime as dt, json, logging, os, re, secrets, subprocess, time, traceback

import requests
from telethon import TelegramClient, events, Button

BASE = os.environ.get("REELS_BASE", "/opt/reels-bot")
DATA = os.path.join(BASE, "data")
VIDS = os.path.join(DATA, "videos")
ENV = os.path.join(BASE, ".env")
STATE_F = os.path.join(DATA, "state.json")
os.makedirs(VIDS, exist_ok=True)
logging.basicConfig(level=logging.INFO, format="%(asctime)s %(levelname)s %(message)s")
log = logging.getLogger("reels")

IG_VER = os.environ.get("IG_API_VERSION", "v25.0")
GEMINI_MODEL = os.environ.get("GEMINI_MODEL", "gemini-2.5-flash")
YT_SCOPE = "https://www.googleapis.com/auth/youtube"

# ---------------- state + env ----------------
def load_state():
    try:
        with open(STATE_F) as f: return json.load(f)
    except Exception:
        return {"owner": None, "posts": {}, "await": None, "yt": {}, "ig": {}}

STATE = load_state()

def save_state():
    tmp = STATE_F + ".tmp"
    with open(tmp, "w") as f: json.dump(STATE, f, ensure_ascii=False, indent=1)
    os.chmod(tmp, 0o600); os.replace(tmp, STATE_F)

def set_env(key, value):
    """.env me ek key likho/badlo (baaki lines waisi hi rahti hain)."""
    lines = []
    if os.path.exists(ENV):
        with open(ENV) as f: lines = [l for l in f.read().splitlines() if not l.startswith(key + "=")]
    lines.append(f"{key}={value}")
    with open(ENV, "w") as f: f.write("\n".join(lines) + "\n")
    os.chmod(ENV, 0o600); os.environ[key] = value

E = os.environ.get

# ---------------- YouTube ----------------
def yt_client():
    cid, sec = E("GOOGLE_CLIENT_ID", ""), E("GOOGLE_CLIENT_SECRET", "")
    return (cid, sec) if cid and sec else (None, None)

def yt_device_start():
    cid, _ = yt_client()
    r = requests.post("https://oauth2.googleapis.com/device/code", data={"client_id": cid, "scope": YT_SCOPE}, timeout=30)
    r.raise_for_status(); return r.json()

def yt_device_poll(device_code, interval, expires):
    cid, sec = yt_client(); end = time.time() + expires
    while time.time() < end:
        time.sleep(max(interval, 5))
        r = requests.post("https://oauth2.googleapis.com/token", data={
            "client_id": cid, "client_secret": sec, "device_code": device_code,
            "grant_type": "urn:ietf:params:oauth:grant-type:device_code"}, timeout=30)
        j = r.json()
        if "refresh_token" in j: return j
        if j.get("error") == "slow_down": interval += 5
        elif j.get("error") not in ("authorization_pending",): raise RuntimeError(j.get("error_description") or j.get("error"))
    raise RuntimeError("समय खत्म हो गया")

def yt_token():
    cid, sec = yt_client(); rt = STATE["yt"].get("refresh_token")
    if not rt: raise RuntimeError("यूट्यूब अभी जुड़ा नहीं है, /youtube भेजें")
    r = requests.post("https://oauth2.googleapis.com/token", data={"client_id": cid, "client_secret": sec,
                      "refresh_token": rt, "grant_type": "refresh_token"}, timeout=30)
    j = r.json()
    if "access_token" not in j: raise RuntimeError("यूट्यूब लॉगिन दोबारा चाहिए (/youtube): " + str(j.get("error")))
    return j["access_token"]

def yt_get(path, params):
    r = requests.get("https://www.googleapis.com/youtube/v3/" + path, params=params,
                     headers={"Authorization": "Bearer " + yt_token()}, timeout=60)
    r.raise_for_status(); return r.json()

def yt_channel():
    j = yt_get("channels", {"part": "snippet", "mine": "true"})
    it = j.get("items") or []
    return (it[0]["id"], it[0]["snippet"]["title"]) if it else (None, None)

def yt_trending(keywords):
    """Pichhle 7 din ki sabse zyada dekhi gayi chhoti videos se title + tags."""
    out = {"titles": [], "tags": []}
    if not keywords or not STATE["yt"].get("refresh_token"): return out
    after = (dt.datetime.utcnow() - dt.timedelta(days=7)).strftime("%Y-%m-%dT%H:%M:%SZ")
    ids = []
    for q in keywords[:2]:
        try:
            j = yt_get("search", {"part": "id", "q": q, "type": "video", "videoDuration": "short", "order": "viewCount",
                                  "publishedAfter": after, "regionCode": "IN", "relevanceLanguage": "hi", "maxResults": 10})
            ids += [i["id"]["videoId"] for i in j.get("items", [])]
        except Exception as e: log.warning("trend search: %s", e)
    if ids:
        try:
            j = yt_get("videos", {"part": "snippet,statistics", "id": ",".join(ids[:20])})
            for v in j.get("items", []):
                out["titles"].append(v["snippet"]["title"]); out["tags"] += v["snippet"].get("tags", [])[:15]
        except Exception as e: log.warning("trend videos: %s", e)
    seen, tags = set(), []
    for t in out["tags"]:
        k = t.lower()
        if k not in seen: seen.add(k); tags.append(t)
    out["tags"] = tags[:60]
    return out

def yt_upload(path, title, description, tags):
    tok = yt_token()
    meta = {"snippet": {"title": title[:100], "description": description[:4900], "tags": tags[:30], "categoryId": "24",
                        "defaultLanguage": "hi", "defaultAudioLanguage": "hi"},
            "status": {"privacyStatus": "public", "selfDeclaredMadeForKids": False}}
    size = os.path.getsize(path)
    r = requests.post("https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status",
                      headers={"Authorization": "Bearer " + tok, "Content-Type": "application/json; charset=UTF-8",
                               "X-Upload-Content-Type": "video/*", "X-Upload-Content-Length": str(size)},
                      data=json.dumps(meta), timeout=60)
    r.raise_for_status(); url = r.headers["Location"]
    with open(path, "rb") as f:
        r = requests.put(url, data=f, headers={"Content-Type": "video/*", "Content-Length": str(size)}, timeout=3600)
    r.raise_for_status(); vid = r.json()["id"]
    time.sleep(5)
    try: priv = yt_get("videos", {"part": "status", "id": vid})["items"][0]["status"]["privacyStatus"]
    except Exception: priv = "?"
    return vid, priv

# ---------------- Instagram ----------------
def ig_api(method, path, **kw):
    kw.setdefault("timeout", 120)
    r = requests.request(method, f"https://graph.instagram.com/{IG_VER}/{path}", **kw)
    j = r.json() if r.content else {}
    if r.status_code >= 400: raise RuntimeError("इंस्टाग्राम: " + str(j.get("error", {}).get("message", j)))
    return j

def ig_check(token):
    j = ig_api("GET", "me", params={"fields": "user_id,username", "access_token": token})
    return str(j.get("user_id") or j.get("id")), j.get("username")

def ig_refresh():
    tok = STATE["ig"].get("token")
    if not tok: return
    r = requests.get("https://graph.instagram.com/refresh_access_token",
                     params={"grant_type": "ig_refresh_token", "access_token": tok}, timeout=60)
    j = r.json()
    if "access_token" in j:
        STATE["ig"]["token"] = j["access_token"]; STATE["ig"]["refreshed"] = int(time.time()); save_state()
        log.info("instagram token refreshed")

PUB = os.environ.get("REELS_PUBLIC_DIR", "/var/lib/reels-bot-public")

def ig_upload(path, caption):
    """Instagram Login wale API me video ek public link se jaati hai: thodi der ke liye
    gupt naam se Caddy ke raaste public folder me rakhte hain, post hote hi hata dete hain."""
    tok, uid = STATE["ig"].get("token"), STATE["ig"].get("user_id")
    if not tok: raise RuntimeError("इंस्टाग्राम अभी जुड़ा नहीं है, /instagram भेजें")
    base = E("PUBLIC_BASE_URL", "")
    if not base: raise RuntimeError("सार्वजनिक लिंक वाली सेटिंग नहीं मिली, इंस्टॉल वाली लाइन दोबारा चलाएँ")
    os.makedirs(PUB, exist_ok=True); name = secrets.token_hex(16) + ".mp4"; pub = os.path.join(PUB, name)
    import shutil; shutil.copyfile(path, pub); os.chmod(pub, 0o644)
    try:
        c = ig_api("POST", f"{uid}/media", data={"media_type": "REELS", "video_url": f"{base}/{name}", "caption": caption[:2200],
                                                  "share_to_feed": "true", "access_token": tok})
        cid = c["id"]
        for _ in range(60):
            time.sleep(20)
            s = ig_api("GET", cid, params={"fields": "status_code,status", "access_token": tok})
            if s.get("status_code") == "FINISHED": break
            if s.get("status_code") in ("ERROR", "EXPIRED"): raise RuntimeError("इंस्टाग्राम ने वीडियो नहीं ली: " + str(s.get("status")))
        else: raise RuntimeError("इंस्टाग्राम पर वीडियो तैयार होने में बहुत देर लगी")
        p = ig_api("POST", f"{uid}/media_publish", data={"creation_id": cid, "access_token": tok})
    finally:
        try: os.remove(pub)
        except OSError: pass
    mid = p["id"]
    try: link = ig_api("GET", mid, params={"fields": "permalink", "access_token": tok}).get("permalink")
    except Exception: link = None
    return mid, link

# ---------------- metadata (Gemini ya bina Gemini) ----------------
def _json_from(text):
    m = re.search(r"\{.*\}", text, re.S)
    return json.loads(m.group(0)) if m else {}

def gemini_call(parts):
    from google import genai
    client = genai.Client(api_key=E("GEMINI_API_KEY"))
    return client.models.generate_content(model=GEMINI_MODEL, contents=parts).text

def make_meta(path, hint):
    """Video dekhkar + trend dekhkar title/description/tags/hashtags."""
    meta = {"title": "", "description": "", "tags": [], "hashtags": []}
    keywords = [w for w in re.findall(r"[\w\u0900-\u097F]+", hint or "") if len(w) > 2][:6]
    summary = hint or ""
    if E("GEMINI_API_KEY"):
        from google import genai
        client = genai.Client(api_key=E("GEMINI_API_KEY"))
        f = client.files.upload(file=path)
        for _ in range(60):
            f = client.files.get(name=f.name)
            if str(getattr(f.state, "name", f.state)) == "ACTIVE": break
            time.sleep(5)
        p1 = ("यह एक छोटी वीडियो (शॉर्ट/रील) है। इसे पूरा देखकर केवल JSON लौटाओ: "
              '{"summary": "वीडियो में क्या है, 2 वाक्य हिंदी में", "keywords": ["यूट्यूब पर खोजे जाने वाले 4 छोटे खोज-शब्द, हिंदी या हिंग्लिश"]}'
              + (f"\nबनाने वाले का संकेत: {hint}" if hint else ""))
        j = _json_from(client.models.generate_content(model=GEMINI_MODEL, contents=[f, p1]).text)
        summary = j.get("summary", summary); keywords = j.get("keywords") or keywords
        try: client.files.delete(name=f.name)
        except Exception: pass
    trend = yt_trending(keywords)
    if E("GEMINI_API_KEY"):
        p2 = ("तुम भारत के यूट्यूब शॉर्ट्स और इंस्टाग्राम रील्स के विशेषज्ञ हो। नीचे वीडियो का सार और इस हफ़्ते की सबसे ज़्यादा देखी गई "
              "मिलती-जुलती वीडियो के शीर्षक व टैग हैं। इनसे सीखकर (नकल किए बिना) सबसे ज़्यादा पहुँच वाला पैकेज बनाओ। केवल JSON लौटाओ:\n"
              '{"title": "60 अक्षर तक, जिज्ञासा जगाने वाला, सच्चा (झूठा दावा नहीं), हिंदी देवनागरी में, अंत में #shorts", '
              '"description": "3-4 पंक्तियाँ हिंदी में, पहली पंक्ति में मुख्य खोज-शब्द, अंत में फ़ॉलो/सब्सक्राइब का एक वाक्य", '
              '"tags": ["15-25 यूट्यूब टैग, हिंदी और हिंग्लिश दोनों"], "hashtags": ["#से शुरू 6-8 हैशटैग, ट्रेंडिंग और विषय वाले"]}\n'
              f"सार: {summary}\nसंकेत: {hint}\nट्रेंडिंग शीर्षक: {trend['titles'][:15]}\nट्रेंडिंग टैग: {trend['tags'][:50]}")
        j = _json_from(gemini_call([p2]))
        meta.update({k: j.get(k) or meta[k] for k in meta})
    else:
        base = (hint or "एक रहस्यमयी कहानी").strip()
        meta["title"] = (base[:80] + " #shorts")
        meta["description"] = base + "\n\nऐसी ही कहानियों के लिए चैनल को सब्सक्राइब करें।"
        meta["tags"] = (keywords + trend["tags"])[:25] or ["hindi story", "kahani", "shorts"]
        meta["hashtags"] = ["#shorts", "#hindistory", "#kahani", "#reels", "#viral", "#trending"]
    meta["hashtags"] = [h if h.startswith("#") else "#" + h for h in meta["hashtags"]][:10]
    meta["trend_count"] = len(trend["titles"])
    return meta

def preview(pid):
    m = STATE["posts"][pid]["meta"]
    return (f"📝 **शीर्षक:** {m['title']}\n\n📄 **विवरण:**\n{m['description']}\n\n🏷 **टैग:** {', '.join(m['tags'])}\n\n"
            f"#️⃣ **हैशटैग:** {' '.join(m['hashtags'])}\n\n"
            f"(ट्रेंड देखने के लिए {m.get('trend_count', 0)} मिलती-जुलती वीडियो देखी गईं)\n\n"
            "दोनों जगह सार्वजनिक पोस्ट करने के लिए हरा बटन दबाएँ।")

def buttons(pid):
    return [[Button.inline("✅ हाँ, दोनों जगह पोस्ट करो", f"go:{pid}")],
            [Button.inline("▶️ सिर्फ़ यूट्यूब", f"yt:{pid}"), Button.inline("📸 सिर्फ़ इंस्टाग्राम", f"ig:{pid}")],
            [Button.inline("✏️ शीर्षक बदलो", f"et:{pid}"), Button.inline("✏️ विवरण बदलो", f"ed:{pid}")],
            [Button.inline("🔄 दोबारा बनाओ", f"re:{pid}"), Button.inline("❌ रद्द करो", f"no:{pid}")]]

# ---------------- Telegram ----------------
HELP = ("🎬 **रील्स बॉट**\n\n"
        "वीडियो भेजें, साथ में चाहें तो एक लाइन में लिख दें कि वीडियो किस बारे में है।\n"
        "मैं शीर्षक, विवरण, टैग और हैशटैग बनाकर दिखाऊँगा, और आपके हाँ दबाने पर ही पोस्ट करूँगा।\n\n"
        "/status — क्या-क्या जुड़ा है\n/youtube — यूट्यूब चैनल जोड़ें\n/instagram — इंस्टाग्राम जोड़ें\n"
        "/gemini — शीर्षक लिखने वाली मुफ़्त चाबी जोड़ें\n/google — यूट्यूब ऐप की पहचान (क्लाइंट) जोड़ें\n\n"
        "📖 **कहानी से वीडियो** (अगर कहानी-वीडियो वाला प्रोग्राम लगा है)\n"
        "/kahani — इसके बाद अपनी कहानी लिखें, या कहानी की .txt फ़ाइल इसी कैप्शन के साथ भेजें\n"
        "फिर अपनी आवाज़ (वॉइस मैसेज या ऑडियो फ़ाइल) भेजें, या /bana भेजें तो एआई की हिंदी आवाज़ लगेगी\n"
        "/namuna — कहानी लिखने का नमूना")

bot = TelegramClient(os.path.join(DATA, "bot"), int(E("TG_API_ID")), E("TG_API_HASH"))

def is_owner(ev):
    return STATE.get("owner") and ev.sender_id == STATE["owner"]

async def run_bg(fn, *a):
    return await asyncio.get_running_loop().run_in_executor(None, fn, *a)

@bot.on(events.NewMessage(pattern=r"^/start(?:\s+(\S+))?"))
async def start(ev):
    if not STATE.get("owner"):
        if ev.pattern_match.group(1) == E("CLAIM_CODE"):
            STATE["owner"] = ev.sender_id; save_state()
            await ev.reply("✅ आप इस बॉट के मालिक बन गए। अब यह सिर्फ़ आपकी बात सुनेगा।\n\n" + HELP)
        return
    if is_owner(ev): await ev.reply(HELP)

@bot.on(events.NewMessage(pattern=r"^/status"))
async def status(ev):
    if not is_owner(ev): return
    yt = "जुड़ा नहीं"
    if STATE["yt"].get("refresh_token"):
        try: yt = "✅ " + (await run_bg(yt_channel))[1]
        except Exception as e: yt = "⚠️ " + str(e)
    ig = ("✅ @" + str(STATE["ig"].get("username"))) if STATE["ig"].get("token") else "जुड़ा नहीं"
    g = "✅ जुड़ी है" if E("GEMINI_API_KEY") else "जुड़ी नहीं (बिना इसके साधारण शीर्षक बनेंगे)"
    c = "✅ है" if yt_client()[0] else "नहीं है (/google)"
    await ev.reply(f"▶️ यूट्यूब: {yt}\n📸 इंस्टाग्राम: {ig}\n🤖 जेमिनी चाबी: {g}\n🔑 यूट्यूब ऐप पहचान: {c}")

@bot.on(events.NewMessage(pattern=r"^/google(?:\s+(\S+)\s+(\S+))?"))
async def google_client(ev):
    if not is_owner(ev): return
    cid, sec = ev.pattern_match.group(1), ev.pattern_match.group(2)
    if not cid:
        await ev.reply("ऐसे भेजें: /google क्लाइंट-आईडी क्लाइंट-सीक्रेट"); return
    set_env("GOOGLE_CLIENT_ID", cid); set_env("GOOGLE_CLIENT_SECRET", sec)
    try: await ev.delete()
    except Exception: pass
    await ev.respond("✅ यूट्यूब ऐप की पहचान सेव हो गई। अब /youtube भेजें।")

@bot.on(events.NewMessage(pattern=r"^/youtube"))
async def youtube(ev):
    if not is_owner(ev): return
    if not yt_client()[0]:
        await ev.reply("पहले यूट्यूब ऐप की पहचान चाहिए। /google देखें।"); return
    try: d = await run_bg(yt_device_start)
    except Exception as e:
        await ev.reply("⚠️ यूट्यूब लॉगिन शुरू नहीं हुआ: " + str(e)); return
    await ev.reply(f"▶️ **यूट्यूब जोड़ें**\n\n1. यह लिंक खोलें: {d['verification_url']}\n2. यह कोड डालें: `{d['user_code']}`\n"
                   "3. **नया वाला** गूगल खाता चुनें, फिर नया चैनल चुनें।\n4. अगर लिखा आए कि गूगल ने ऐप की जाँच नहीं की है, तो "
                   "\"एडवांस्ड\" और फिर \"जारी रखें\" दबाएँ, और \"अनुमति दें\" दबाएँ।\n\nमैं इंतज़ार कर रहा हूँ…")
    try:
        tok = await run_bg(yt_device_poll, d["device_code"], d.get("interval", 5), d.get("expires_in", 1800))
        STATE["yt"] = {"refresh_token": tok["refresh_token"]}; save_state()
        cid, name = await run_bg(yt_channel)
        STATE["yt"].update({"channel_id": cid, "channel": name}); save_state()
        await ev.respond(f"✅ यूट्यूब जुड़ गया: **{name}**" if name else "✅ खाता जुड़ गया, पर इसमें चैनल नहीं मिला। पहले यूट्यूब ऐप में चैनल बनाएँ, फिर /youtube दोबारा भेजें।")
    except Exception as e:
        await ev.respond("⚠️ यूट्यूब नहीं जुड़ा: " + str(e))

@bot.on(events.NewMessage(pattern=r"^/instagram(?:\s+(\S+))?"))
async def instagram(ev):
    if not is_owner(ev): return
    tok = ev.pattern_match.group(1)
    if not tok:
        await ev.reply("📸 **इंस्टाग्राम जोड़ें**\n\nमेटा डेवलपर पेज से मिला लंबा टोकन ऐसे भेजें:\n/instagram टोकन\n\n"
                       "(टोकन बनाने के कदम Claude ने आपको अलग से भेजे हैं। आपका संदेश सेव होते ही मैं उसे चैट से मिटा दूँगा।)"); return
    try: await ev.delete()
    except Exception: pass
    try:
        uid, uname = await run_bg(ig_check, tok)
        STATE["ig"] = {"token": tok, "user_id": uid, "username": uname, "refreshed": int(time.time())}; save_state()
        await ev.respond(f"✅ इंस्टाग्राम जुड़ गया: @{uname}")
    except Exception as e:
        await ev.respond("⚠️ इंस्टाग्राम नहीं जुड़ा: " + str(e))

@bot.on(events.NewMessage(pattern=r"^/gemini(?:\s+(\S+))?"))
async def gemini(ev):
    if not is_owner(ev): return
    k = ev.pattern_match.group(1)
    if not k: await ev.reply("ऐसे भेजें: /gemini चाबी"); return
    set_env("GEMINI_API_KEY", k)
    try: await ev.delete()
    except Exception: pass
    await ev.respond("✅ जेमिनी चाबी सेव हो गई। अब शीर्षक वीडियो देखकर और ट्रेंड देखकर बनेंगे।")

async def build(pid, msg):
    p = STATE["posts"][pid]
    try:
        p["meta"] = await run_bg(make_meta, p["path"], p.get("hint", "")); save_state()
        await msg.edit(preview(pid), buttons=buttons(pid))
    except Exception as e:
        log.error(traceback.format_exc())
        await msg.edit("⚠️ शीर्षक बनाने में दिक्कत: " + str(e)[:300], buttons=[[Button.inline("🔄 दोबारा बनाओ", f"re:{pid}")]])

@bot.on(events.NewMessage(func=lambda e: e.video or (e.document and (e.document.mime_type or "").startswith("video/"))))
async def got_video(ev):
    if not is_owner(ev): return
    pid = secrets.token_hex(4); path = os.path.join(VIDS, pid + ".mp4")
    msg = await ev.reply("📥 वीडियो मिल गई, डाउनलोड हो रही है…")
    await ev.download_media(file=path)
    STATE["posts"][pid] = {"path": path, "hint": ev.raw_text or "", "created": int(time.time())}; save_state()
    await msg.edit("🔎 वीडियो देखकर और ट्रेंड देखकर शीर्षक-हैशटैग बना रहा हूँ…")
    await build(pid, msg)

@bot.on(events.NewMessage(func=lambda e: e.raw_text and not e.raw_text.startswith("/") and not e.media))
async def got_text(ev):
    if not is_owner(ev) or not STATE.get("await"): return
    pid, field = STATE["await"]["pid"], STATE["await"]["field"]; STATE["await"] = None
    if pid in STATE["posts"] and "meta" in STATE["posts"][pid]:
        STATE["posts"][pid]["meta"][field] = ev.raw_text.strip(); save_state()
        await ev.reply(preview(pid), buttons=buttons(pid))

def caption(m):
    return m["description"] + "\n\n" + " ".join(m["hashtags"])

async def publish(ev, pid, where):
    p = STATE["posts"][pid]; m = p["meta"]; out = []
    await ev.edit("⏳ पोस्ट हो रही है, कुछ मिनट लग सकते हैं…")
    if "yt" in where:
        try:
            vid, priv = await run_bg(yt_upload, p["path"], m["title"], m["description"] + "\n\n" + " ".join(m["hashtags"]), m["tags"])
            line = f"▶️ यूट्यूब: https://youtube.com/shorts/{vid}"
            if priv != "public":
                line += ("\n⚠️ यूट्यूब ने यह वीडियो **निजी** रखी है, क्योंकि गूगल ने इस ऐप की जाँच अभी नहीं की है। "
                         "नीचे भेजी वीडियो और लिखा हुआ शीर्षक-विवरण यूट्यूब ऐप से खुद डाल दें, वहाँ से वह तुरंत सार्वजनिक होगी।")
                p["yt_locked"] = True
            out.append(line); p["yt_id"] = vid
        except Exception as e: out.append("⚠️ यूट्यूब पर नहीं गई: " + str(e)[:300])
    if "ig" in where:
        try:
            mid, link = await run_bg(ig_upload, p["path"], caption(m))
            out.append("📸 इंस्टाग्राम: " + (link or "पोस्ट हो गई")); p["ig_id"] = mid
        except Exception as e: out.append("⚠️ इंस्टाग्राम पर नहीं गई: " + str(e)[:300])
    p["posted"] = int(time.time()); save_state()
    await ev.edit("✅ काम पूरा:\n\n" + "\n\n".join(out))
    if p.get("yt_locked"):
        await bot.send_file(STATE["owner"], p["path"], caption="यूट्यूब ऐप से डालने के लिए यही वीडियो")
        await bot.send_message(STATE["owner"], m["title"], parse_mode=None)
        await bot.send_message(STATE["owner"], m["description"] + "\n\n" + " ".join(m["hashtags"]), parse_mode=None)
        await bot.send_message(STATE["owner"], ", ".join(m["tags"]), parse_mode=None)

@bot.on(events.CallbackQuery())
async def on_button(ev):
    if not is_owner(ev): await ev.answer("यह बॉट आपके लिए नहीं है"); return
    act, pid = ev.data.decode().split(":", 1)
    if pid not in STATE["posts"]: await ev.answer("यह वीडियो अब नहीं मिली"); return
    p = STATE["posts"][pid]
    if p.get("posted"): await ev.answer("यह पहले ही पोस्ट हो चुकी है"); return
    if act in ("go", "yt", "ig"):
        if p.get("busy"): await ev.answer("पोस्ट हो रही है"); return
        p["busy"] = True; save_state(); await ev.answer("ठीक है")
        try: await publish(ev, pid, {"go": ("yt", "ig"), "yt": ("yt",), "ig": ("ig",)}[act])
        finally: p["busy"] = False; save_state()
    elif act in ("et", "ed"):
        STATE["await"] = {"pid": pid, "field": "title" if act == "et" else "description"}; save_state()
        await ev.answer(); await ev.respond("नया " + ("शीर्षक" if act == "et" else "विवरण") + " लिखकर भेजें:")
    elif act == "re":
        await ev.answer("दोबारा बना रहा हूँ"); await ev.edit("🔎 दोबारा बना रहा हूँ…"); await build(pid, await ev.get_message())
    elif act == "no":
        try: os.remove(p["path"])
        except OSError: pass
        STATE["posts"].pop(pid, None); save_state(); await ev.edit("❌ रद्द कर दिया, वीडियो हटा दी।")


# ---------------- कहानी -> वीडियो (story-video) ----------------
SV_DIR = E("STORY_VIDEO_DIR", "/opt/story-video")
SV_PY = os.path.join(SV_DIR, ".venv", "bin", "python")
STORIES = os.path.join(DATA, "stories"); os.makedirs(STORIES, exist_ok=True)

def sv_ready(): return os.path.exists(os.path.join(SV_DIR, "storyvid.py")) and os.path.exists(SV_PY)

@bot.on(events.NewMessage(pattern=r"^/namuna"))
async def namuna(ev):
    if not is_owner(ev): return
    p = os.path.join(SV_DIR, "namuna_kahani.txt")
    if os.path.exists(p): await bot.send_file(ev.chat_id, p, caption="कहानी इस ढंग से लिखें। [ ] में दृश्य, (108=एक सौ आठ) में परदे पर अंक और बोलने में शब्द, {पलक} {घूर} {स्त्री} {पुरुष} खास निशान।")
    else: await ev.reply("कहानी-वीडियो वाला प्रोग्राम अभी लगा नहीं है।")

@bot.on(events.NewMessage(pattern=r"^/kahani"))
async def kahani(ev):
    if not is_owner(ev): return
    if not sv_ready(): await ev.reply("कहानी-वीडियो वाला प्रोग्राम अभी लगा नहीं है। Claude की दी हुई लाइन वीपीएस पर चलाएँ।"); return
    sid = secrets.token_hex(4); d = os.path.join(STORIES, sid); os.makedirs(d, exist_ok=True)
    text = re.sub(r"^/kahani\S*", "", ev.raw_text or "").strip()
    if ev.document and (ev.file.name or "").lower().endswith(".txt"):
        p = await ev.download_media(file=os.path.join(d, "upload.txt"))
        with open(p, encoding="utf-8", errors="ignore") as f: text = f.read()
    if not text.strip():
        await ev.reply("/kahani के बाद अपनी कहानी लिखें, या .txt फ़ाइल भेजें। नमूना: /namuna"); return
    with open(os.path.join(d, "kahani.txt"), "w", encoding="utf-8") as f: f.write(text)
    STATE["story"] = {"id": sid, "dir": d}; save_state()
    await ev.reply("📖 कहानी मिल गई।\n\nअब अपनी आवाज़ में पढ़कर वॉइस मैसेज या ऑडियो फ़ाइल भेजें,\nया /bana भेजें तो एआई की हिंदी आवाज़ लगेगी।")

@bot.on(events.NewMessage(func=lambda e: e.voice or e.audio or (e.document and (e.document.mime_type or "").startswith("audio/"))))
async def got_audio(ev):
    if not is_owner(ev) or not STATE.get("story"): return
    d = STATE["story"]["dir"]; ext = os.path.splitext(ev.file.name or "")[1] or (".ogg" if ev.voice else ".m4a")
    p = await ev.download_media(file=os.path.join(d, "awaaz" + ext))
    await make_story(ev, p)

@bot.on(events.NewMessage(pattern=r"^/bana"))
async def bana(ev):
    if not is_owner(ev): return
    if not STATE.get("story"): await ev.reply("पहले /kahani से कहानी भेजें।"); return
    await make_story(ev, None)

async def make_story(ev, voice):
    st = STATE.pop("story"); save_state(); d = st["dir"]; out = os.path.join(d, "video.mp4")
    msg = await ev.reply("🎬 वीडियो बननी शुरू हो गई। इसमें 10-20 मिनट लग सकते हैं, मैं बताता रहूँगा।")
    cmd = [SV_PY, os.path.join(SV_DIR, "storyvid.py"), os.path.join(d, "kahani.txt"), "-o", out, "--work", os.path.join(d, "work")]
    if voice: cmd += ["--awaaz", voice]
    proc = await asyncio.create_subprocess_exec(*cmd, stdout=asyncio.subprocess.PIPE, stderr=asyncio.subprocess.STDOUT, cwd=SV_DIR)
    tail, last = [], 0
    async for raw in proc.stdout:
        line = raw.decode(errors="ignore").strip()
        if not line: continue
        tail = (tail + [line])[-12:]
        if line[:2] in ("1/", "2/", "3/", "4/", "5/") and time.time() - last > 3:
            last = time.time()
            try: await msg.edit("🎬 " + line)
            except Exception: pass
    rc = await proc.wait()
    if rc != 0 or not os.path.exists(out):
        await msg.edit("⚠️ वीडियो नहीं बनी। ये लाइनें Claude को भेजें:\n\n" + "\n".join(tail)[-1500:]); return
    pid = secrets.token_hex(4); path = os.path.join(VIDS, pid + ".mp4"); os.replace(out, path)
    with open(os.path.join(d, "kahani.txt"), encoding="utf-8") as f: hint = f.read()[:600]
    STATE["posts"][pid] = {"path": path, "hint": hint, "created": int(time.time()), "story": st["id"]}; save_state()
    await msg.edit("✅ वीडियो बन गई। नीचे देख लें।")
    await bot.send_file(ev.chat_id, path, caption="आपकी कहानी की वीडियो", supports_streaming=True)
    m2 = await bot.send_message(ev.chat_id, "🔎 अब शीर्षक-हैशटैग बना रहा हूँ…")
    await build(pid, m2)

async def housekeeping():
    while True:
        await asyncio.sleep(6 * 3600)
        try:
            if STATE["ig"].get("token") and time.time() - STATE["ig"].get("refreshed", 0) > 5 * 86400: await run_bg(ig_refresh)
            for pid, p in list(STATE["posts"].items()):   # 3 din purani posted videos ki file hatao, jagah bachao
                if p.get("posted") and time.time() - p["posted"] > 3 * 86400 and os.path.exists(p["path"]): os.remove(p["path"])
        except Exception as e: log.warning("housekeeping: %s", e)

if __name__ == "__main__":
    bot.start(bot_token=E("BOT_TOKEN"))
    log.info("bot @%s ready", bot.loop.run_until_complete(bot.get_me()).username)
    bot.loop.create_task(housekeeping())
    bot.run_until_disconnected()
