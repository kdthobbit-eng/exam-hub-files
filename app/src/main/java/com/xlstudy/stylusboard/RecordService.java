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

    @Override public IBinder onBind(Intent i) { return null; }

    @Override
    public int onStartCommand(Intent i, int flags, int id) {
        if (i == null) { stopSelf(); return START_NOT_STICKY; }
        if (ACTION_STOP.equals(i.getAction())) { stopRecording(); return START_NOT_STICKY; }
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
        Intent stop = new Intent(this, RecordService.class).setAction(ACTION_STOP);
        PendingIntent stopPi = PendingIntent.getService(this, 1, stop, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);
        Intent open = new Intent(this, MainActivity.class).addFlags(Intent.FLAG_ACTIVITY_SINGLE_TOP);
        PendingIntent openPi = PendingIntent.getActivity(this, 2, open, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);
        Notification n = new Notification.Builder(this, CH)
                .setContentTitle("XL बोर्ड रिकॉर्डिंग कर रहा है")
                .setContentText("रोकने के लिए 'रोकें' दबाएँ")
                .setSmallIcon(android.R.drawable.presence_video_online)
                .setContentIntent(openPi)
                .setOngoing(true)
                .addAction(new Notification.Action.Builder(
                        Icon.createWithResource(this, android.R.drawable.ic_media_pause), "रोकें", stopPi).build())
                .build();
        if (Build.VERSION.SDK_INT >= 29) {
            int type = ServiceInfo.FOREGROUND_SERVICE_TYPE_MEDIA_PROJECTION;
            if (mic && Build.VERSION.SDK_INT >= 30) type |= ServiceInfo.FOREGROUND_SERVICE_TYPE_MICROPHONE;
            startForeground(7, n, type);
        } else {
            startForeground(7, n);
        }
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

        openOutput();
        int[] limits = {1920, 1280};
        Exception last = null;
        int vw = 0, vh = 0;
        for (int attempt = 0; attempt < 4 && rec == null; attempt++) {
            int lim = limits[attempt % 2];
            boolean useMic = mic && attempt < 2;
            float k = Math.min(1f, (float) lim / Math.max(sw, sh));
            vw = Math.max(16, (Math.round(sw * k) / 16) * 16);
            vh = Math.max(16, (Math.round(sh * k) / 16) * 16);
            MediaRecorder r = Build.VERSION.SDK_INT >= 31 ? new MediaRecorder(this) : new MediaRecorder();
            try {
                if (useMic) r.setAudioSource(MediaRecorder.AudioSource.MIC);
                r.setVideoSource(MediaRecorder.VideoSource.SURFACE);
                r.setOutputFormat(MediaRecorder.OutputFormat.MPEG_4);
                r.setVideoEncoder(MediaRecorder.VideoEncoder.H264);
                if (useMic) {
                    r.setAudioEncoder(MediaRecorder.AudioEncoder.AAC);
                    r.setAudioEncodingBitRate(128000);
                    r.setAudioSamplingRate(44100);
                }
                r.setVideoSize(vw, vh);
                r.setVideoFrameRate(30);
                r.setVideoEncodingBitRate(Math.max(2_000_000, vw * vh * 3));
                if (outPfd != null) r.setOutputFile(outPfd.getFileDescriptor());
                else r.setOutputFile(outFile.getAbsolutePath());
                r.prepare();
                rec = r;
            } catch (Exception e) {
                last = e;
                try { r.release(); } catch (Exception ignored) { }
            }
        }
        if (rec == null) throw last != null ? last : new Exception("रिकॉर्डर तैयार नहीं हुआ");
        vd = projection.createVirtualDisplay("XLBoardRec", vw, vh, dm.densityDpi,
                DisplayManager.VIRTUAL_DISPLAY_FLAG_AUTO_MIRROR, rec.getSurface(), null, null);
        rec.start();
        recording = true;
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
                    ? "✅ वीडियो सेव हुआ: गैलरी में Movies/XL Board/" + outName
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
