package com.xlstudy.stylusboard;

import android.content.Context;
import android.graphics.Bitmap;
import android.graphics.Canvas;
import android.graphics.Color;
import android.graphics.Paint;
import android.graphics.Path;
import android.graphics.RectF;
import android.util.AttributeSet;
import android.view.MotionEvent;
import android.view.View;

/** स्लाइड दिखाने और उस पर स्टाइलस/उँगली से लिखने वाला व्यू */
public class InkView extends View {

    public interface Listener {
        void onInkChanged();
        void onSwipe(int dir);
        void onFingerTap();
        void onViewResized();
        void onTouched();
        /** छोटा सा टैप (सिर्फ़ जब setTapMode चालू हो), 0..1 पेज के हिसाब से */
        void onInkTap(float nx, float ny);
    }

    public static final int TOOL_PEN = 0;
    public static final int TOOL_HL = 1;
    public static final int TOOL_ERASER = 2;

    private Listener listener;
    private Bitmap pageBitmap;
    private float aspect = 16f / 9f;
    private PageState state;
    private final RectF pageRect = new RectF();

    private Bitmap inkLayer;
    private Canvas inkCanvas;
    private boolean inkDirty = true;

    private Stroke current;
    private int tool = TOOL_PEN;
    private int penColor = 0xFF000000;
    private int hlColor = 0xFFFFEB3B;
    private float penPx = 4f, hlPx = 24f;
    private boolean stylusOnly = false;
    private boolean pressureOn = true;

    private final Paint paint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final Paint bmpPaint = new Paint(Paint.FILTER_BITMAP_FLAG | Paint.ANTI_ALIAS_FLAG);
    private final Paint whitePaint = new Paint();
    private final Paint cursorPaint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final Paint textPaint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final Path tmpPath = new Path();

    private int activeId = -1;
    private boolean activeIsStylus = false;
    private boolean erasing = false, erasedAny = false;
    private float eraseX, eraseY;
    private int fingerId = -1;
    private boolean fingerValid = false;
    private float downX, downY;
    private long downTime;
    private final float density;

    public InkView(Context c, AttributeSet a) {
        super(c, a);
        density = getResources().getDisplayMetrics().density;
        whitePaint.setColor(Color.WHITE);
        cursorPaint.setStyle(Paint.Style.STROKE);
        cursorPaint.setStrokeWidth(2 * density);
        cursorPaint.setColor(0xFF607D8B);
        textPaint.setColor(0xFFDDDDDD);
        textPaint.setTextSize(22 * density);
        textPaint.setTextAlign(Paint.Align.CENTER);
        setFocusable(true);
    }

    public void setListener(Listener l) { listener = l; }

    private String emptyText = "खुल रहा है…";
    public void setEmptyText(String t) { emptyText = t; invalidate(); }
    public boolean isDrawing() { return activeId != -1; }

    /** पारदर्शी परत (वेब पेज के ऊपर लिखने के लिए) */
    private boolean transparent = false;
    private boolean fit = false;
    private boolean tapMode = false;
    private long strokeStart = 0;
    public void setTapMode(boolean b) { tapMode = b; }
    private boolean directDraw = false;
    /** ज़ूम होने पर लकीरें सीधे बनें ताकि धुँधली न दिखें */
    public void setDirectDraw(boolean b) { if (b != directDraw) { directDraw = b; if (!b) inkDirty = true; invalidate(); } }
    /** पारदर्शी, पर पेज का आयत अनुपात के हिसाब से (PPT के ऊपर) */
    public void setOverlayFit(float aspect) { transparent = true; fit = true; this.aspect = aspect > 0 ? aspect : 16f / 9f; computeRect(); inkDirty = true; invalidate(); }
    public void setTransparent(boolean t) { transparent = t; computeRect(); inkDirty = true; invalidate(); }

    // ---------- सेटिंग ----------
    public void setTool(int t) { tool = t; }
    public int getTool() { return tool; }
    public void setColorForTool(int c) {
        if (tool == TOOL_HL) hlColor = c; else penColor = c;
    }
    public int getPenColor() { return penColor; }
    public int getHlColor() { return hlColor; }
    public void setPenColor(int c) { penColor = c; }
    public void setHlColor(int c) { hlColor = c; }
    public void setPenPx(float px) { penPx = px; }
    public void setHlPx(float px) { hlPx = px; }
    public void setStylusOnly(boolean b) { stylusOnly = b; cancelCurrent(); }
    public void setPressureOn(boolean b) { pressureOn = b; }

    public void setPage(Bitmap bmp, float aspect, PageState st) {
        cancelCurrent();
        pageBitmap = bmp;
        this.aspect = aspect > 0 ? aspect : 16f / 9f;
        state = st;
        computeRect();
        inkDirty = true;
        invalidate();
    }

    public void setBitmap(Bitmap bmp) {
        pageBitmap = bmp;
        invalidate();
    }

    public void clearDoc() {
        cancelCurrent();
        pageBitmap = null;
        state = null;
        inkDirty = true;
        invalidate();
    }

    public void refreshInk() {
        inkDirty = true;
        invalidate();
    }

    public RectF getPageRect() { return pageRect; }

    // ---------- आकार ----------
    private void computeRect() {
        float vw = getWidth(), vh = getHeight();
        if (vw <= 0 || vh <= 0) { pageRect.set(0, 0, 0, 0); return; }
        if (transparent && !fit) { pageRect.set(0, 0, vw, vh); return; }
        float w, h;
        if (vw / vh > aspect) { h = vh; w = h * aspect; } else { w = vw; h = w / aspect; }
        float l = (vw - w) / 2f, t = (vh - h) / 2f;
        pageRect.set(l, t, l + w, t + h);
    }

    @Override
    protected void onSizeChanged(int w, int h, int ow, int oh) {
        super.onSizeChanged(w, h, ow, oh);
        computeRect();
        if (w > 0 && h > 0) {
            inkLayer = Bitmap.createBitmap(w, h, Bitmap.Config.ARGB_8888);
            inkCanvas = new Canvas(inkLayer);
        }
        inkDirty = true;
        if (listener != null) post(() -> listener.onViewResized());
    }

    // ---------- बनाना ----------
    private static float pf(float p) {
        float f = 0.65f + 0.6f * p;
        return Math.max(0.6f, Math.min(1.3f, f));
    }

    /** एक लकीर को दिए गए आयत (पेज) में बनाता है। एक्सपोर्ट में भी यही इस्तेमाल होता है। */
    public static void drawStroke(Canvas c, Stroke s, float l, float t, float w, float h, Paint paint, Path path) {
        if (s == null || s.n == 0) return;
        float base = Math.max(0.6f, s.width * w);
        paint.setAntiAlias(true);
        paint.setStrokeCap(Paint.Cap.ROUND);
        paint.setStrokeJoin(Paint.Join.ROUND);
        paint.setShader(null);
        paint.setXfermode(null);
        int col = s.color;
        if (s.type == Stroke.HIGHLIGHTER) col = (col & 0x00FFFFFF) | 0x66000000;
        paint.setColor(col);
        if (s.n == 1) {
            paint.setStyle(Paint.Style.FILL);
            float r = base / 2f * (s.type == Stroke.PEN ? pf(s.p(0)) : 1f);
            c.drawCircle(l + s.x(0) * w, t + s.y(0) * h, r, paint);
            return;
        }
        paint.setStyle(Paint.Style.STROKE);
        if (s.type == Stroke.PEN && s.pressured) {
            for (int i = 1; i < s.n; i++) {
                paint.setStrokeWidth(base * pf((s.p(i - 1) + s.p(i)) / 2f));
                c.drawLine(l + s.x(i - 1) * w, t + s.y(i - 1) * h, l + s.x(i) * w, t + s.y(i) * h, paint);
            }
            return;
        }
        paint.setStrokeWidth(base);
        path.reset();
        float px = l + s.x(0) * w, py = t + s.y(0) * h;
        path.moveTo(px, py);
        for (int i = 1; i < s.n; i++) {
            float x = l + s.x(i) * w, y = t + s.y(i) * h;
            path.quadTo(px, py, (px + x) / 2f, (py + y) / 2f);
            px = x; py = y;
        }
        path.lineTo(px, py);
        c.drawPath(path, paint);
    }

    private void drawOne(Canvas c, Stroke s) {
        drawStroke(c, s, pageRect.left, pageRect.top, pageRect.width(), pageRect.height(), paint, tmpPath);
    }

    private void rebuildInk() {
        if (inkLayer == null) return;
        inkLayer.eraseColor(Color.TRANSPARENT);
        if (state != null) {
            inkCanvas.save();
            inkCanvas.clipRect(pageRect);
            for (Stroke s : state.strokes) drawOne(inkCanvas, s);
            inkCanvas.restore();
        }
        inkDirty = false;
    }

    @Override
    protected void onDraw(Canvas canvas) {
        if (!transparent) canvas.drawColor(0xFF2B2B2B);
        if (state == null) {
            if (transparent) return;
            if (emptyText != null) canvas.drawText(emptyText, getWidth() / 2f, getHeight() / 2f, textPaint);
            return;
        }
        if (!transparent) canvas.drawRect(pageRect, whitePaint);
        if (pageBitmap != null && !pageBitmap.isRecycled()) canvas.drawBitmap(pageBitmap, null, pageRect, bmpPaint);
        if (directDraw) {
            canvas.save();
            canvas.clipRect(pageRect);
            for (Stroke st : state.strokes) drawOne(canvas, st);
            canvas.restore();
        } else {
            if (inkDirty) rebuildInk();
            if (inkLayer != null) canvas.drawBitmap(inkLayer, 0, 0, null);
        }
        if (current != null) {
            canvas.save();
            canvas.clipRect(pageRect);
            drawOne(canvas, current);
            canvas.restore();
        }
        if (erasing) canvas.drawCircle(eraseX, eraseY, eraserRadius(), cursorPaint);
    }

    // ---------- छूना ----------
    private static boolean isStylus(int tt) {
        return tt == MotionEvent.TOOL_TYPE_STYLUS || tt == MotionEvent.TOOL_TYPE_ERASER;
    }

    private float eraserRadius() { return 14 * density + penPx; }

    @Override
    public boolean onTouchEvent(MotionEvent e) {
        int action = e.getActionMasked();
        if (action == MotionEvent.ACTION_DOWN && listener != null) listener.onTouched();
        // वेब पर 'सिर्फ़ स्टाइलस' में उँगली नीचे के पेज को सरकाती है
        if (transparent && !fit && stylusOnly && action == MotionEvent.ACTION_DOWN && !isStylus(e.getToolType(0))) return false;
        if (state == null) return true;
        int idx = e.getActionIndex();
        switch (action) {
            case MotionEvent.ACTION_DOWN:
            case MotionEvent.ACTION_POINTER_DOWN: {
                int tt = e.getToolType(idx);
                int pid = e.getPointerId(idx);
                if (isStylus(tt)) {
                    if (activeId != -1) endActive(false);
                    fingerValid = false;
                    begin(e, idx, pid, tt);
                } else if (stylusOnly) {
                    if (action == MotionEvent.ACTION_DOWN) {
                        fingerId = pid; fingerValid = true;
                        downX = e.getX(idx); downY = e.getY(idx); downTime = e.getEventTime();
                    } else {
                        fingerValid = false;
                    }
                } else {
                    if (action == MotionEvent.ACTION_DOWN) begin(e, idx, pid, tt);
                    else if (activeId != -1 && !activeIsStylus) cancelCurrent();
                }
                return true;
            }
            case MotionEvent.ACTION_MOVE: {
                if (activeId != -1) {
                    int pi = e.findPointerIndex(activeId);
                    if (pi >= 0) moveTo(e, pi);
                }
                return true;
            }
            case MotionEvent.ACTION_POINTER_UP:
            case MotionEvent.ACTION_UP: {
                int pid = e.getPointerId(idx);
                if (pid == activeId) {
                    point(e.getX(idx), e.getY(idx), e.getPressure(idx));
                    endActive(true);
                } else if (pid == fingerId) {
                    fingerUp(e, idx);
                }
                if (action == MotionEvent.ACTION_UP) { activeId = -1; fingerId = -1; }
                return true;
            }
            case MotionEvent.ACTION_CANCEL:
                cancelCurrent();
                fingerId = -1;
                return true;
        }
        return true;
    }

    private void fingerUp(MotionEvent e, int idx) {
        if (!fingerValid || listener == null) { fingerId = -1; return; }
        float dx = e.getX(idx) - downX, dy = e.getY(idx) - downY;
        long dt = e.getEventTime() - downTime;
        float need = Math.max(80 * density, getWidth() * 0.10f);
        if (Math.abs(dx) > need && Math.abs(dx) > 1.5f * Math.abs(dy)) {
            listener.onSwipe(dx < 0 ? 1 : -1);
        } else if (Math.abs(dx) < 14 * density && Math.abs(dy) < 14 * density && dt < 350) {
            listener.onFingerTap();
        }
        fingerId = -1;
        fingerValid = false;
    }

    private void begin(MotionEvent e, int idx, int pid, int tt) {
        activeId = pid;
        activeIsStylus = isStylus(tt);
        int bs = e.getButtonState();
        boolean eraser = tool == TOOL_ERASER || tt == MotionEvent.TOOL_TYPE_ERASER
                || (activeIsStylus && (bs & (MotionEvent.BUTTON_STYLUS_PRIMARY | MotionEvent.BUTTON_SECONDARY)) != 0);
        float x = e.getX(idx), y = e.getY(idx);
        if (eraser) {
            erasing = true;
            erasedAny = false;
            current = null;
            eraseAt(x, y);
        } else {
            erasing = false;
            if (pageRect.width() <= 0) { activeId = -1; return; }
            boolean hl = tool == TOOL_HL;
            float px = hl ? hlPx : penPx;
            current = new Stroke(hl ? Stroke.HIGHLIGHTER : Stroke.PEN, hl ? hlColor : penColor, px / pageRect.width());
            strokeStart = e.getEventTime();
            addPoint(x, y, e.getPressure(idx), true);
        }
        invalidate();
    }

    private void moveTo(MotionEvent e, int pi) {
        int hs = e.getHistorySize();
        for (int h = 0; h < hs; h++) {
            point(e.getHistoricalX(pi, h), e.getHistoricalY(pi, h), e.getHistoricalPressure(pi, h));
        }
        point(e.getX(pi), e.getY(pi), e.getPressure(pi));
        invalidate();
    }

    private void point(float x, float y, float p) {
        if (erasing) eraseAt(x, y);
        else if (current != null) addPoint(x, y, p, false);
    }

    private void addPoint(float x, float y, float p, boolean first) {
        float w = pageRect.width(), h = pageRect.height();
        float nx = (x - pageRect.left) / w, ny = (y - pageRect.top) / h;
        float pr = 1f;
        if (pressureOn && activeIsStylus) pr = Math.max(0f, Math.min(1f, p));
        if (!first && current.n > 0) {
            float lx = current.x(current.n - 1), ly = current.y(current.n - 1);
            float ddx = (nx - lx) * w, ddy = (ny - ly) * h;
            if (ddx * ddx + ddy * ddy < 0.6f) return;
        }
        current.add(nx, ny, pr);
    }

    private void endActive(boolean commit) {
        if (erasing) {
            erasing = false;
            if (erasedAny && listener != null) listener.onInkChanged();
        } else if (current != null) {
            if (commit && tapMode && listener != null && isTap(current)) {
                float tx = current.x(0), ty = current.y(0);
                current = null;
                activeId = -1;
                invalidate();
                listener.onInkTap(tx, ty);
                return;
            }
            if (commit && state != null) {
                current.finish();
                state.checkpoint();
                state.strokes.add(current);
                if (!inkDirty && inkCanvas != null) {
                    inkCanvas.save();
                    inkCanvas.clipRect(pageRect);
                    drawOne(inkCanvas, current);
                    inkCanvas.restore();
                }
                if (listener != null) listener.onInkChanged();
            }
            current = null;
        }
        activeId = -1;
        invalidate();
    }

    private boolean isTap(Stroke s) {
        if (android.os.SystemClock.uptimeMillis() - strokeStart > 350) return false;
        float w = pageRect.width(), h = pageRect.height(), lim = 12 * density;
        float minx = 1e9f, maxx = -1e9f, miny = 1e9f, maxy = -1e9f;
        for (int i = 0; i < s.n; i++) {
            minx = Math.min(minx, s.x(i)); maxx = Math.max(maxx, s.x(i));
            miny = Math.min(miny, s.y(i)); maxy = Math.max(maxy, s.y(i));
        }
        return (maxx - minx) * w < lim && (maxy - miny) * h < lim;
    }

    private void cancelCurrent() {
        current = null;
        if (erasing) {
            erasing = false;
            if (erasedAny && listener != null) listener.onInkChanged();
        }
        activeId = -1;
        invalidate();
    }

    private void eraseAt(float x, float y) {
        eraseX = x; eraseY = y;
        if (state == null) return;
        float w = pageRect.width(), h = pageRect.height(), l = pageRect.left, t = pageRect.top;
        float r = eraserRadius();
        boolean removed = false;
        for (int k = state.strokes.size() - 1; k >= 0; k--) {
            Stroke s = state.strokes.get(k);
            float rr = r + s.width * w / 2f;
            if (hits(s, x, y, rr, l, t, w, h)) {
                if (!erasedAny) { state.checkpoint(); erasedAny = true; }
                state.strokes.remove(k);
                removed = true;
            }
        }
        if (removed) inkDirty = true;
    }

    private static boolean hits(Stroke s, float x, float y, float r, float l, float t, float w, float h) {
        float r2 = r * r;
        if (s.n == 1) {
            float dx = l + s.x(0) * w - x, dy = t + s.y(0) * h - y;
            return dx * dx + dy * dy <= r2;
        }
        for (int i = 1; i < s.n; i++) {
            float ax = l + s.x(i - 1) * w, ay = t + s.y(i - 1) * h;
            float bx = l + s.x(i) * w, by = t + s.y(i) * h;
            float vx = bx - ax, vy = by - ay;
            float len = vx * vx + vy * vy;
            float u = len > 0 ? ((x - ax) * vx + (y - ay) * vy) / len : 0;
            u = Math.max(0, Math.min(1, u));
            float cx = ax + u * vx - x, cy = ay + u * vy - y;
            if (cx * cx + cy * cy <= r2) return true;
        }
        return false;
    }

    // ---------- बटन वाले काम ----------
    public boolean undo() {
        if (state == null || !state.undo()) return false;
        refreshInk();
        if (listener != null) listener.onInkChanged();
        return true;
    }

    public boolean redo() {
        if (state == null || !state.redo()) return false;
        refreshInk();
        if (listener != null) listener.onInkChanged();
        return true;
    }

    public boolean clearPage() {
        if (state == null || !state.clear()) return false;
        refreshInk();
        if (listener != null) listener.onInkChanged();
        return true;
    }
}
