#!/bin/bash
# कहानी-वीडियो (story-video) इंस्टॉलर — कहानी या आपकी आवाज़ से 9:16 डरावनी वीडियो।
# चलाएँ:  bash <(curl -fsSL https://raw.githubusercontent.com/kdthobbit-eng/exam-hub-files/story-video/tools/story-video/install.sh)
# यह सिर्फ़ /opt/story-video और /usr/local/bin/kahani-video बनाता है। ज़रूरी हो तो कुछ apt पैकेज जोड़ता है, कुछ हटाता नहीं।
# रील्स बॉट लगा हो तो उसकी bot.py नई कर देता है (पुरानी का बैकअप रखकर), ताकि बॉट में /kahani चले।
set -e
[ "$(id -u)" = 0 ] || { echo "root से चलाएँ"; exit 1; }
D=${SV_DIR:-/opt/story-video}
RAW=${SV_RAW:-https://raw.githubusercontent.com/kdthobbit-eng/exam-hub-files/story-video/tools/story-video}
GF=https://raw.githubusercontent.com/google/fonts/main/ofl
get(){ if [ -n "$SV_SRC" ]; then cp "$SV_SRC/$1" "$2"; else curl -fsSL "$RAW/$1" -o "$2"; fi; }
mkdir -p $D/fonts $D/jobs
echo "1/6 ज़रूरी सिस्टम पैकेज देख रहा हूँ (जो नहीं हैं, वही जुड़ेंगे)..."
NEED=""
for p in ffmpeg python3-venv libraqm0 libfribidi0 fontconfig; do dpkg -s $p >/dev/null 2>&1 || NEED="$NEED $p"; done
if [ -n "$NEED" ]; then apt-get update -qq && DEBIAN_FRONTEND=noninteractive apt-get install -y -qq $NEED; fi
echo "2/6 प्रोग्राम उतार रहा हूँ..."
for f in storyvid.py sv_story.py sv_voice.py sv_music.py sv_render.py sv_scenes.py sv_base.py namuna_kahani.txt README.md; do get $f $D/$f; done
chmod +x $D/storyvid.py
echo "3/6 हिंदी फ़ॉन्ट उतार रहा हूँ..."
for f in hind/Hind-Bold.ttf kalam/Kalam-Bold.ttf amita/Amita-Bold.ttf rozhaone/RozhaOne-Regular.ttf; do
  [ -s $D/fonts/$(basename $f) ] || curl -fsSL $GF/$f -o $D/fonts/$(basename $f); done
echo "4/6 पाइथन की चीज़ें लग रही हैं (3-6 मिनट)..."
[ -d $D/.venv ] || python3 -m venv $D/.venv
$D/.venv/bin/pip install -q --upgrade pip
$D/.venv/bin/pip install -q numpy pillow scipy soundfile edge-tts faster-whisper
$D/.venv/bin/python -c "from PIL import features; import sys; sys.exit(0 if features.check('raqm') else 1)" \
  && echo "   हिंदी अक्षर जोड़ने वाला हिस्सा ठीक है।" || echo "   ⚠️ हिंदी अक्षर जोड़ने वाला हिस्सा (raqm) नहीं मिला, Claude को बताएँ।"
echo "5/6 आवाज़ पहचानने वाला मॉडल उतार रहा हूँ (लगभग 500 एमबी, एक ही बार)..."
MEM=$(awk '/MemTotal/{print int($2/1048576)}' /proc/meminfo)
MODEL=small; [ "$MEM" -lt 3 ] && MODEL=base
touch $D/.env; grep -q '^SV_WHISPER=' $D/.env || echo "SV_WHISPER=$MODEL" >> $D/.env
$D/.venv/bin/python -c "from faster_whisper import WhisperModel; WhisperModel('$MODEL', device='cpu', compute_type='int8')" >/dev/null 2>&1 \
  && echo "   मॉडल ($MODEL) तैयार।" || echo "   ⚠️ मॉडल नहीं उतरा। आपकी आवाज़ वाली वीडियो में पंक्तियाँ ठहराव के हिसाब से लगेंगी। Claude को बताएँ।"
printf '#!/bin/bash\nset -a; . %s/.env; set +a\nexec %s/.venv/bin/python %s/storyvid.py "$@"\n' $D $D $D > /usr/local/bin/kahani-video
chmod +x /usr/local/bin/kahani-video
echo "6/6 जाँच..."
cd $D
if $D/.venv/bin/python - 2>/dev/null <<'PY'
import asyncio, edge_tts
async def t():
    n = 0
    async for c in edge_tts.Communicate("जाँच", "hi-IN-MadhurNeural").stream():
        if c["type"] == "audio": n += len(c["data"])
    return n
import sys; sys.exit(0 if asyncio.run(t()) > 1000 else 1)
PY
then echo "   एज की हिंदी आवाज़ चल रही है।"; else echo "   ⚠️ एज की आवाज़ नहीं चली (इंटरनेट या माइक्रोसॉफ़्ट की तरफ़ से)। अपनी आवाज़ वाली वीडियो फिर भी बनेगी।"; fi
$D/.venv/bin/python - <<'PY' && echo "   दृश्य बनाने वाला हिस्सा ठीक है।" || echo "   ⚠️ दृश्य बनाने में गड़बड़, Claude को बताएँ।"
import sys, os; sys.path.insert(0, os.getcwd())
import sv_render
PY
# रील्स बॉट हो तो उसे नई bot.py
if [ -f /opt/reels-bot/bot.py ]; then
  cp /opt/reels-bot/bot.py /opt/reels-bot/bot.py.bak-$(date +%Y%m%d%H%M)
  if [ -n "$SV_SRC" ]; then cp "$SV_SRC/../reels-bot/bot.py" /opt/reels-bot/bot.py; else curl -fsSL https://raw.githubusercontent.com/kdthobbit-eng/exam-hub-files/story-video/tools/reels-bot/bot.py -o /opt/reels-bot/bot.py; fi
  systemctl restart reels-bot && sleep 5 && systemctl is-active -q reels-bot && echo "   रील्स बॉट नया हो गया, उसमें अब /kahani चलेगा।" \
    || { echo "   ⚠️ रील्स बॉट चालू नहीं हुआ, पुरानी bot.py वापस लगा रहा हूँ।"; cp $(ls -t /opt/reels-bot/bot.py.bak-* | head -1) /opt/reels-bot/bot.py; systemctl restart reels-bot; }
else
  echo "   रील्स बॉट अभी लगा नहीं है। उसे लगाने के बाद यह लाइन दोबारा चला दें, तो बॉट में /kahani जुड़ जाएगा।"
fi
echo ""; echo "=============================================="
echo " ✅ कहानी-वीडियो तैयार है।"
echo " टेलीग्राम बॉट में:  /kahani  फिर कहानी, फिर अपनी आवाज़ या /bana"
echo " या यहाँ टर्मिनल में:  kahani-video $D/namuna_kahani.txt -o /root/namuna.mp4"
echo "=============================================="
