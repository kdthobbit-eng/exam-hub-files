#!/bin/bash
# Reels Bot installer: Telegram video -> YouTube Shorts + Instagram Reels.
# Chalayen:  bash <(curl -fsSL https://raw.githubusercontent.com/kdthobbit-eng/exam-hub-files/main/tools/reels-bot/install.sh) BOT_TOKEN
# Ye sirf /opt/reels-bot aur reels-bot.service banata hai. Baaki kisi service ko nahi chhoota.
set -e
[ "$(id -u)" = 0 ] || { echo "root se chalayen"; exit 1; }
D=/opt/reels-bot; RAW=https://raw.githubusercontent.com/kdthobbit-eng/exam-hub-files/main/tools/reels-bot
mkdir -p $D/data; chmod 700 $D
echo "1/5 प्रोग्राम डाउनलोड हो रहा है..."
curl -fsSL $RAW/bot.py -o $D/bot.py
echo "2/5 ज़रूरी चीज़ें लग रही हैं (1-2 मिनट)..."
UV=/root/.local/bin/uv
if [ -x $UV ]; then
  [ -d $D/.venv ] || $UV venv -q $D/.venv
  $UV pip install -q --python $D/.venv/bin/python telethon requests google-genai
else
  command -v python3 >/dev/null || { apt-get update -qq && apt-get install -y -qq python3; }
  python3 -m venv $D/.venv 2>/dev/null || { apt-get update -qq && DEBIAN_FRONTEND=noninteractive apt-get install -y -qq python3-venv && python3 -m venv $D/.venv; }
  $D/.venv/bin/pip install -q telethon requests google-genai
fi
echo "3/5 सेटिंग बन रही है..."
touch $D/.env; chmod 600 $D/.env
setkey(){ grep -v "^$1=" $D/.env > $D/.env.tmp || true; echo "$1=$2" >> $D/.env.tmp; mv $D/.env.tmp $D/.env; chmod 600 $D/.env; }
has(){ grep -q "^$1=." $D/.env; }
[ -n "$1" ] && setkey BOT_TOKEN "$1"
has BOT_TOKEN || { read -rp "बॉटफ़ादर वाला टोकन डालें: " T; setkey BOT_TOKEN "$T"; }
has CLAIM_CODE || setkey CLAIM_CODE "$(shuf -i 100000-999999 -n1)"
# Telegram api id/hash: pehle se chal rahe telegram connector ki setting se (sirf padhte hain, badalte nahi)
if ! has TG_API_ID; then
  read ID HASH < <(python3 - <<'PY'
import os, re
ids, hashes = [], []
for root in ("/opt/telegram-mcp", "/etc/systemd/system"):
    for dp, dn, fn in os.walk(root):
        dn[:] = [d for d in dn if d not in (".venv", "venv", "node_modules", "__pycache__", "downloads")]
        for n in fn:
            p = os.path.join(dp, n)
            try:
                if os.path.getsize(p) > 200000: continue
                t = open(p, errors="ignore").read()
            except Exception: continue
            ids += re.findall(r"API_ID\s*[=:]\s*['\"]?(\d{4,12})", t)
            hashes += re.findall(r"API_HASH\s*[=:]\s*['\"]?([0-9a-f]{32})", t)
print(ids[0] if ids else "-", hashes[0] if hashes else "-")
PY
)
  if [ "$ID" != "-" ] && [ "$HASH" != "-" ]; then setkey TG_API_ID "$ID"; setkey TG_API_HASH "$HASH"; echo "   टेलीग्राम की पहचान पुराने कनेक्टर से मिल गई।"
  else read -rp "my.telegram.org वाली api_id डालें: " ID; read -rp "api_hash डालें: " HASH; setkey TG_API_ID "$ID"; setkey TG_API_HASH "$HASH"; fi
fi
# YouTube OAuth client: pehle se chal rahe YouTube connector ki setting se (sirf padhte hain)
if ! has GOOGLE_CLIENT_ID; then
  read CID CSEC < <(python3 - <<'PY'
import os, re
cid = sec = None
for dp, dn, fn in os.walk("/opt/yt-mcp"):
    dn[:] = [d for d in dn if d not in (".venv", "venv", "node_modules", "__pycache__", "videos")]
    for n in fn:
        p = os.path.join(dp, n)
        try:
            if os.path.getsize(p) > 200000: continue
            t = open(p, errors="ignore").read()
        except Exception: continue
        cid = cid or next(iter(re.findall(r"[0-9]+-[0-9a-z]+\.apps\.googleusercontent\.com", t)), None)
        sec = sec or next(iter(re.findall(r"GOCSPX-[0-9A-Za-z_\-]{20,}", t)), None)
print(cid or "-", sec or "-")
PY
)
  if [ "$CID" != "-" ] && [ "$CSEC" != "-" ]; then setkey GOOGLE_CLIENT_ID "$CID"; setkey GOOGLE_CLIENT_SECRET "$CSEC"; echo "   यूट्यूब ऐप की पहचान पुराने यूट्यूब कनेक्टर से मिल गई।"
  else echo "   यूट्यूब ऐप की पहचान नहीं मिली, बाद में बॉट में /google से जोड़ सकते हैं।"; fi
fi
# Instagram ke liye video ek public link se jaati hai: Caddy me ek naya gupt raasta JODTE hain (purana kuch nahi badalta;
# backup leke, jaanch ke, gadbad ho to purana config wapas).
mkdir -p /var/lib/reels-bot-public; chmod 755 /var/lib/reels-bot-public
if ! has PUBLIC_BASE_URL && [ -f /etc/caddy/Caddyfile ] && command -v caddy >/dev/null; then
  S=$(openssl rand -hex 16)
  cp /etc/caddy/Caddyfile /etc/caddy/Caddyfile.bak-reels
  if python3 - "$S" <<'PY2'
import sys
s=sys.argv[1]; p='/etc/caddy/Caddyfile'; t=open(p).read()
block=f"\thandle_path /{s}/* {{\n\t\troot * /var/lib/reels-bot-public\n\t\tfile_server\n\t}}\n"
i=t.rfind("\trespond 404")
if i < 0: sys.exit(1)
open(p,'w').write(t[:i]+block+t[i:])
PY2
  then
    if caddy validate --config /etc/caddy/Caddyfile >/dev/null 2>&1 && systemctl reload caddy; then
      H=$(grep -oE '[0-9a-z.-]+\.sslip\.io' /etc/caddy/Caddyfile | head -1); setkey PUBLIC_BASE_URL "https://$H/$S"; echo "   इंस्टाग्राम के लिए रास्ता जुड़ गया।"
    else cp /etc/caddy/Caddyfile.bak-reels /etc/caddy/Caddyfile; systemctl reload caddy || true; echo "   ⚠️ कैडी में रास्ता नहीं जुड़ा, पुरानी सेटिंग वापस कर दी। इंस्टाग्राम के लिए Claude को बताएँ।"; fi
  else cp /etc/caddy/Caddyfile.bak-reels /etc/caddy/Caddyfile; echo "   ⚠️ कैडी की सेटिंग अलग तरह की है, कुछ नहीं बदला। इंस्टाग्राम के लिए Claude को बताएँ।"; fi
fi
echo "4/5 सेवा चालू हो रही है..."
printf '[Unit]\nDescription=Reels Bot (Telegram to YouTube Shorts + Instagram Reels)\nAfter=network-online.target\n[Service]\nWorkingDirectory=%s\nEnvironmentFile=%s/.env\nExecStart=%s/.venv/bin/python bot.py\nRestart=always\nRestartSec=10\n[Install]\nWantedBy=multi-user.target\n' $D $D $D > /etc/systemd/system/reels-bot.service
systemctl daemon-reload && systemctl enable -q reels-bot && systemctl restart reels-bot
sleep 8
echo "5/5 जाँच..."
if systemctl is-active -q reels-bot; then
  T=$(grep '^BOT_TOKEN=' $D/.env | cut -d= -f2-); U=$(curl -fsS "https://api.telegram.org/bot$T/getMe" | python3 -c 'import sys,json;print(json.load(sys.stdin)["result"]["username"])' 2>/dev/null || echo "आपका_बॉट")
  C=$(grep '^CLAIM_CODE=' $D/.env | cut -d= -f2-)
  echo ""; echo "=============================================="
  echo " ✅ बॉट चालू हो गया: @$U"
  echo " अब टेलीग्राम में @$U खोलें और यह भेजें:"
  echo "     /start $C"
  echo "=============================================="
else
  echo "⚠️ बॉट चालू नहीं हुआ। नीचे की लाइनें Claude को भेजें:"; journalctl -u reels-bot -n 25 --no-pager
fi
