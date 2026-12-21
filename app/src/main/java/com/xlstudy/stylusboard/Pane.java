package com.xlstudy.stylusboard;

import android.content.Context;
import android.graphics.Bitmap;
import android.graphics.Color;
import android.text.TextUtils;
import android.util.TypedValue;
import android.view.Gravity;
import android.view.View;
import android.widget.Button;
import android.widget.LinearLayout;
import android.widget.TextView;

import java.util.HashMap;
import java.util.Iterator;
import java.util.Map;

/** स्क्रीन का एक हिस्सा, जिसमें एक खुली चीज़ (PDF/फ़ोटो/नोटपैड) दिखती है */
public class Pane implements InkView.Listener {

    public interface Host {
        void onPaneTouched(Pane p);
        void onPaneInk(Pane p);
        void onPanePageChanged(Pane p);
        void onPaneMinimize(Pane p);
        void onPaneMaximize(Pane p);
        void onPaneClose(Pane p);
        void onPaneFingerTap(Pane p);
        void onPaneAskPage(Pane p);
    }

    public static final int SHOWN = 0, MINIMIZED = 1;

    public final BoardDoc doc;
    public final LinearLayout root;
    public final InkView ink;
    public final LinearLayout strip;
    private final TextView titleView, pageView;
    private final Button maxBtn;
    private final Host host;
    private final Context ctx;
    public int state = SHOWN;

    private final HashMap<Integer, Bitmap> cache = new HashMap<>();
    private int cacheW = 0, cacheH = 0, gen = 0;

    public Pane(Context c, BoardDoc d, Host h) {
        ctx = c;
        doc = d;
        host = h;
        root = new LinearLayout(c);
        root.setOrientation(LinearLayout.VERTICAL);
        int pad = dp(2);
        root.setPadding(pad, pad, pad, pad);

        ink = new InkView(c, null);
        ink.setListener(this);
        root.addView(ink, new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, 0, 1f));

        strip = new LinearLayout(c);
        strip.setOrientation(LinearLayout.HORIZONTAL);
        strip.setGravity(Gravity.CENTER_VERTICAL);
        strip.setBackgroundColor(0xFF263238);
        strip.setPadding(dp(8), 0, dp(4), 0);
        root.addView(strip, new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, dp(38)));

        titleView = new TextView(c);
        titleView.setTextColor(0xFFECEFF1);
        titleView.setTextSize(TypedValue.COMPLEX_UNIT_SP, 13);
        titleView.setSingleLine(true);
        titleView.setEllipsize(TextUtils.TruncateAt.END);
        strip.addView(titleView, new LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f));

        strip.addView(btn("◀", v -> prev()));
        pageView = new TextView(c);
        pageView.setTextColor(0xFFFFD54F);
        pageView.setTextSize(TypedValue.COMPLEX_UNIT_SP, 14);
        pageView.setPadding(dp(6), 0, dp(6), 0);
        pageView.setOnClickListener(v -> host.onPaneAskPage(this));
        strip.addView(pageView);
        strip.addView(btn("▶", v -> next()));
        strip.addView(btn("▁ छोटा", v -> host.onPaneMinimize(this)));
        maxBtn = btn("⛶ बड़ा", v -> host.onPaneMaximize(this));
        strip.addView(maxBtn);
        strip.addView(btn("✕ बंद", v -> host.onPaneClose(this)));
        updateLabels();
    }

    private Button btn(String t, View.OnClickListener l) {
        Button b = new Button(ctx, null, 0, android.R.style.Widget_Material_Button_Borderless);
        b.setText(t);
        b.setAllCaps(false);
        b.setTextColor(Color.WHITE);
        b.setTextSize(TypedValue.COMPLEX_UNIT_SP, 14);
        b.setMinWidth(0);
        b.setMinimumWidth(0);
        b.setMinHeight(0);
        b.setMinimumHeight(0);
        b.setPadding(dp(8), 0, dp(8), 0);
        b.setOnClickListener(l);
        b.setLayoutParams(new LinearLayout.LayoutParams(LinearLayout.LayoutParams.WRAP_CONTENT, dp(36)));
        return b;
    }

    private int dp(int v) { return Math.round(v * ctx.getResources().getDisplayMetrics().density); }

    public void setActive(boolean a) {
        root.setBackgroundColor(a ? 0xFFFFB300 : 0xFF2B2B2B);
    }

    public void setMaximized(boolean m) { maxBtn.setText(m ? "❐ आधा" : "⛶ बड़ा"); }

    public void setStripVisible(boolean v) { strip.setVisibility(v ? View.VISIBLE : View.GONE); }

    public void updateLabels() {
        String kind = doc.type == BoardDoc.PDF ? "📄 " : doc.type == BoardDoc.IMAGE ? "🖼️ " : "⬜ ";
        titleView.setText(kind + doc.title);
        pageView.setText(doc.ready ? (doc.page + 1) + "/" + doc.pageCount : "…");
    }

    // ---------- पेज ----------
    public void show() {
        if (!doc.ready || doc.store == null) { ink.clearDoc(); return; }
        PageState st = doc.store.get(doc.page);
        ink.setPage(cache.get(doc.page), doc.aspect(doc.page), st);
        updateLabels();
        if (doc.type != BoardDoc.NOTE) {
            request(doc.page);
            if (doc.type == BoardDoc.PDF) {
                if (doc.page + 1 < doc.pageCount) request(doc.page + 1);
                if (doc.page - 1 >= 0) request(doc.page - 1);
                Iterator<Map.Entry<Integer, Bitmap>> it = cache.entrySet().iterator();
                while (it.hasNext()) if (Math.abs(it.next().getKey() - doc.page) > 1) it.remove();
            }
        }
    }

    private void request(int idx) {
        int vw = ink.getWidth(), vh = ink.getHeight();
        if (vw <= 0 || vh <= 0) { ink.post(() -> { if (idx == doc.page) request(idx); }); return; }
        if (vw != cacheW || vh != cacheH) { cache.clear(); cacheW = vw; cacheH = vh; }
        if (cache.containsKey(idx)) return;
        float a = doc.aspect(idx);
        int bw, bh;
        if ((float) vw / vh > a) { bh = vh; bw = Math.round(vh * a); } else { bw = vw; bh = Math.round(vw / a); }
        final int myGen = gen;
        cache.put(idx, null);
        doc.render(idx, Math.max(1, bw), Math.max(1, bh), b -> {
            if (myGen != gen) return;
            if (b == null) { cache.remove(idx); return; }
            cache.put(idx, b);
            if (idx == doc.page) ink.setBitmap(b);
        });
    }

    public boolean next() {
        if (!doc.ready) return false;
        if (doc.page < doc.pageCount - 1) {
            doc.page++;
        } else if (doc.type == BoardDoc.NOTE) {
            doc.pageCount++;
            doc.store.boardPages = doc.pageCount;
            doc.page++;
        } else {
            return false;
        }
        show();
        host.onPanePageChanged(this);
        return true;
    }

    public boolean prev() {
        if (!doc.ready || doc.page <= 0) return false;
        doc.page--;
        show();
        host.onPanePageChanged(this);
        return true;
    }

    public void goTo(int i) {
        if (!doc.ready || i < 0 || i >= doc.pageCount) return;
        doc.page = i;
        show();
        host.onPanePageChanged(this);
    }

    public void dropCache() {
        gen++;
        cache.clear();
    }

    // ---------- InkView.Listener ----------
    @Override public void onInkChanged() { host.onPaneInk(this); }
    @Override public void onSwipe(int dir) { if (dir > 0) next(); else prev(); }
    @Override public void onFingerTap() { host.onPaneFingerTap(this); }
    @Override public void onViewResized() { if (doc.ready) { dropCache(); show(); } }
    @Override public void onTouched() { host.onPaneTouched(this); }
}
