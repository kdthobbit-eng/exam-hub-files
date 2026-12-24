package com.xlstudy.stylusboard;

import android.content.Context;
import android.view.MotionEvent;
import android.view.View;
import android.widget.FrameLayout;

/** अंदर की चीज़ को बड़ा/छोटा करने वाला डिब्बा: दो उँगली से पिंच-ज़ूम और सरकाना, बटन से भी */
public class ZoomFrame extends FrameLayout {
    public interface Listener { void onZoomChanged(float zoom); }

    public static boolean stylusOnly = false;
    public static final float MAX = 5f;

    private View content;
    private float zoom = 1f, tx = 0f, ty = 0f;
    private Listener listener;

    private boolean gesturing = false;
    private int mode = 0; // 1 = सरकाना, 2 = पिंच
    private float sx, sy, stx, sty, sd, sz;

    public ZoomFrame(Context c) {
        super(c);
        setClipChildren(true);
    }

    public void setContent(View v) {
        content = v;
        addView(v, new LayoutParams(LayoutParams.MATCH_PARENT, LayoutParams.MATCH_PARENT));
        v.setPivotX(0);
        v.setPivotY(0);
    }

    public void setListener(Listener l) { listener = l; }
    public float getZoom() { return zoom; }

    public void zoomBy(float f) {
        float nz = clampZ(zoom * f);
        float cx = getWidth() / 2f, cy = getHeight() / 2f;
        float lx = (cx - tx) / zoom, ly = (cy - ty) / zoom;
        zoom = nz;
        tx = cx - lx * zoom;
        ty = cy - ly * zoom;
        apply(true);
    }

    public void reset() { zoom = 1f; tx = 0; ty = 0; apply(true); }

    private float clampZ(float z) { return Math.max(1f, Math.min(MAX, z)); }

    private void apply(boolean notify) {
        float w = getWidth(), h = getHeight();
        if (zoom <= 1.001f) { zoom = 1f; tx = 0; ty = 0; }
        tx = Math.min(0, Math.max(w - w * zoom, tx));
        ty = Math.min(0, Math.max(h - h * zoom, ty));
        if (content != null) {
            content.setScaleX(zoom);
            content.setScaleY(zoom);
            content.setTranslationX(tx);
            content.setTranslationY(ty);
        }
        if (notify && listener != null) listener.onZoomChanged(zoom);
    }

    private static boolean isStylus(MotionEvent e, int i) {
        int t = e.getToolType(i);
        return t == MotionEvent.TOOL_TYPE_STYLUS || t == MotionEvent.TOOL_TYPE_ERASER;
    }

    @Override
    public boolean onInterceptTouchEvent(MotionEvent e) {
        int a = e.getActionMasked();
        if (a == MotionEvent.ACTION_POINTER_DOWN && e.getPointerCount() == 2 && !isStylus(e, 0) && !isStylus(e, 1)) {
            startPinch(e);
            return true;
        }
        if (a == MotionEvent.ACTION_DOWN && zoom > 1.01f && stylusOnly && !isStylus(e, 0)) {
            startPan(e);
            return true;
        }
        return false;
    }

    private void startPan(MotionEvent e) {
        gesturing = true; mode = 1;
        sx = e.getX(); sy = e.getY(); stx = tx; sty = ty;
    }

    private void startPinch(MotionEvent e) {
        gesturing = true; mode = 2;
        sx = (e.getX(0) + e.getX(1)) / 2f; sy = (e.getY(0) + e.getY(1)) / 2f;
        sd = dist(e); sz = zoom; stx = tx; sty = ty;
    }

    private static float dist(MotionEvent e) {
        float dx = e.getX(0) - e.getX(1), dy = e.getY(0) - e.getY(1);
        return (float) Math.max(1, Math.sqrt(dx * dx + dy * dy));
    }

    @Override
    public boolean onTouchEvent(MotionEvent e) {
        if (!gesturing) {
            // बच्चे ने न लिया हुआ छूना: दो उँगली आए तो पिंच
            if (e.getActionMasked() == MotionEvent.ACTION_POINTER_DOWN && e.getPointerCount() == 2) { startPinch(e); return true; }
            return e.getActionMasked() == MotionEvent.ACTION_DOWN;
        }
        switch (e.getActionMasked()) {
            case MotionEvent.ACTION_POINTER_DOWN:
                if (e.getPointerCount() == 2) startPinch(e);
                break;
            case MotionEvent.ACTION_MOVE:
                if (mode == 2 && e.getPointerCount() >= 2) {
                    float mx = (e.getX(0) + e.getX(1)) / 2f, my = (e.getY(0) + e.getY(1)) / 2f;
                    float nz = clampZ(sz * dist(e) / sd);
                    float lx = (sx - stx) / sz, ly = (sy - sty) / sz;
                    zoom = nz;
                    tx = mx - lx * zoom;
                    ty = my - ly * zoom;
                    apply(false);
                } else if (mode == 1) {
                    tx = stx + (e.getX() - sx);
                    ty = sty + (e.getY() - sy);
                    apply(false);
                }
                break;
            case MotionEvent.ACTION_POINTER_UP:
                if (mode == 2 && e.getPointerCount() == 2) {
                    int keep = e.getActionIndex() == 0 ? 1 : 0;
                    mode = 1; sx = e.getX(keep); sy = e.getY(keep); stx = tx; sty = ty;
                }
                break;
            case MotionEvent.ACTION_UP:
            case MotionEvent.ACTION_CANCEL:
                gesturing = false; mode = 0;
                if (listener != null) listener.onZoomChanged(zoom);
                break;
        }
        return true;
    }

    @Override
    protected void onSizeChanged(int w, int h, int ow, int oh) {
        super.onSizeChanged(w, h, ow, oh);
        apply(false);
    }
}
