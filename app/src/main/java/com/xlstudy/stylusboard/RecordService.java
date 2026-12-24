package com.xlstudy.stylusboard;

import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.Service;
import android.content.ContentValues;
import android.content.Intent;
import android.content.pm.ServiceInfo;
import android.graphics.drawable.Icon;
import android.hardware.display.DisplayManager;
import android.hardware.display.VirtualDisplay;
import android.media.MediaRecorder;
import android.media.projection.MediaProjection;
import android.media.projection.MediaProjectionManager;
import android.net.Uri;
import android.os.Build;
import android.os.Environment;
import android.os.Handler;
import android.os.IBinder;
import android.os.Looper;
import android.os.ParcelFileDescriptor;
import android.os.SystemClock;
import android.provider.MediaStore;
import android.util.DisplayMetrics;
import android.view.WindowManager;

import java.io.File;
import java.text.SimpleDateFormat;
import java.util.Date;
import java.util.Locale;

/** स्क्रीन (और माइक) की रिकॉर्डिंग, वीडियो Movies/XL Board में */
public class RecordService extends Service {
    public static final String ACTION_STOP = "com.xlstudy.stylusboard.STOP_REC";
    private static final String CH = "rec";

    public static volatile boolean recording = false;
    public static volatile long startedAt = 0;
    public static final String ACTION_PAUSE = "com.xlstudy.stylusboard.PAUSE_REC";
    public static final String ACTION_RESUME = "com.xlstudy.stylusboard.RESUME_REC";
    public static volatile boolean paused = false;
    private static volatile long pausedTotal = 0, pauseStart = 0;

    /** रिकॉर्डिंग कितने सेकंड की हुई (रुका हुआ समय छोड़कर) */
    public static long elapsedSec() {
        long now = SystemClock.elapsedRealtime();
        long p = pausedTotal + (paused ? now - pauseStart : 0);
        return Math.max(0, (now - startedAt - p) / 1000);
    }
    public static volatile String lastMessage = null;
    public static volatile Runnable listener = null;

    private final Handler main = new Handler(Looper.getMainLooper());
    private MediaProjection projection;
    private VirtualDisplay vd;
    private MediaRecorder rec;
    private ParcelFileDescriptor outPfd;
    private Uri outUri;
    private File outFile;
    private String outName;
    private boolean stopping = false;
    private int lastMax = 1920;
    private float bpp = 2.5f;
    private int fps = 30;
    private boolean micOn = false;
    public static volatile String recSize = "";

    @Override public IBinder onBind(Intent i) { return null; }

    @Override
    public int onStartCommand(Intent i, int flags, int id) {
        if (i == null) { stopSelf(); return START_NOT_STICKY; }
        if (ACTION_STOP.equals(i.getAction())) { stopRecording(); return START_NOT_STICKY; }
        if (ACTION_PAUSE.equals(i.getAction())) { pauseRec(true); return START_NOT_STICKY; }
        if (ACTION_RESUME.equals(i.getAction())) { pauseRec(false); return START_NOT_STICKY; }
        boolean mic = i.getBooleanExtra("mic", false);
        try {
            goForeground(mic);
        } catch (Throwable t) {
            try { goForeground(false); mic = false; } catch (Throwable t2) {
                finishWith("रिकॉर्डिंग शुरू नहीं हुई: " + t2.getMessage());
                return START_NOT_STICKY;
            }
        }
        try {
            int code = i.getIntExtra("code", 0);
            lastMax = i.getIntExtra("maxSide", 1920);
            bpp = i.getFloatExtra("bpp", 2.5f);
            fps = i.getIntExtra("fps", 30);
            Intent data = i.getParcelableExtra("data");
            begin(code, data, mic);
        } catch (Throwable t) {
            cleanup(true);
            finishWith("रिकॉर्डिंग शुरू नहीं हुई: " + t.getMessage());
        }
        return START_NOT_STICKY;
    }

    private void goForeground(boolean mic) {
        NotificationManager nm = getSystemService(NotificationManager.class);
        if (nm != null && nm.getNotificationChannel(CH) == null) {
            nm.createNotificationChannel(new NotificationChannel(CH, "स्क्रीन रिकॉर्डिंग", NotificationManager.IMPORTANCE_LOW));
        }
        Notification n = buildNotif();
        micOn = mic;
        if (Build.VERSION.SDK_INT >= 29) {
            int type = ServiceInfo.FOREGROUND_SERVICE_TYPE_MEDIA_PROJECTION;
            if (mic && Build.VERSION.SDK_INT >= 30) type |= ServiceInfo.FOREGROUND_SERVICE_TYPE_MICROPHONE;
            startForeground(7, n, type);
        } else {
            startForeground(7, n);
        }
    }

    private Notification buildNotif() {
        Intent stop = new Intent(this, RecordService.class).setAction(ACTION_STOP);
        PendingIntent stopPi = PendingIntent.getService(this, 1, stop, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);
        Intent pr = new Intent(this, RecordService.class).setAction(paused ? ACTION_RESUME : ACTION_PAUSE);
        PendingIntent prPi = PendingIntent.getService(this, 3, pr, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);
        Intent open = new Intent(this, MainActivity.class).addFlags(Intent.FLAG_ACTIVITY_SINGLE_TOP);
        PendingIntent openPi = PendingIntent.getActivity(this, 2, open, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);
        return new Notification.Builder(this, CH)
                .setContentTitle(paused ? "XL Board: Recording paused" : "XL Board: Recording")
                .setContentText(paused ? "Resume दबाकर आगे रिकॉर्ड करें" : "Pause से बीच में रोकें, Stop से वीडियो सेव करें")
                .setSmallIcon(android.R.drawable.presence_video_online)
                .setContentIntent(openPi)
                .setOngoing(true)
                .addAction(new Notification.Action.Builder(Icon.createWithResource(this,
                        paused ? android.R.drawable.ic_media_play : android.R.drawable.ic_media_pause),
                        paused ? "Resume" : "Pause", prPi).build())
                .addAction(new Notification.Action.Builder(
                        Icon.createWithResource(this, android.R.drawable.ic_delete), "Stop", stopPi).build())
                .build();
    }

    private void pauseRec(boolean pause) {
        if (rec == null || !recording || pause == paused) return;
        try {
            if (pause) { rec.pause(); pauseStart = SystemClock.elapsedRealtime(); paused = true; }
            else { rec.resume(); pausedTotal += SystemClock.elapsedRealtime() - pauseStart; paused = false; }
            NotificationManager nm = getSystemService(NotificationManager.class);
            if (nm != null) nm.notify(7, buildNotif());
        } catch (Exception e) {
            lastMessage = "रिकॉर्डिंग " + (pause ? "रुक" : "चालू हो") + " नहीं पाई: " + e.getMessage();
        }
        notifyUi();
    }

    private void begin(int code, Intent data, boolean mic) throws Exception {
        stopping = false;
        if (data == null) throw new Exception("अनुमति नहीं मिली");
        MediaProjectionManager mpm = getSystemService(MediaProjectionManager.class);
        projection = mpm.getMediaProjection(code, data);
        if (projection == null) throw new Exception("अनुमति नहीं मिली");
        projection.registerCallback(new MediaProjection.Callback() {
            @Override public void onStop() { main.post(() -> stopRecording()); }
        }, main);

        DisplayMetrics dm = new DisplayMetrics();
        WindowManager wm = getSystemService(WindowManager.class);
        wm.getDefaultDisplay().getRealMetrics(dm);
        int sw = dm.widthPixels, sh = dm.heightPixels;

        int maxSide = Math.max(854, lastMax);
        java.util.ArrayList<Integer> tries = new java.util.ArrayList<>();
        for (int lim : new int[]{maxSide, 1920, 1280, 854}) if (lim <= maxSide && !tries.contains(lim)) tries.add(lim);
        Exception last = null;
        boolean started = false;
        for (int attempt = 0; attempt < tries.size() * 2 && !started; attempt++) {
            int lim = tries.get(attempt / 2);
            boolean useMic = mic && attempt % 2 == 0;
            float k = Math.min(1f, (float) lim / Math.max(sw, sh));
            int vw = Math.max(16, (Math.round(sw * k) / 16) * 16);
            int vh = Math.max(16, (Math.round(sh * k) / 16) * 16);
            MediaRecorder r = Build.VERSION.SDK_INT >= 31 ? new MediaRecorder(this) : new MediaRecorder();
            try {
                openOutput();
                if (useMic) r.setAudioSource(MediaRecorder.AudioSource.MIC);
                r.setVideoSource(MediaRecorder.VideoSource.SURFACE);
                r.setOutputFormat(MediaRecorder.OutputFormat.MPEG_4);
                r.setVideoEncoder(MediaRecorder.VideoEncoder.H264);
                if (useMic) {
                    r.setAudioEncoder(MediaRecorder.AudioEncoder.AAC);
                    r.setAudioChannels(1);
                    r.setAudioEncodingBitRate(160000);
                    r.setAudioSamplingRate(48000);
                }
                r.setVideoSize(vw, vh);
                r.setVideoFrameRate(fps);
                // साफ़ लिखावट के लिए ऊँचा बिटरेट: 1080p ≈ 12 Mbps, 2K ≈ 20 Mbps
                r.setVideoEncodingBitRate(Math.min(24_000_000, Math.max(800_000, Math.round(vw * vh * bpp * fps / 30f))));
                if (outPfd != null) r.setOutputFile(outPfd.getFileDescriptor());
                else r.setOutputFile(outFile.getAbsolutePath());
                r.prepare();
                // Android 14 पर एक अनुमति से एक ही वर्चुअल डिस्प्ले बनता है, इसलिए दोबारा कोशिश में वही इस्तेमाल होता है
                if (vd == null) {
                    vd = projection.createVirtualDisplay("XLBoardRec", vw, vh, dm.densityDpi,
                            DisplayManager.VIRTUAL_DISPLAY_FLAG_AUTO_MIRROR, r.getSurface(), null, null);
                } else {
                    vd.resize(vw, vh, dm.densityDpi);
                    vd.setSurface(r.getSurface());
                }
                r.start();
                rec = r;
                started = true;
                recSize = vw + "×" + vh + (useMic ? "" : " (बिना आवाज़)");
            } catch (Exception e) {
                last = e;
                try { if (vd != null) vd.setSurface(null); } catch (Exception ignored) { }
                try { r.release(); } catch (Exception ignored) { }
                discardOutput();
            }
        }
        if (!started) throw last != null ? last : new Exception("रिकॉर्डर तैयार नहीं हुआ");
        recording = true;
        paused = false;
        pausedTotal = 0;
        startedAt = SystemClock.elapsedRealtime();
        lastMessage = null;
        notifyUi();
    }

    private void openOutput() throws Exception {
        outName = "XL_Class_" + new SimpleDateFormat("yyyy-MM-dd_HH-mm-ss", Locale.US).format(new Date()) + ".mp4";
        if (Build.VERSION.SDK_INT >= 29) {
            ContentValues v = new ContentValues();
            v.put(MediaStore.Video.Media.DISPLAY_NAME, outName);
            v.put(MediaStore.Video.Media.MIME_TYPE, "video/mp4");
            v.put(MediaStore.Video.Media.RELATIVE_PATH, Environment.DIRECTORY_MOVIES + "/XL Board");
            v.put(MediaStore.Video.Media.IS_PENDING, 1);
            outUri = getContentResolver().insert(MediaStore.Video.Media.EXTERNAL_CONTENT_URI, v);
            if (outUri == null) throw new Exception("वीडियो फ़ाइल नहीं बनी");
            outPfd = getContentResolver().openFileDescriptor(outUri, "rw");
            if (outPfd == null) throw new Exception("वीडियो फ़ाइल नहीं खुली");
        } else {
            File dir = getExternalFilesDir(Environment.DIRECTORY_MOVIES);
            if (dir != null && !dir.exists()) dir.mkdirs();
            outFile = new File(dir, outName);
        }
    }

    private void discardOutput() {
        try { if (outPfd != null) outPfd.close(); } catch (Exception ignored) { }
        outPfd = null;
        try { if (outUri != null) getContentResolver().delete(outUri, null, null); } catch (Exception ignored) { }
        outUri = null;
        if (outFile != null) { outFile.delete(); outFile = null; }
    }

    private void stopRecording() {
        if (stopping) return;
        stopping = true;
        boolean ok = true;
        if (rec != null) {
            try { rec.stop(); } catch (RuntimeException e) { ok = false; }
        }
        cleanup(!ok);
        if (ok && outName != null) {
            finishWith(Build.VERSION.SDK_INT >= 29
                    ? "✅ वीडियो सेव हुआ (" + recSize + "): गैलरी में Movies/XL Board/" + outName
                    : "✅ वीडियो सेव हुआ: " + (outFile != null ? outFile.getAbsolutePath() : outName));
        } else {
            finishWith("रिकॉर्डिंग बहुत छोटी थी, सेव नहीं हुई");
        }
    }

    private void cleanup(boolean deleteOutput) {
        try { if (rec != null) rec.release(); } catch (Exception ignored) { }
        rec = null;
        try { if (vd != null) vd.release(); } catch (Exception ignored) { }
        vd = null;
        try { if (projection != null) projection.stop(); } catch (Exception ignored) { }
        projection = null;
        try { if (outPfd != null) outPfd.close(); } catch (Exception ignored) { }
        outPfd = null;
        if (outUri != null) {
            try {
                if (deleteOutput) {
                    getContentResolver().delete(outUri, null, null);
                } else {
                    ContentValues v = new ContentValues();
                    v.put(MediaStore.Video.Media.IS_PENDING, 0);
                    getContentResolver().update(outUri, v, null, null);
                }
            } catch (Exception ignored) { }
            outUri = null;
        } else if (deleteOutput && outFile != null) {
            outFile.delete();
        }
    }

    private void finishWith(String msg) {
        recording = false;
        paused = false;
        lastMessage = msg;
        try { stopForeground(true); } catch (Exception ignored) { }
        stopSelf();
        notifyUi();
    }

    private void notifyUi() {
        Runnable l = listener;
        if (l != null) main.post(l);
    }

    @Override
    public void onDestroy() {
        if (recording) stopRecording();
        super.onDestroy();
    }
}
