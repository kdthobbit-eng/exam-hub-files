package com.xlstudy.stylusboard;

import android.graphics.Bitmap;
import android.graphics.BitmapFactory;
import android.graphics.Canvas;
import android.graphics.Color;
import android.graphics.Matrix;
import android.graphics.Paint;
import android.graphics.Rect;
import android.graphics.pdf.PdfRenderer;
import android.media.ExifInterface;
import android.os.Handler;
import android.os.Looper;
import android.os.ParcelFileDescriptor;

import java.io.File;
import java.util.ArrayList;
import java.util.List;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

/** खुली हुई एक चीज़: PDF, फ़ोटो या नोटपैड */
public class BoardDoc {
    public static final int PDF = 0, IMAGE = 1, NOTE = 2, WEB = 3, PPT = 4;

    public interface BitmapCb { void done(Bitmap b); }

    public final int type;
    public final String key;
    public String title;
    public final String path;
    public int pageCount = 1;
    public int page = 0;
    public AnnotationStore store;
    public List<String> notes = new ArrayList<>();
    public boolean ready = false;
    /** वेब के लिए अभी खुला पता */
    public String url;
    /** PPT की स्लाइड का अनुपात (चौड़ाई/ऊँचाई) */
    public float pptAspect = 16f / 9f;

    private final ExecutorService exec = Executors.newSingleThreadExecutor();
    private final Handler ui = new Handler(Looper.getMainLooper());
    private PdfRenderer renderer;
    private ParcelFileDescriptor pfd;
    private float[] pw, ph;
    private Bitmap image;
    private boolean closed = false;

    public BoardDoc(int type, String key, String title, String path) {
        this.type = type;
        this.key = key;
        this.title = title;
        this.path = path;
        if (type == WEB) url = path;
    }

    /** फ़ाइल खोलता है; onReady या onError UI थ्रेड पर */
    public void load(Runnable onReady, BitmapCbErr onError) {
        if (type == WEB || type == PPT) {
            pageCount = 1;
            if (type == WEB) page = 0;
            ready = true;
            ui.post(onReady);
            return;
        }
        if (type == NOTE) {
            pageCount = Math.max(1, store.boardPages);
            ready = true;
            ui.post(onReady);
            return;
        }
        exec.execute(() -> {
            try {
                if (type == PDF) {
                    ParcelFileDescriptor f = ParcelFileDescriptor.open(new File(path), ParcelFileDescriptor.MODE_READ_ONLY);
                    PdfRenderer r = new PdfRenderer(f);
                    int n = r.getPageCount();
                    float[] w = new float[n], h = new float[n];
                    for (int i = 0; i < n; i++) {
                        PdfRenderer.Page p = r.openPage(i);
                        w[i] = p.getWidth();
                        h[i] = p.getHeight();
                        p.close();
                    }
                    pfd = f; renderer = r; pw = w; ph = h;
                    ui.post(() -> { pageCount = n; ready = true; onReady.run(); });
                } else {
                    Bitmap b = decodeImage(path, 2600);
                    if (b == null) throw new Exception("फ़ोटो नहीं खुली");
                    image = b;
                    ui.post(() -> { pageCount = 1; ready = true; onReady.run(); });
                }
            } catch (Throwable t) {
                ui.post(() -> onError.fail(t.getMessage() == null ? t.toString() : t.getMessage()));
            }
        });
    }

    public interface BitmapCbErr { void fail(String msg); }

    public float aspect(int i) {
        if (type == PDF && pw != null && i < pw.length && ph[i] > 0) return pw[i] / ph[i];
        if (type == IMAGE && image != null) return (float) image.getWidth() / image.getHeight();
        if (type == PPT) return pptAspect;
        return 16f / 9f;
    }

    public boolean isPdf() { return type == PDF; }

    /** स्क्रीन के लिए पेज की तस्वीर */
    public void render(int idx, int w, int h, BitmapCb cb) {
        if (type == NOTE || type == WEB || type == PPT || closed) { ui.post(() -> cb.done(null)); return; }
        if (type == IMAGE) { ui.post(() -> cb.done(image)); return; }
        exec.execute(() -> {
            Bitmap b = null;
            try {
                if (!closed && renderer != null && idx < renderer.getPageCount()) b = renderPdf(idx, w, h, false);
            } catch (Throwable t) { t.printStackTrace(); }
            final Bitmap res = b;
            ui.post(() -> cb.done(res));
        });
    }

    private Bitmap renderPdf(int idx, int w, int h, boolean print) {
        PdfRenderer.Page p = renderer.openPage(idx);
        Bitmap b = Bitmap.createBitmap(Math.max(1, w), Math.max(1, h), Bitmap.Config.ARGB_8888);
        b.eraseColor(Color.WHITE);
        p.render(b, null, null, print ? PdfRenderer.Page.RENDER_MODE_FOR_PRINT : PdfRenderer.Page.RENDER_MODE_FOR_DISPLAY);
        p.close();
        return b;
    }

    /** PDF सेव के लिए पेज का आकार (पॉइंट में) */
    public int[] pageSizePt(int i) {
        if (type == PDF && pw != null && i < pw.length) return new int[]{Math.max(1, Math.round(pw[i])), Math.max(1, Math.round(ph[i]))};
        float a = aspect(i);
        if (a >= 1) return new int[]{960, Math.max(1, Math.round(960 / a))};
        return new int[]{Math.max(1, Math.round(842 * a)), 842};
    }

    /** इसी doc के थ्रेड पर काम चलाता है (PDF सेव के लिए) */
    public void runOnDocThread(Runnable r) { if (!closed) exec.execute(r); }

    /** सिर्फ़ runOnDocThread के अंदर से */
    public Bitmap exportBitmap(int idx, int bw, int bh) {
        if (type == PDF && renderer != null) return renderPdf(idx, bw, bh, true);
        Bitmap b = Bitmap.createBitmap(Math.max(1, bw), Math.max(1, bh), Bitmap.Config.ARGB_8888);
        b.eraseColor(Color.WHITE);
        if (type == IMAGE && image != null) {
            new Canvas(b).drawBitmap(image, null, new Rect(0, 0, bw, bh), new Paint(Paint.FILTER_BITMAP_FLAG));
        }
        return b;
    }

    public void close() {
        closed = true;
        exec.execute(() -> {
            try { if (renderer != null) renderer.close(); } catch (Exception ignored) { }
            try { if (pfd != null) pfd.close(); } catch (Exception ignored) { }
            renderer = null; pfd = null;
        });
        exec.shutdown();
    }

    static Bitmap decodeImage(String path, int maxSide) throws Exception {
        BitmapFactory.Options o = new BitmapFactory.Options();
        o.inJustDecodeBounds = true;
        BitmapFactory.decodeFile(path, o);
        if (o.outWidth <= 0 || o.outHeight <= 0) return null;
        int s = 1;
        while (Math.max(o.outWidth, o.outHeight) / (s * 2) >= maxSide) s *= 2;
        BitmapFactory.Options o2 = new BitmapFactory.Options();
        o2.inSampleSize = s;
        Bitmap b = BitmapFactory.decodeFile(path, o2);
        if (b == null) return null;
        int deg = 0;
        try {
            int ori = new ExifInterface(path).getAttributeInt(ExifInterface.TAG_ORIENTATION, ExifInterface.ORIENTATION_NORMAL);
            if (ori == ExifInterface.ORIENTATION_ROTATE_90) deg = 90;
            else if (ori == ExifInterface.ORIENTATION_ROTATE_180) deg = 180;
            else if (ori == ExifInterface.ORIENTATION_ROTATE_270) deg = 270;
        } catch (Exception ignored) { }
        if (deg != 0) {
            Matrix m = new Matrix();
            m.postRotate(deg);
            Bitmap r = Bitmap.createBitmap(b, 0, 0, b.getWidth(), b.getHeight(), m, true);
            if (r != b) b.recycle();
            b = r;
        }
        float big = Math.max(b.getWidth(), b.getHeight());
        if (big > maxSide) {
            float k = maxSide / big;
            Bitmap r = Bitmap.createScaledBitmap(b, Math.round(b.getWidth() * k), Math.round(b.getHeight() * k), true);
            if (r != b) b.recycle();
            b = r;
        }
        return b;
    }
}
