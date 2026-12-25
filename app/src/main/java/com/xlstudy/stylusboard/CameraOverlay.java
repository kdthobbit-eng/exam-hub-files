package com.xlstudy.stylusboard;

import android.annotation.SuppressLint;
import android.app.Activity;
import android.content.Context;
import android.graphics.Bitmap;
import android.graphics.Canvas;
import android.graphics.Color;
import android.graphics.ImageFormat;
import android.graphics.Matrix;
import android.graphics.Paint;
import android.graphics.Path;
import android.graphics.RectF;
import android.hardware.camera2.CameraCaptureSession;
import android.hardware.camera2.CameraCharacteristics;
import android.hardware.camera2.CameraDevice;
import android.hardware.camera2.CameraManager;
import android.hardware.camera2.CaptureRequest;
import android.hardware.camera2.params.StreamConfigurationMap;
import android.media.Image;
import android.media.ImageReader;
import android.os.Handler;
import android.os.HandlerThread;
import android.os.Looper;
import android.os.SystemClock;
import android.util.Size;
import android.util.TypedValue;
import android.view.Gravity;
import android.view.MotionEvent;
import android.view.Surface;
import android.view.View;
import android.widget.Button;
import android.widget.FrameLayout;
import android.widget.LinearLayout;

import com.google.mlkit.vision.common.InputImage;
import com.google.mlkit.vision.segmentation.Segmentation;
import com.google.mlkit.vision.segmentation.SegmentationMask;
import com.google.mlkit.vision.segmentation.Segmenter;
import com.google.mlkit.vision.segmentation.selfie.SelfieSegmenterOptions;

import java.nio.ByteBuffer;
import java.util.Collections;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

/** स्लाइड के ऊपर सामने वाला कैमरा; पीछे का दृश्य हटाकर (ML Kit Selfie Segmentation) या डिब्बे में */
public class CameraOverlay extends FrameLayout {

    public interface Host { void onCameraMessage(String m); void onCameraClosed(); }

    private final Activity act;
    private final Host host;
    private final CamView cam;
    private final LinearLayout controls;
    private final Button bgBtn;
    private final Handler ui = new Handler(Looper.getMainLooper());
    private final ExecutorService work = Executors.newSingleThreadExecutor();
    private final float density;

    private HandlerThread camThread;
    private Handler camHandler;
    private CameraDevice device;
    private CameraCaptureSession session;
    private ImageReader reader;
    private Segmenter segmenter;
    private int sensorOrientation = 270;
    private boolean front = true;
    private volatile boolean busy = false;
    private long lastFrame = 0;
    public boolean removeBg = true;
    private boolean segFailed = false;
    private boolean running = false;

    public CameraOverlay(Activity a, Host h) {
        super(a);
        act = a;
        host = h;
        density = getResources().getDisplayMetrics().density;
        cam = new CamView(a);
        addView(cam, new LayoutParams(LayoutParams.MATCH_PARENT, LayoutParams.MATCH_PARENT));

        controls = new LinearLayout(a);
        controls.setOrientation(LinearLayout.HORIZONTAL);
        controls.setGravity(Gravity.CENTER);
        controls.setBackgroundResource(R.drawable.mini_bg);
        controls.setPadding(dp(4), dp(4), dp(4), dp(4));
        bgBtn = cbtn("🎭 BG: Removed", v -> { removeBg = !removeBg; updateBgBtn(); kick(); });
        controls.addView(bgBtn);
        controls.addView(cbtn("−", v -> { resizeBy(0.85f); kick(); }));
        controls.addView(cbtn("+", v -> { resizeBy(1.18f); kick(); }));
        controls.addView(cbtn("🔄 Flip", v -> { front = !front; restart(); kick(); }));
        controls.addView(cbtn("✕ Off", v -> host.onCameraClosed()));
        LayoutParams clp = new LayoutParams(LayoutParams.WRAP_CONTENT, LayoutParams.WRAP_CONTENT, Gravity.TOP | Gravity.CENTER_HORIZONTAL);
        addView(controls, clp);
        controls.setVisibility(GONE);
        setElevation(dp(6));
    }

    private int dp(int v) { return Math.round(v * density); }

    private Button cbtn(String t, OnClickListener l) {
        Button b = new Button(getContext(), null, 0, android.R.style.Widget_Material_Button_Borderless);
        b.setText(t);
        b.setAllCaps(false);
        b.setTextColor(Color.WHITE);
        b.setTextSize(TypedValue.COMPLEX_UNIT_SP, 12);
        b.setMinWidth(0); b.setMinimumWidth(0); b.setMinHeight(0); b.setMinimumHeight(0);
        b.setPadding(dp(8), dp(6), dp(8), dp(6));
        b.setOnClickListener(l);
        return b;
    }

    private void updateBgBtn() { bgBtn.setText(removeBg ? "🎭 BG: Removed" : "🎭 BG: Kept"); cam.invalidate(); }

    private final Runnable hideControls = () -> controls.setVisibility(GONE);
    private void kick() {
        controls.setVisibility(VISIBLE);
        ui.removeCallbacks(hideControls);
        ui.postDelayed(hideControls, 3500);
    }

    private void resizeBy(float f) {
        View parent = (View) getParent();
        int pw = parent == null ? 2000 : parent.getWidth(), ph = parent == null ? 1200 : parent.getHeight();
        FrameLayout.LayoutParams lp = (FrameLayout.LayoutParams) getLayoutParams();
        int w = Math.round(lp.width * f), h = Math.round(lp.height * f);
        w = Math.max(dp(140), Math.min(Math.round(pw * 0.9f), w));
        h = Math.max(dp(180), Math.min(Math.round(ph * 0.95f), h));
        lp.width = w; lp.height = h;
        setLayoutParams(lp);
        post(this::clampPos);
    }

    private void clampPos() {
        View parent = (View) getParent();
        if (parent == null) return;
        float maxX = parent.getWidth() - getWidth(), maxY = parent.getHeight() - getHeight();
        setX(Math.max(0, Math.min(maxX, getX())));
        setY(Math.max(0, Math.min(maxY, getY())));
    }

    // ---------- खिसकाना / छोटा-बड़ा (उँगली से); स्टाइलस नीचे की स्लाइड पर लिखता है ----------
    private float dX, dY, dDist;
    private int mode = 0;
    private long downT;

    @Override
    public boolean dispatchTouchEvent(MotionEvent e) {
        if (e.getActionMasked() == MotionEvent.ACTION_DOWN) {
            int t = e.getToolType(0);
            if (t == MotionEvent.TOOL_TYPE_STYLUS || t == MotionEvent.TOOL_TYPE_ERASER) return false;
        }
        return super.dispatchTouchEvent(e);
    }

    @SuppressLint("ClickableViewAccessibility")
    @Override
    public boolean onTouchEvent(MotionEvent e) {
        switch (e.getActionMasked()) {
            case MotionEvent.ACTION_DOWN:
                mode = 1; dX = e.getRawX() - getX(); dY = e.getRawY() - getY(); downT = SystemClock.uptimeMillis();
                return true;
            case MotionEvent.ACTION_POINTER_DOWN:
                if (e.getPointerCount() == 2) { mode = 2; dDist = dist(e); }
                return true;
            case MotionEvent.ACTION_MOVE:
                if (mode == 1) { setX(e.getRawX() - dX); setY(e.getRawY() - dY); clampPos(); }
                else if (mode == 2 && e.getPointerCount() >= 2) {
                    float d = dist(e);
                    if (Math.abs(d / dDist - 1) > 0.06f) { resizeBy(d / dDist); dDist = d; }
                }
                return true;
            case MotionEvent.ACTION_UP:
                if (mode == 1 && SystemClock.uptimeMillis() - downT < 250) kick();
                mode = 0;
                return true;
            case MotionEvent.ACTION_CANCEL:
                mode = 0;
                return true;
        }
        return true;
    }

    private static float dist(MotionEvent e) {
        float x = e.getX(0) - e.getX(1), y = e.getY(0) - e.getY(1);
        return (float) Math.max(1, Math.sqrt(x * x + y * y));
    }

    // ---------- कैमरा ----------
    @SuppressLint("MissingPermission")
    public void start() {
        if (running) return;
        running = true;
        try {
            if (segmenter == null) {
                segmenter = Segmentation.getClient(new SelfieSegmenterOptions.Builder()
                        .setDetectorMode(SelfieSegmenterOptions.STREAM_MODE).build());
            }
        } catch (Throwable t) { segFailed = true; }
        camThread = new HandlerThread("xlcam");
        camThread.start();
        camHandler = new Handler(camThread.getLooper());
        try {
            CameraManager cm = (CameraManager) act.getSystemService(Context.CAMERA_SERVICE);
            String id = null;
            for (String c : cm.getCameraIdList()) {
                Integer f = cm.getCameraCharacteristics(c).get(CameraCharacteristics.LENS_FACING);
                if (f != null && f == (front ? CameraCharacteristics.LENS_FACING_FRONT : CameraCharacteristics.LENS_FACING_BACK)) { id = c; break; }
            }
            if (id == null && cm.getCameraIdList().length > 0) id = cm.getCameraIdList()[0];
            if (id == null) throw new Exception("कैमरा नहीं मिला");
            CameraCharacteristics ch = cm.getCameraCharacteristics(id);
            Integer so = ch.get(CameraCharacteristics.SENSOR_ORIENTATION);
            sensorOrientation = so == null ? 270 : so;
            StreamConfigurationMap map = ch.get(CameraCharacteristics.SCALER_STREAM_CONFIGURATION_MAP);
            Size best = new Size(640, 480);
            if (map != null) {
                Size[] sizes = map.getOutputSizes(ImageFormat.YUV_420_888);
                long bestScore = Long.MAX_VALUE;
                for (Size s : sizes) {
                    long score = Math.abs((long) s.getWidth() * s.getHeight() - 640L * 480) + (s.getWidth() * 3 == s.getHeight() * 4 ? 0 : 50000);
                    if (score < bestScore) { bestScore = score; best = s; }
                }
            }
            reader = ImageReader.newInstance(best.getWidth(), best.getHeight(), ImageFormat.YUV_420_888, 2);
            reader.setOnImageAvailableListener(this::onFrame, camHandler);
            cm.openCamera(id, new CameraDevice.StateCallback() {
                @Override public void onOpened(CameraDevice d) {
                    device = d;
                    try {
                        d.createCaptureSession(Collections.singletonList(reader.getSurface()), new CameraCaptureSession.StateCallback() {
                            @Override public void onConfigured(CameraCaptureSession s) {
                                session = s;
                                try {
                                    CaptureRequest.Builder b = d.createCaptureRequest(CameraDevice.TEMPLATE_PREVIEW);
                                    b.addTarget(reader.getSurface());
                                    s.setRepeatingRequest(b.build(), null, camHandler);
                                } catch (Exception e) { fail("कैमरा चालू नहीं हुआ: " + e.getMessage()); }
                            }
                            @Override public void onConfigureFailed(CameraCaptureSession s) { fail("कैमरा चालू नहीं हुआ"); }
                        }, camHandler);
                    } catch (Exception e) { fail("कैमरा चालू नहीं हुआ: " + e.getMessage()); }
                }
                @Override public void onDisconnected(CameraDevice d) { d.close(); device = null; }
                @Override public void onError(CameraDevice d, int err) { d.close(); device = null; fail("कैमरा नहीं खुला (गड़बड़ी " + err + ")"); }
            }, camHandler);
        } catch (Exception e) {
            fail("कैमरा नहीं खुला: " + e.getMessage());
        }
    }

    private void fail(String m) { ui.post(() -> host.onCameraMessage(m)); }

    public void stop() {
        running = false;
        try { if (session != null) session.close(); } catch (Exception ignored) { }
        session = null;
        try { if (device != null) device.close(); } catch (Exception ignored) { }
        device = null;
        try { if (reader != null) reader.close(); } catch (Exception ignored) { }
        reader = null;
        if (camThread != null) { camThread.quitSafely(); camThread = null; }
    }

    private void restart() { stop(); start(); }

    public void release() {
        stop();
        try { if (segmenter != null) segmenter.close(); } catch (Exception ignored) { }
        segmenter = null;
        work.shutdown();
    }

    private int displayDegrees() {
        int r = act.getWindowManager().getDefaultDisplay().getRotation();
        return r == Surface.ROTATION_90 ? 90 : r == Surface.ROTATION_180 ? 180 : r == Surface.ROTATION_270 ? 270 : 0;
    }

    private void onFrame(ImageReader r) {
        Image img = null;
        try { img = r.acquireLatestImage(); } catch (Exception ignored) { }
        if (img == null) return;
        long now = SystemClock.uptimeMillis();
        if (busy || now - lastFrame < 50) { img.close(); return; }
        lastFrame = now;
        busy = true;
        final Bitmap raw;
        try { raw = yuvToBitmap(img); } catch (Exception e) { img.close(); busy = false; return; }
        img.close();
        final int rot = front ? (sensorOrientation + displayDegrees()) % 360 : (sensorOrientation - displayDegrees() + 360) % 360;
        final boolean mirror = front;
        work.execute(() -> {
            try {
                Matrix m = new Matrix();
                m.postRotate(rot);
                if (mirror) m.postScale(-1, 1);
                Bitmap up = Bitmap.createBitmap(raw, 0, 0, raw.getWidth(), raw.getHeight(), m, true);
                if (removeBg && !segFailed && segmenter != null) {
                    segmenter.process(InputImage.fromBitmap(up, 0))
                            .addOnSuccessListener(work, mask -> show(applyMask(up, mask)))
                            .addOnFailureListener(work, e -> {
                                if (!segFailed) { segFailed = true; fail("पीछे का दृश्य हटाने वाला हिस्सा इस टैबलेट पर नहीं चला, कैमरा डिब्बे में दिखेगा"); }
                                show(up);
                            });
                } else {
                    show(up);
                }
            } catch (Throwable t) { busy = false; }
        });
    }

    private void show(Bitmap b) {
        ui.post(() -> { cam.setFrame(b, removeBg && !segFailed); busy = false; });
    }

    private static Bitmap applyMask(Bitmap bmp, SegmentationMask mask) {
        int w = bmp.getWidth(), h = bmp.getHeight();
        ByteBuffer buf = mask.getBuffer();
        buf.rewind();
        int mw = mask.getWidth(), mh = mask.getHeight();
        int[] px = new int[w * h];
        bmp.getPixels(px, 0, w, 0, 0, w, h);
        for (int y = 0; y < h; y++) {
            int my = Math.min(mh - 1, y * mh / h);
            for (int x = 0; x < w; x++) {
                int mx = Math.min(mw - 1, x * mw / w);
                float c = buf.getFloat((my * mw + mx) * 4);
                int a = c <= 0.35f ? 0 : c >= 0.8f ? 255 : Math.round((c - 0.35f) / 0.45f * 255);
                int i = y * w + x;
                px[i] = (a << 24) | (px[i] & 0x00FFFFFF);
            }
        }
        return Bitmap.createBitmap(px, w, h, Bitmap.Config.ARGB_8888);
    }

    private static Bitmap yuvToBitmap(Image img) {
        int w = img.getWidth(), h = img.getHeight();
        Image.Plane[] p = img.getPlanes();
        ByteBuffer yb = p[0].getBuffer(), ub = p[1].getBuffer(), vb = p[2].getBuffer();
        int yRow = p[0].getRowStride(), uvRow = p[1].getRowStride(), uvPix = p[1].getPixelStride();
        int[] out = new int[w * h];
        for (int y = 0; y < h; y++) {
            int yo = y * yRow, uvo = (y >> 1) * uvRow;
            for (int x = 0; x < w; x++) {
                int Y = (yb.get(yo + x) & 0xFF) - 16;
                int uvi = uvo + (x >> 1) * uvPix;
                int U = (ub.get(uvi) & 0xFF) - 128, V = (vb.get(uvi) & 0xFF) - 128;
                if (Y < 0) Y = 0;
                int r = (1192 * Y + 1634 * V) >> 10;
                int g = (1192 * Y - 833 * V - 400 * U) >> 10;
                int b = (1192 * Y + 2066 * U) >> 10;
                r = r < 0 ? 0 : Math.min(255, r);
                g = g < 0 ? 0 : Math.min(255, g);
                b = b < 0 ? 0 : Math.min(255, b);
                out[y * w + x] = 0xFF000000 | (r << 16) | (g << 8) | b;
            }
        }
        return Bitmap.createBitmap(out, w, h, Bitmap.Config.ARGB_8888);
    }

    /** फ़्रेम दिखाने वाला हिस्सा */
    private class CamView extends View {
        private Bitmap frame;
        private boolean cut;
        private final Paint p = new Paint(Paint.FILTER_BITMAP_FLAG | Paint.ANTI_ALIAS_FLAG);
        private final Paint border = new Paint(Paint.ANTI_ALIAS_FLAG);
        private final Path clip = new Path();
        private final RectF r = new RectF();

        CamView(Context c) {
            super(c);
            border.setStyle(Paint.Style.STROKE);
            border.setStrokeWidth(3 * density);
            border.setColor(0xCCFFFFFF);
        }

        void setFrame(Bitmap b, boolean cutOut) {
            frame = b;
            cut = cutOut;
            invalidate();
        }

        @Override
        protected void onDraw(Canvas c) {
            float vw = getWidth(), vh = getHeight();
            if (frame == null || frame.isRecycled()) {
                p.setColor(0x66000000);
                c.drawRoundRect(0, 0, vw, vh, 16 * density, 16 * density, p);
                return;
            }
            float fw = frame.getWidth(), fh = frame.getHeight();
            float s = cut ? Math.min(vw / fw, vh / fh) : Math.max(vw / fw, vh / fh);
            float dw = fw * s, dh = fh * s;
            float l = (vw - dw) / 2f, t = cut ? vh - dh : (vh - dh) / 2f;
            r.set(l, t, l + dw, t + dh);
            if (cut) {
                c.drawBitmap(frame, null, r, p);
            } else {
                clip.reset();
                clip.addRoundRect(0, 0, vw, vh, 16 * density, 16 * density, Path.Direction.CW);
                c.save();
                c.clipPath(clip);
                c.drawBitmap(frame, null, r, p);
                c.restore();
                c.drawRoundRect(1.5f * density, 1.5f * density, vw - 1.5f * density, vh - 1.5f * density, 16 * density, 16 * density, border);
            }
        }
    }
}
