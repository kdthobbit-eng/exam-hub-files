package com.xlstudy.stylusboard;

import android.Manifest;
import android.app.Activity;
import android.app.AlertDialog;
import android.content.ClipData;
import android.content.ContentResolver;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.UriPermission;
import android.content.pm.PackageManager;
import android.database.Cursor;
import android.graphics.Bitmap;
import android.graphics.Canvas;
import android.graphics.Color;
import android.graphics.Paint;
import android.graphics.Path;
import android.graphics.Rect;
import android.graphics.drawable.GradientDrawable;
import android.graphics.pdf.PdfDocument;
import android.media.projection.MediaProjectionManager;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.os.SystemClock;
import android.provider.OpenableColumns;
import android.provider.Settings;
import android.text.InputType;
import android.util.TypedValue;
import android.view.KeyEvent;
import android.view.Menu;
import android.view.View;
import android.view.ViewGroup;
import android.view.WindowInsets;
import android.view.WindowInsetsController;
import android.view.WindowManager;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.PopupMenu;
import android.widget.ScrollView;
import android.widget.TextView;
import android.widget.Toast;

import org.json.JSONArray;
import org.json.JSONObject;

import java.io.File;
import java.io.FileInputStream;
import java.io.FileOutputStream;
import java.io.InputStream;
import java.io.OutputStream;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.Arrays;
import java.util.HashMap;
import java.util.Iterator;
import java.util.List;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public class MainActivity extends Activity implements Pane.Host, CameraOverlay.Host {

    private static final int REQ_PPT = 18;
    private static final int REQ_PDF = 11, REQ_PHOTO = 12, REQ_NOTES = 13, REQ_EXPORT = 14, REQ_ADDLIB = 15,
            REQ_CAPTURE = 16, REQ_PERM = 17, REQ_CAM = 19;
    private static final int MAX_OPEN = 8;

    private static final int[] QUICK = {0xFF000000, 0xFFFFFFFF, 0xFFE53935, 0xFF1E5EFF, 0xFF2E9E44, 0xFFFFEB3B, 0xFFFF8F00};

    private LinearLayout paneHost, colorRow, floatBar;
    private View notesPanel, bottomBar, emptyHint, sideBar;
    private TextView notesText, notesTitle, widthLabel;
    private ScrollView notesScroll;
    private Button btnPen, btnHl, btnEraser, btnBold, btnStylus, btnNotes, btnFull, btnRec, btnOpenList, fRec;
    private Button btnRecPause, fPause, floatMini;
    private final ArrayList<View> swatches = new ArrayList<>();

    private final ArrayList<Pane> panes = new ArrayList<>();
    private Pane active, maximized;

    private final ExecutorService io = Executors.newSingleThreadExecutor();
    private final Handler ui = new Handler(Looper.getMainLooper());
    private SharedPreferences prefs;
    private File libDir;

    // औज़ार
    private int tool, penColor, hlColor, penWidth, hlWidth, customColor;
    private boolean bold, stylusOnly, pressureOn, notesVisible, barVisible = true, fullscreen = false;
    private float notesSize;
    private int notesHeightStep;
    private Pane exportPane;

    private final Runnable saveRunnable = this::saveAll;
    private final Runnable recTick = new Runnable() {
        @Override public void run() {
            refreshRec();
            if (RecordService.recording) ui.postDelayed(this, 1000);
        }
    };

    @Override
    protected void onCreate(Bundle b) {
        super.onCreate(b);
        setContentView(R.layout.activity_main);
        getWindow().addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON);
        prefs = getSharedPreferences("board", MODE_PRIVATE);
        libDir = new File(getFilesDir(), "library");
        libDir.mkdirs();

        paneHost = findViewById(R.id.paneHost);
        emptyHint = findViewById(R.id.emptyHint);
        notesPanel = findViewById(R.id.notesPanel);
        notesText = findViewById(R.id.notesText);
        notesTitle = findViewById(R.id.notesTitle);
        notesScroll = findViewById(R.id.notesScroll);
        bottomBar = findViewById(R.id.bottomBar);
        sideBar = findViewById(R.id.sideBar);
        floatBar = findViewById(R.id.floatBar);
        colorRow = findViewById(R.id.colorRow);
        widthLabel = findViewById(R.id.widthLabel);
        btnPen = findViewById(R.id.btnPen);
        btnHl = findViewById(R.id.btnHl);
        btnEraser = findViewById(R.id.btnEraser);
        btnBold = findViewById(R.id.btnBold);
        btnStylus = findViewById(R.id.btnStylus);
        btnNotes = findViewById(R.id.btnNotes);
        btnFull = findViewById(R.id.btnFull);
        btnRec = findViewById(R.id.btnRec);
        btnOpenList = findViewById(R.id.btnOpenList);
        fRec = findViewById(R.id.fRec);
        btnRecPause = findViewById(R.id.btnRecPause);
        fPause = findViewById(R.id.fPause);
        floatMini = findViewById(R.id.floatMini);
        floatMini.setOnClickListener(v -> openPanel());
        btnRecPause.setOnClickListener(v -> onPausePressed());
        findViewById(R.id.btnCam).setOnClickListener(v -> toggleCamera());
        findViewById(R.id.fCam).setOnClickListener(v -> toggleCamera());
        fPause.setOnClickListener(v -> onPausePressed());

        tool = prefs.getInt("tool", InkView.TOOL_PEN);
        penColor = prefs.getInt("penColor", 0xFF000000);
        hlColor = prefs.getInt("hlColor", 0xFFFFEB3B);
        customColor = prefs.getInt("customColor", 0xFF8E24AA);
        penWidth = prefs.getInt("penW2", 6);
        hlWidth = prefs.getInt("hlW2", 8);
        bold = prefs.getBoolean("bold", false);
        stylusOnly = prefs.getBoolean("stylusOnly", false);
        pressureOn = prefs.getBoolean("pressure2", false);
        notesVisible = prefs.getBoolean("notesVisible", true);
        notesSize = prefs.getFloat("notesSize", 18f);
        notesHeightStep = prefs.getInt("notesHeight", 1);

        buildSwatches();

        findViewById(R.id.btnHide).setOnClickListener(v -> setBarVisible(false));
        findViewById(R.id.fShow).setOnClickListener(v -> setBarVisible(true));
        findViewById(R.id.fPrev).setOnClickListener(v -> navPrev());
        findViewById(R.id.fNext).setOnClickListener(v -> navNext());
        findViewById(R.id.fUndo).setOnClickListener(v -> doUndo());
        fRec.setOnClickListener(v -> onRecPressed());
        findViewById(R.id.fFull).setOnClickListener(v -> setFullscreen(!fullscreen));
        View.OnClickListener zin = v -> zoomActive(1.25f), zout = v -> zoomActive(0.8f);
        findViewById(R.id.fZoomIn).setOnClickListener(zin);
        findViewById(R.id.fZoomOut).setOnClickListener(zout);
        findViewById(R.id.btnZoomIn).setOnClickListener(zin);
        findViewById(R.id.btnZoomOut).setOnClickListener(zout);
        findViewById(R.id.fZoomFit).setOnClickListener(v -> { Pane p = navPane(); if (p != null) p.zoomReset(); });
        for (int i = 0; i < floatBar.getChildCount(); i++) {
            floatBar.getChildAt(i).setOnTouchListener((v, e) -> { kickPanel(); return false; });
        }

        findViewById(R.id.btnAddPdf).setOnClickListener(v -> pick(REQ_PDF, new String[]{"application/pdf"}, false));
        findViewById(R.id.btnAddPpt).setOnClickListener(v -> pick(REQ_PPT,
                new String[]{"application/vnd.openxmlformats-officedocument.presentationml.presentation", "application/octet-stream", "application/zip"}, false));
        Pane.transition = prefs.getString("transition", "fade");
        Pane.pptReveal = prefs.getBoolean("pptReveal", true);
        findViewById(R.id.btnAddPhoto).setOnClickListener(v -> pick(REQ_PHOTO, new String[]{"image/*"}, false));
        findViewById(R.id.btnAddNote).setOnClickListener(v -> newNotepad());
        findViewById(R.id.btnAddWeb).setOnClickListener(v ->
                openDoc(BoardDoc.WEB, "https://www.google.com", "web_" + System.currentTimeMillis(), "वेब"));
        findViewById(R.id.btnLibrary).setOnClickListener(v -> showLibrary());
        btnOpenList.setOnClickListener(this::showOpenList);

        btnPen.setOnClickListener(v -> setTool(InkView.TOOL_PEN));
        btnHl.setOnClickListener(v -> setTool(InkView.TOOL_HL));
        btnEraser.setOnClickListener(v -> setTool(InkView.TOOL_ERASER));
        findViewById(R.id.btnPalette).setOnClickListener(v ->
                ColorPicker.show(this, tool == InkView.TOOL_HL ? hlColor : penColor, c -> {
                    customColor = c;
                    prefs.edit().putInt("customColor", c).apply();
                    setColor(c);
                }));
        findViewById(R.id.btnThinner).setOnClickListener(v -> changeWidth(-1));
        findViewById(R.id.btnThicker).setOnClickListener(v -> changeWidth(+1));
        widthLabel.setOnClickListener(v -> askWidth());
        btnBold.setOnClickListener(v -> {
            bold = !bold;
            prefs.edit().putBoolean("bold", bold).apply();
            applyAll();
            toast(bold ? "बोल्ड चालू: पेन की लकीर दुगनी मोटी" : "बोल्ड बंद");
        });

        findViewById(R.id.btnUndo).setOnClickListener(v -> doUndo());
        findViewById(R.id.btnRedo).setOnClickListener(v -> {
            if (active == null || !active.ink.redo()) toast("आगे करने को कुछ नहीं है");
        });
        findViewById(R.id.btnClear).setOnClickListener(v -> {
            if (active != null && active.ink.clearPage()) toast("पेज साफ़ हुआ। गलती से हुआ हो तो ↶ वापस दबाएँ");
        });

        btnStylus.setOnClickListener(v -> {
            stylusOnly = !stylusOnly;
            prefs.edit().putBoolean("stylusOnly", stylusOnly).apply();
            applyAll();
            toast(stylusOnly ? "अब सिर्फ़ स्टाइलस से लिखेगा। उँगली से बाएँ-दाएँ सरकाकर पेज बदलें, एक बार छूकर बटन छुपाएँ/दिखाएँ।"
                    : "अब उँगली से भी लिख सकते हैं");
        });
        btnNotes.setOnClickListener(v -> setNotesVisible(!notesVisible));
        findViewById(R.id.btnNotesHide).setOnClickListener(v -> setNotesVisible(false));
        findViewById(R.id.btnNotesBigger).setOnClickListener(v -> setNotesSize(notesSize + 2));
        findViewById(R.id.btnNotesSmaller).setOnClickListener(v -> setNotesSize(notesSize - 2));
        findViewById(R.id.btnNotesTall).setOnClickListener(v -> {
            notesHeightStep = (notesHeightStep + 1) % 4;
            prefs.edit().putInt("notesHeight", notesHeightStep).apply();
            applyNotesHeight();
        });
        btnFull.setOnClickListener(v -> setFullscreen(!fullscreen));
        btnRec.setOnClickListener(v -> onRecPressed());
        findViewById(R.id.btnCast).setOnClickListener(v -> openCast());
        findViewById(R.id.btnMore).setOnClickListener(this::showMore);

        notesText.setTextSize(TypedValue.COMPLEX_UNIT_SP, notesSize);
        applyNotesHeight();
        applyAll();

        migrateNotepad();
        if (!handleIntent(getIntent())) {
            if (!restoreSession()) migrateOld();
        } else {
            restoreSession();
        }
        relayout();
    }

    // ================= फ़ाइलें लाना =================
    private void pick(int req, String[] mimes, boolean multiple) {
        Intent i = new Intent(Intent.ACTION_OPEN_DOCUMENT);
        i.addCategory(Intent.CATEGORY_OPENABLE);
        if (mimes.length == 1) i.setType(mimes[0]);
        else { i.setType("*/*"); i.putExtra(Intent.EXTRA_MIME_TYPES, mimes); }
        if (multiple) i.putExtra(Intent.EXTRA_ALLOW_MULTIPLE, true);
        try { startActivityForResult(i, req); } catch (Exception e) { toast("फ़ाइल चुनने वाला नहीं खुला"); }
    }

    @Override
    protected void onActivityResult(int req, int res, Intent data) {
        super.onActivityResult(req, res, data);
        if (req == REQ_CAPTURE) {
            if (res == RESULT_OK && data != null) startRecordService(res, data);
            else toast("रिकॉर्डिंग की अनुमति नहीं मिली");
            return;
        }
        if (res != RESULT_OK || data == null) return;
        if (req == REQ_ADDLIB) {
            ArrayList<Uri> list = new ArrayList<>();
            ClipData cd = data.getClipData();
            if (cd != null) for (int i = 0; i < cd.getItemCount(); i++) list.add(cd.getItemAt(i).getUri());
            else if (data.getData() != null) list.add(data.getData());
            for (Uri u : list) importUri(u, -1, false);
            if (!list.isEmpty()) toast(list.size() + " फ़ाइलें 'मेरी फ़ाइलें' में जुड़ रही हैं");
            return;
        }
        Uri u = data.getData();
        if (u == null) return;
        if (req == REQ_PDF) importUri(u, BoardDoc.PDF, true);
        else if (req == REQ_PHOTO) importUri(u, BoardDoc.IMAGE, true);
        else if (req == REQ_PPT) importUri(u, BoardDoc.PPT, true);
        else if (req == REQ_NOTES) importNotes(u);
        else if (req == REQ_EXPORT) exportPdf(u);
    }

    private boolean handleIntent(Intent it) {
        if (it == null || !Intent.ACTION_VIEW.equals(it.getAction()) || it.getData() == null) return false;
        String mt = getContentResolver().getType(it.getData());
        int type = mt != null && mt.startsWith("image/") ? BoardDoc.IMAGE
                : mt != null && mt.contains("presentationml") ? BoardDoc.PPT : BoardDoc.PDF;
        importUri(it.getData(), type, true);
        return true;
    }

    @Override
    protected void onNewIntent(Intent it) {
        super.onNewIntent(it);
        setIntent(it);
        handleIntent(it);
    }

    /** फ़ाइल को ऐप की 'मेरी फ़ाइलें' में कॉपी करता है, फिर चाहें तो खोलता है। type -1 = अपने-आप पहचानो */
    private void importUri(Uri uri, int type, boolean open) {
        final ContentResolver cr = getContentResolver();
        final String[] meta = nameAndSize(uri);
        final String mime = cr.getType(uri);
        io.execute(() -> {
            try {
                String name = meta[0].replace('/', '_').replace('\\', '_');
                int t = type;
                String low = name.toLowerCase();
                if (low.endsWith(".ppt") || (mime != null && mime.equals("application/vnd.ms-powerpoint")))
                    throw new Exception("पुरानी .ppt फ़ाइल नहीं खुलती। PowerPoint या Google Slides में उसे .pptx या PDF में सेव करके खोलें");
                if (t < 0 || t == BoardDoc.PPT) {
                    boolean ppt = low.endsWith(".pptx") || (mime != null && mime.contains("presentationml"));
                    boolean pdf = (mime != null && mime.contains("pdf")) || low.endsWith(".pdf");
                    if (t < 0) t = ppt ? BoardDoc.PPT : pdf ? BoardDoc.PDF : BoardDoc.IMAGE;
                }
                if (t == BoardDoc.PDF && !low.endsWith(".pdf")) name = name + ".pdf";
                if (t == BoardDoc.PPT && !low.endsWith(".pptx")) name = name + ".pptx";
                long size = -1;
                try { size = Long.parseLong(meta[1]); } catch (Exception ignored) { }
                File dst = new File(libDir, name);
                if (!(dst.exists() && size > 0 && dst.length() == size)) {
                    if (dst.exists()) {
                        String base = name, ext = "";
                        int dot = name.lastIndexOf('.');
                        if (dot > 0) { base = name.substring(0, dot); ext = name.substring(dot); }
                        int k = 2;
                        while (dst.exists() && !(size > 0 && dst.length() == size)) dst = new File(libDir, base + " (" + k++ + ")" + ext);
                    }
                    if (!dst.exists()) {
                        InputStream in = cr.openInputStream(uri);
                        if (in == null) throw new Exception("फ़ाइल नहीं खुली");
                        File tmp = new File(dst.getPath() + ".part");
                        FileOutputStream fo = new FileOutputStream(tmp);
                        byte[] buf = new byte[65536];
                        int r;
                        while ((r = in.read(buf)) > 0) fo.write(buf, 0, r);
                        fo.close();
                        in.close();
                        if (!tmp.renameTo(dst)) throw new Exception("फ़ाइल सेव नहीं हुई");
                    }
                }
                final File f = dst;
                final int ft = t;
                ui.post(() -> { if (open) openFile(f, ft); });
            } catch (Throwable e) {
                ui.post(() -> toast("फ़ाइल नहीं जुड़ी: " + e.getMessage()));
            }
        });
    }

    private static int typeOfFile(File f) {
        String n = f.getName().toLowerCase();
        return n.endsWith(".pdf") ? BoardDoc.PDF : n.endsWith(".pptx") ? BoardDoc.PPT : BoardDoc.IMAGE;
    }

    private void openFile(File f, int type) {
        openDoc(type, f.getAbsolutePath(), makeKey(f.getName(), String.valueOf(f.length())), f.getName());
    }

    private String[] nameAndSize(Uri uri) {
        String name = null, size = "0";
        try (Cursor c = getContentResolver().query(uri, null, null, null, null)) {
            if (c != null && c.moveToFirst()) {
                int ni = c.getColumnIndex(OpenableColumns.DISPLAY_NAME);
                int si = c.getColumnIndex(OpenableColumns.SIZE);
                if (ni >= 0) name = c.getString(ni);
                if (si >= 0 && !c.isNull(si)) size = String.valueOf(c.getLong(si));
            }
        } catch (Exception ignored) { }
        if (name == null) {
            name = uri.getLastPathSegment();
            if (name == null) name = "file";
        }
        return new String[]{name, size};
    }

    static String makeKey(String name, String size) {
        String safe = name.replaceAll("[^A-Za-z0-9._-]", "_");
        if (safe.length() > 40) safe = safe.substring(0, 40);
        return safe + "_" + Integer.toHexString((name + "|" + size).hashCode());
    }

    // ================= नोटपैड =================
    private JSONObject notepads() {
        try { return new JSONObject(prefs.getString("notepads", "{}")); } catch (Exception e) { return new JSONObject(); }
    }

    private void newNotepad() {
        JSONObject np = notepads();
        String key = "note_" + System.currentTimeMillis();
        String title = "नोटपैड " + (np.length() + 1);
        try { np.put(key, title); } catch (Exception ignored) { }
        prefs.edit().putString("notepads", np.toString()).apply();
        openDoc(BoardDoc.NOTE, null, key, title);
    }

    private void migrateNotepad() {
        File old = new File(new File(getFilesDir(), "ink"), "safed_board.json");
        JSONObject np = notepads();
        if (old.exists() && !np.has("safed_board")) {
            try { np.put("safed_board", "सफ़ेद बोर्ड (पहले वाला)"); } catch (Exception ignored) { }
            prefs.edit().putString("notepads", np.toString()).apply();
        }
    }

    /** पहले संस्करण में आख़िरी खुली फ़ाइल */
    private void migrateOld() {
        if (prefs.getBoolean("migrated2", false)) return;
        prefs.edit().putBoolean("migrated2", true).apply();
        if ("wb".equals(prefs.getString("lastMode", ""))) {
            openDoc(BoardDoc.NOTE, null, "safed_board", "सफ़ेद बोर्ड (पहले वाला)");
            return;
        }
        String last = prefs.getString("lastUri", null);
        if (last == null) return;
        Uri u = Uri.parse(last);
        for (UriPermission p : getContentResolver().getPersistedUriPermissions()) {
            if (p.getUri().equals(u) && p.isReadPermission()) { importUri(u, BoardDoc.PDF, true); return; }
        }
    }

    // ================= खुलना / दो हिस्से =================
    private Pane findPane(String key) {
        for (Pane p : panes) if (p.doc.key.equals(key)) return p;
        return null;
    }

    private Pane createPane(int type, String path, String key, String title) {
        BoardDoc d = new BoardDoc(type, key, title, path);
        d.store = AnnotationStore.load(inkFile(key));
        d.notes = loadNotes(key);
        d.page = prefs.getInt("page_" + key, 0);
        Pane p = new Pane(this, d, this);
        applyTools(p.ink);
        if (type == BoardDoc.PPT) preparePpt(p);
        p.setStripVisible(barVisible);
        panes.add(p);
        d.load(() -> {
            if (!panes.contains(p)) return;
            d.page = Math.max(0, Math.min(d.pageCount - 1, d.page));
            p.show();
            if (p == active) refreshNotes();
        }, msg -> {
            toast("'" + title + "' नहीं खुली: " + msg);
            closePane(p, false);
        });
        return p;
    }

    /** PPTX को साफ़ करके (कुछ फ़ाइलों में गलत सूची होती है) दिखाना और उसके नोट्स निकालना */
    private void preparePpt(Pane p) {
        final BoardDoc d = p.doc;
        final boolean needNotes = d.notes.isEmpty();
        io.execute(() -> {
            try {
                File src = new File(d.path);
                File dir = new File(getCacheDir(), "pptclean");
                dir.mkdirs();
                File out = new File(dir, d.key + ".pptx");
                if (!out.exists() || out.lastModified() < src.lastModified()) PptCleaner.clean(src, out);
                List<String> notes = null;
                if (needNotes) {
                    try { notes = NotesParser.parse(NotesParser.readBytes(new FileInputStream(src))); } catch (Exception ignored) { }
                }
                final List<String> fn = notes;
                ui.post(() -> {
                    if (!panes.contains(p)) return;
                    if (fn != null && !fn.isEmpty()) { d.notes = fn; saveNotes(d.key, fn); if (p == active) refreshNotes(); }
                    p.startPpt(out.getAbsolutePath());
                });
            } catch (Throwable t) {
                ui.post(() -> toast("PPT नहीं खुली: " + t.getMessage()));
            }
        });
    }

    private void openDoc(int type, String path, String key, String title) {
        Pane ex = findPane(key);
        if (ex != null) { bringUp(ex); return; }
        if (panes.size() >= MAX_OPEN) {
            Pane victim = null;
            for (Pane q : panes) if (q.state == Pane.MINIMIZED) { victim = q; break; }
            if (victim == null) for (Pane q : panes) if (q != active) { victim = q; break; }
            if (victim != null) closePane(victim, true);
        }
        Pane p = createPane(type, path, key, title);
        p.state = Pane.MINIMIZED;
        bringUp(p);
        if (type == BoardDoc.NOTE) toast("⬜ " + title + " खुला। आख़िरी पन्ने पर ▶ दबाने से नया पन्ना जुड़ता है।");
    }

    /** किसी चीज़ को स्क्रीन पर लाता है; दो पहले से दिख रही हों तो दूसरी वाली छोटी हो जाती है */
    private void bringUp(Pane p) {
        maximized = null;
        if (p.state != Pane.SHOWN) {
            ArrayList<Pane> shown = shownPanes(false);
            if (shown.size() >= 2) {
                Pane drop = null;
                for (Pane q : shown) if (q != active) { drop = q; break; }
                if (drop == null) drop = shown.get(0);
                drop.state = Pane.MINIMIZED;
            }
            p.state = Pane.SHOWN;
            // नई वाली हमेशा दाईं तरफ़
            panes.remove(p);
            panes.add(p);
        }
        setActive(p);
        relayout();
        saveSession();
    }

    private ArrayList<Pane> shownPanes(boolean respectMax) {
        ArrayList<Pane> out = new ArrayList<>();
        if (respectMax && maximized != null && maximized.state == Pane.SHOWN && panes.contains(maximized)) {
            out.add(maximized);
            return out;
        }
        for (Pane p : panes) if (p.state == Pane.SHOWN) out.add(p);
        while (out.size() > 2) { Pane x = out.remove(0); x.state = Pane.MINIMIZED; }
        return out;
    }

    private void relayout() {
        ArrayList<Pane> vis = shownPanes(true);
        paneHost.removeAllViews();
        for (Pane p : panes) {
            ViewGroup parent = (ViewGroup) p.root.getParent();
            if (parent != null) parent.removeView(p.root);
        }
        for (int i = 0; i < vis.size(); i++) {
            if (i > 0) {
                View div = new View(this);
                div.setBackgroundColor(0xFF111111);
                paneHost.addView(div, new LinearLayout.LayoutParams(dp(3), LinearLayout.LayoutParams.MATCH_PARENT));
            }
            Pane p = vis.get(i);
            p.setMaximized(p == maximized);
            p.setStripVisible(barVisible);
            paneHost.addView(p.root, new LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.MATCH_PARENT, 1f));
        }
        if (active == null || !vis.contains(active)) setActive(vis.isEmpty() ? null : vis.get(vis.size() - 1));
        emptyHint.setVisibility(vis.isEmpty() ? View.VISIBLE : View.GONE);
        int min = 0;
        for (Pane p : panes) if (p.state == Pane.MINIMIZED) min++;
        btnOpenList.setText(min > 0 ? "🗂\nOpen Tabs " + panes.size() + "\n(" + min + " minimised)" : "🗂\nOpen Tabs " + panes.size());
    }

    private void setActive(Pane p) {
        active = p;
        for (Pane q : panes) q.setActive(q == p && shownCount() > 1);
        refreshNotes();
    }

    private int shownCount() {
        int n = 0;
        for (Pane p : panes) if (p.state == Pane.SHOWN) n++;
        return maximized != null ? 1 : n;
    }

    private void closePane(Pane p, boolean quiet) {
        if (p.doc.store != null) p.doc.store.save();
        prefs.edit().putInt("page_" + p.doc.key, p.doc.page).apply();
        p.doc.close();
        p.destroy();
        panes.remove(p);
        if (maximized == p) maximized = null;
        if (active == p) active = null;
        relayout();
        saveSession();
        if (!quiet) refreshNotes();
    }

    private void showOpenList(View anchor) {
        if (panes.isEmpty()) { toast("अभी कुछ नहीं खुला है"); return; }
        PopupMenu pm = new PopupMenu(this, anchor);
        Menu m = pm.getMenu();
        for (int i = 0; i < panes.size(); i++) {
            Pane p = panes.get(i);
            String kind = p.doc.type == BoardDoc.PDF ? "📄 " : p.doc.type == BoardDoc.IMAGE ? "🖼️ " : p.doc.type == BoardDoc.WEB ? "🌐 "
                    : p.doc.type == BoardDoc.PPT ? "📊 " : "⬜ ";
            String st = p.state == Pane.SHOWN ? "👁 " : "▁ ";
            m.add(0, i, i, st + kind + p.doc.title);
        }
        m.add(0, 1000, 1000, "✕ Close All");
        pm.setOnMenuItemClickListener(item -> {
            int id = item.getItemId();
            if (id == 1000) {
                for (Pane p : new ArrayList<>(panes)) closePane(p, true);
                refreshNotes();
            } else if (id >= 0 && id < panes.size()) {
                bringUp(panes.get(id));
            }
            return true;
        });
        pm.show();
    }

    // ---------- Pane.Host ----------
    @Override public void onPaneTouched(Pane p) { if (active != p) setActive(p); }
    @Override public void onPaneInk(Pane p) { saveSoon(); }
    @Override public void onPanePageChanged(Pane p) {
        prefs.edit().putInt("page_" + p.doc.key, p.doc.page).apply();
        saveSoon();
        if (p == active) refreshNotes();
    }
    @Override public void onPaneMinimize(Pane p) {
        p.state = Pane.MINIMIZED;
        if (maximized == p) maximized = null;
        if (active == p) active = null;
        relayout();
        saveSession();
        toast("'" + p.doc.title + "' छोटी हुई। 🗂 खुली से वापस लाएँ।");
    }
    @Override public void onPaneMaximize(Pane p) {
        maximized = maximized == p ? null : p;
        setActive(p);
        relayout();
        saveSession();
    }
    @Override public void onPaneClose(Pane p) { closePane(p, false); }
    @Override public void onPaneFingerTap(Pane p) {
        if (barVisible) setBarVisible(false);
        else if (floatBar.getVisibility() == View.VISIBLE) collapsePanel.run();
        else openPanel();
    }
    @Override public void onPaneAskPage(Pane p) { setActive(p); askGoTo(); }
    @Override public void onPaneMessage(Pane p, String msg) { toast(msg); }
    @Override public void onPaneDownload(Pane p, String url, String disp, String mime) { downloadToLibrary(url, disp, mime); }

    /** वेब से आई PDF/फ़ोटो को 'मेरी फ़ाइलें' में लेकर बगल में खोलता है */
    private void downloadToLibrary(String url, String disp, String mime) {
        String name = android.webkit.URLUtil.guessFileName(url, disp, mime);
        boolean pdf = (mime != null && mime.contains("pdf")) || name.toLowerCase().endsWith(".pdf");
        boolean img = mime != null && mime.startsWith("image/");
        if (!pdf && !img) { toast("यह फ़ाइल यहाँ नहीं खुलती (सिर्फ़ PDF और फ़ोटो खुलती हैं)"); return; }
        if (pdf && !name.toLowerCase().endsWith(".pdf")) name = name + ".pdf";
        final String fname = name.replace('/', '_');
        final String cookie = android.webkit.CookieManager.getInstance().getCookie(url);
        toast("⬇️ " + fname + " ले रहा हूँ…");
        io.execute(() -> {
            try {
                java.net.HttpURLConnection c = (java.net.HttpURLConnection) new java.net.URL(url).openConnection();
                c.setInstanceFollowRedirects(true);
                c.setConnectTimeout(20000);
                c.setReadTimeout(60000);
                if (cookie != null) c.setRequestProperty("Cookie", cookie);
                c.setRequestProperty("User-Agent", "Mozilla/5.0 (Linux; Android) XLStylusBoard");
                InputStream in = c.getInputStream();
                File dst = new File(libDir, fname);
                int k = 2;
                while (dst.exists()) {
                    int dot = fname.lastIndexOf('.');
                    dst = new File(libDir, (dot > 0 ? fname.substring(0, dot) : fname) + " (" + k++ + ")" + (dot > 0 ? fname.substring(dot) : ""));
                }
                File tmp = new File(dst.getPath() + ".part");
                FileOutputStream fo = new FileOutputStream(tmp);
                byte[] buf = new byte[65536];
                int r;
                while ((r = in.read(buf)) > 0) fo.write(buf, 0, r);
                fo.close();
                in.close();
                if (!tmp.renameTo(dst)) throw new Exception("सेव नहीं हुई");
                final File f = dst;
                ui.post(() -> openFile(f, pdf ? BoardDoc.PDF : BoardDoc.IMAGE));
            } catch (Throwable t) {
                ui.post(() -> toast("डाउनलोड नहीं हुई: " + t.getMessage()));
            }
        });
    }

    // ================= सत्र (अगली बार वही खुले) =================
    private void saveSession() {
        try {
            JSONArray a = new JSONArray();
            for (Pane p : panes) {
                JSONObject o = new JSONObject();
                o.put("t", p.doc.type);
                o.put("p", p.doc.type == BoardDoc.WEB ? (p.doc.url == null ? "" : p.doc.url) : (p.doc.path == null ? "" : p.doc.path));
                o.put("k", p.doc.key);
                o.put("n", p.doc.title);
                o.put("s", p.state);
                a.put(o);
            }
            prefs.edit().putString("session2", a.toString())
                    .putString("activeKey", active == null ? "" : active.doc.key)
                    .putString("maxKey", maximized == null ? "" : maximized.doc.key).apply();
        } catch (Exception ignored) { }
    }

    private boolean restoreSession() {
        String s = prefs.getString("session2", null);
        if (s == null) return false;
        try {
            JSONArray a = new JSONArray(s);
            for (int i = 0; i < a.length(); i++) {
                JSONObject o = a.getJSONObject(i);
                int t = o.getInt("t");
                String path = o.optString("p", "");
                String key = o.getString("k");
                if (findPane(key) != null) continue;
                if ((t == BoardDoc.PDF || t == BoardDoc.IMAGE || t == BoardDoc.PPT) && !new File(path).exists()) continue;
                Pane p = createPane(t, t == BoardDoc.NOTE ? null : path, key, o.optString("n", "फ़ाइल"));
                p.state = o.optInt("s", Pane.SHOWN);
            }
            Pane ak = findPane(prefs.getString("activeKey", ""));
            Pane mk = findPane(prefs.getString("maxKey", ""));
            if (mk != null && mk.state == Pane.SHOWN) maximized = mk;
            if (ak != null && ak.state == Pane.SHOWN) active = ak;
        } catch (Exception e) { e.printStackTrace(); }
        return true;
    }

    // ================= मेरी फ़ाइलें =================
    private void showLibrary() {
        File[] fs = libDir.listFiles();
        final ArrayList<File> files = new ArrayList<>();
        if (fs != null) for (File f : fs) if (!f.getName().endsWith(".part")) files.add(f);
        files.sort((x, y) -> Long.compare(y.lastModified(), x.lastModified()));
        final JSONObject np = notepads();
        final ArrayList<String> noteKeys = new ArrayList<>();
        Iterator<String> it = np.keys();
        while (it.hasNext()) noteKeys.add(it.next());
        final ArrayList<String> labels = new ArrayList<>();
        for (File f : files) {
            int ty = typeOfFile(f);
            labels.add((ty == BoardDoc.PDF ? "📄 " : ty == BoardDoc.PPT ? "📊 " : "🖼️ ") + f.getName());
        }
        for (String k : noteKeys) labels.add("⬜ " + np.optString(k, "नोटपैड"));
        if (labels.isEmpty()) labels.add("(अभी कोई फ़ाइल नहीं — नीचे 'नई फ़ाइलें जोड़ो' दबाएँ)");
        new AlertDialog.Builder(this)
                .setTitle("📚 My Files (tap to open)")
                .setItems(labels.toArray(new String[0]), (d, which) -> {
                    if (which < files.size()) {
                        File f = files.get(which);
                        openFile(f, typeOfFile(f));
                    } else if (which - files.size() < noteKeys.size()) {
                        String k = noteKeys.get(which - files.size());
                        openDoc(BoardDoc.NOTE, null, k, np.optString(k, "नोटपैड"));
                    }
                })
                .setPositiveButton("➕ Add Files", (d, w) ->
                        pick(REQ_ADDLIB, new String[]{"application/pdf", "image/*",
                                "application/vnd.openxmlformats-officedocument.presentationml.presentation"}, true))
                .setNeutralButton("🗑️ Remove Files", (d, w) -> askDeleteFromLibrary(files, noteKeys, np))
                .setNegativeButton("Close", null)
                .show();
    }

    private void askDeleteFromLibrary(ArrayList<File> files, ArrayList<String> noteKeys, JSONObject np) {
        ArrayList<String> labels = new ArrayList<>();
        for (File f : files) labels.add(f.getName());
        for (String k : noteKeys) labels.add(np.optString(k, "Notepad"));
        if (labels.isEmpty()) return;
        final boolean[] checked = new boolean[labels.size()];
        final AlertDialog dlg = new AlertDialog.Builder(this).setTitle("Tick the files to remove")
                .setMultiChoiceItems(labels.toArray(new String[0]), checked, (d, which, on) -> checked[which] = on)
                .setPositiveButton("🗑️ Remove Selected", (d, w) -> {
                    int n = 0;
                    for (boolean c : checked) if (c) n++;
                    if (n == 0) { toast("कोई फ़ाइल नहीं चुनी"); return; }
                    final int count = n;
                    new AlertDialog.Builder(this).setTitle("Remove " + count + " file(s)?")
                            .setMessage(count + " फ़ाइलें 'मेरी फ़ाइलें' से हट जाएँगी और उन पर की गई लिखावट भी मिट जाएगी। आपके फ़ोन की असली फ़ाइलें वैसी ही रहेंगी।")
                            .setPositiveButton("Yes, Remove", (d2, w2) -> {
                                JSONObject n2 = notepads();
                                for (int i2 = 0; i2 < checked.length; i2++) {
                                    if (!checked[i2]) continue;
                                    String key;
                                    if (i2 < files.size()) {
                                        File f = files.get(i2);
                                        key = makeKey(f.getName(), String.valueOf(f.length()));
                                        Pane p = findPane(key);
                                        if (p != null) closePane(p, false);
                                        f.delete();
                                    } else {
                                        key = noteKeys.get(i2 - files.size());
                                        Pane p = findPane(key);
                                        if (p != null) closePane(p, false);
                                        n2.remove(key);
                                    }
                                    inkFile(key).delete();
                                    notesFile(key).delete();
                                }
                                prefs.edit().putString("notepads", n2.toString()).apply();
                                toast(count + " फ़ाइलें हटा दी गईं");
                            })
                            .setNegativeButton("No", null).show();
                })
                .setNeutralButton("Select All", null)
                .setNegativeButton("Cancel", null)
                .create();
        dlg.setOnShowListener(x -> dlg.getButton(AlertDialog.BUTTON_NEUTRAL).setOnClickListener(v -> {
            boolean all = false;
            for (boolean c : checked) if (!c) { all = true; break; }
            for (int i = 0; i < checked.length; i++) {
                checked[i] = all;
                dlg.getListView().setItemChecked(i, all);
            }
            dlg.getButton(AlertDialog.BUTTON_NEUTRAL).setText(all ? "Clear All" : "Select All");
        }));
        dlg.show();
    }

    // ================= औज़ार =================
    private void applyTools(InkView ink) {
        float d = getResources().getDisplayMetrics().density;
        ink.setTool(tool);
        ink.setPenColor(penColor);
        ink.setHlColor(hlColor);
        ink.setPenPx(penWidth * d * 0.9f * (bold ? 2f : 1f));
        ink.setHlPx(hlWidth * d * 3.0f);
        ink.setStylusOnly(stylusOnly);
        ZoomFrame.stylusOnly = stylusOnly;
        ink.setPressureOn(pressureOn);
    }

    private void applyAll() {
        for (Pane p : panes) applyTools(p.ink);
        prefs.edit().putInt("tool", tool).putInt("penColor", penColor).putInt("hlColor", hlColor)
                .putInt("penW2", penWidth).putInt("hlW2", hlWidth).apply();
        refreshButtons();
    }

    private void setTool(int t) { tool = t; applyAll(); }

    private void setColor(int c) {
        if (tool == InkView.TOOL_ERASER) tool = InkView.TOOL_PEN;
        if (tool == InkView.TOOL_HL) hlColor = c; else penColor = c;
        applyAll();
    }

    private void changeWidth(int delta) {
        if (tool == InkView.TOOL_HL) hlWidth = Math.max(1, Math.min(40, hlWidth + delta));
        else penWidth = Math.max(1, Math.min(40, penWidth + delta));
        if (tool == InkView.TOOL_ERASER) tool = InkView.TOOL_PEN;
        applyAll();
    }

    private void askWidth() {
        EditText et = new EditText(this);
        et.setInputType(InputType.TYPE_CLASS_NUMBER);
        et.setHint("1 - 40");
        new AlertDialog.Builder(this).setTitle("Pen Size (1 - 40)").setView(et)
                .setPositiveButton("OK", (d, w) -> {
                    try {
                        int v = Math.max(1, Math.min(40, Integer.parseInt(et.getText().toString().trim())));
                        if (tool == InkView.TOOL_HL) hlWidth = v; else penWidth = v;
                        if (tool == InkView.TOOL_ERASER) tool = InkView.TOOL_PEN;
                        applyAll();
                    } catch (Exception ignored) { }
                })
                .setNegativeButton("Cancel", null).show();
    }

    private void buildSwatches() {
        int[] cols = Arrays.copyOf(QUICK, QUICK.length + 1);
        cols[QUICK.length] = -1; // अपना आख़िरी चुना रंग
        for (int c : cols) {
            View v = new View(this);
            LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(dp(32), dp(32));
            lp.setMargins(dp(4), 0, dp(4), 0);
            v.setLayoutParams(lp);
            v.setTag(c);
            v.setOnClickListener(x -> setColor(((Integer) x.getTag()) == -1 ? customColor : (Integer) x.getTag()));
            colorRow.addView(v);
            swatches.add(v);
        }
    }

    private void refreshButtons() {
        int sel = 0xFFFFB300, none = Color.TRANSPARENT;
        chip(btnPen, tool == InkView.TOOL_PEN ? R.drawable.chip_on : R.drawable.chip_bg);
        chip(btnHl, tool == InkView.TOOL_HL ? R.drawable.chip_on : R.drawable.chip_bg);
        chip(btnEraser, tool == InkView.TOOL_ERASER ? R.drawable.chip_on : R.drawable.chip_bg);
        btnPen.setTextColor(tool == InkView.TOOL_PEN ? Color.BLACK : Color.WHITE);
        btnHl.setTextColor(tool == InkView.TOOL_HL ? Color.BLACK : Color.WHITE);
        btnEraser.setTextColor(tool == InkView.TOOL_ERASER ? Color.BLACK : Color.WHITE);
        int cur = tool == InkView.TOOL_HL ? hlColor : (tool == InkView.TOOL_PEN ? penColor : 0x00000001);
        for (View v : swatches) {
            int tag = (Integer) v.getTag();
            int c = tag == -1 ? customColor : tag;
            GradientDrawable g = new GradientDrawable();
            g.setShape(GradientDrawable.OVAL);
            g.setColor(c);
            boolean on = c == cur;
            g.setStroke(dp(on ? 4 : 1), on ? 0xFFFFB300 : 0xFF9E9E9E);
            v.setBackground(g);
        }
        int w = tool == InkView.TOOL_HL ? hlWidth : penWidth;
        widthLabel.setText("Size\n" + w);
        btnBold.setText(bold ? "𝐁\nBold On" : "𝐁\nBold Off");
        chip(btnBold, bold ? R.drawable.chip_green : R.drawable.chip_bg);
        btnStylus.setText(stylusOnly ? "✋\nStylus Only\nON" : "✋\nStylus Only\nOFF");
        chip(btnStylus, stylusOnly ? R.drawable.chip_green : R.drawable.chip_bg);
        chip(btnNotes, notesVisible ? R.drawable.chip_brown : R.drawable.chip_bg);
        btnFull.setText(fullscreen ? "⛶\nExit Full\nScreen" : "⛶\nFull Screen");
        chip(btnFull, fullscreen ? R.drawable.chip_green : R.drawable.chip_bg);
        refreshRec();
    }

    private void chip(View v, int res) { v.setBackgroundResource(res); }

    private void zoomActive(float f) {
        Pane p = navPane();
        if (p == null) { toast("पहले कोई फ़ाइल खोलें"); return; }
        p.zoomBy(f);
        if (!p.isWeb()) toast("ज़ूम " + Math.round(p.getZoom() * 100) + "% · दो उँगली से सरकाएँ या पिंच करें");
    }

    private void doUndo() {
        if (active == null || !active.ink.undo()) toast("वापस लेने को कुछ नहीं है");
    }

    private Pane navPane() {
        if (active != null && active.state == Pane.SHOWN) return active;
        ArrayList<Pane> v = shownPanes(true);
        return v.isEmpty() ? null : v.get(v.size() - 1);
    }

    private void navNext() {
        Pane p = navPane();
        if (p != null && !p.next()) toast("यह आख़िरी पेज है");
    }

    private void navPrev() {
        Pane p = navPane();
        if (p != null && !p.prev()) toast("यह पहला पेज है");
    }

    private void askGoTo() {
        Pane p = navPane();
        if (p == null || !p.doc.ready) return;
        EditText et = new EditText(this);
        et.setInputType(InputType.TYPE_CLASS_NUMBER);
        et.setHint("1 - " + p.doc.pageCount);
        new AlertDialog.Builder(this).setTitle("Go to Page").setView(et)
                .setPositiveButton("Go", (d, w) -> {
                    try {
                        int n = Integer.parseInt(et.getText().toString().trim()) - 1;
                        if (n < 0 || n >= p.doc.pageCount) toast("1 से " + p.doc.pageCount + " के बीच लिखें");
                        else p.goTo(n);
                    } catch (Exception ignored) { }
                })
                .setNegativeButton("Cancel", null).show();
    }

    // ================= बटन छुपाना / फ़ुल स्क्रीन =================
    private void setBarVisible(boolean v) {
        barVisible = v;
        bottomBar.setVisibility(v ? View.VISIBLE : View.GONE);
        sideBar.setVisibility(v ? View.VISIBLE : View.GONE);
        notesPanel.setVisibility(v && notesVisible ? View.VISIBLE : View.GONE);
        ui.removeCallbacks(collapsePanel);
        floatBar.setVisibility(View.GONE);
        floatMini.setVisibility(v ? View.GONE : View.VISIBLE);
        for (Pane p : panes) p.setStripVisible(v);
        refreshRec();
    }

    /** छुपी हालत में: छोटे बटन को छूने पर तैरती पट्टी आती है और थोड़ी देर बाद अपने-आप छुप जाती है */
    private final Runnable collapsePanel = () -> {
        if (barVisible) return;
        floatBar.animate().alpha(0f).setDuration(250).withEndAction(() -> {
            floatBar.setVisibility(View.GONE);
            floatBar.setAlpha(0.92f);
            if (!barVisible) floatMini.setVisibility(View.VISIBLE);
            refreshRec();
        }).start();
    };

    private void openPanel() {
        if (barVisible) return;
        floatMini.setVisibility(View.GONE);
        floatBar.setAlpha(0f);
        floatBar.setVisibility(View.VISIBLE);
        floatBar.animate().alpha(0.92f).setDuration(180).start();
        kickPanel();
    }

    private void kickPanel() {
        ui.removeCallbacks(collapsePanel);
        ui.postDelayed(collapsePanel, 4000);
    }

    private void setFullscreen(boolean on) {
        fullscreen = on;
        applySystemBars();
        refreshButtons();
        Button ff = findViewById(R.id.fFull);
        ff.setText(on ? "⛶\nExit Full" : "⛶\nFull Screen");
        chip(ff, on ? R.drawable.chip_green : R.drawable.chip_bg);
    }

    /** ऊपर की बैटरी वाली पट्टी हमेशा छुपी; फ़ुल स्क्रीन (या ऐप वाली रिकॉर्डिंग) में नीचे की पट्टी भी */
    private void applySystemBars() {
        boolean hideNav = fullscreen || (RecordService.recording && prefs.getBoolean("recAppOnly", true));
        if (Build.VERSION.SDK_INT >= 30) {
            WindowInsetsController c = getWindow().getInsetsController();
            if (c != null) {
                c.setSystemBarsBehavior(WindowInsetsController.BEHAVIOR_SHOW_TRANSIENT_BARS_BY_SWIPE);
                c.hide(WindowInsets.Type.statusBars());
                if (hideNav) c.hide(WindowInsets.Type.navigationBars());
                else c.show(WindowInsets.Type.navigationBars());
            }
        } else {
            int f = View.SYSTEM_UI_FLAG_FULLSCREEN | View.SYSTEM_UI_FLAG_IMMERSIVE_STICKY | View.SYSTEM_UI_FLAG_LAYOUT_STABLE;
            if (hideNav) f |= View.SYSTEM_UI_FLAG_HIDE_NAVIGATION;
            getWindow().getDecorView().setSystemUiVisibility(f);
        }
    }

    @Override
    public void onWindowFocusChanged(boolean hasFocus) {
        super.onWindowFocusChanged(hasFocus);
        if (hasFocus) applySystemBars();
    }

    @Override
    public void onBackPressed() {
        if (!barVisible) { setBarVisible(true); return; }
        if (active != null && active.isWeb() && active.webBack()) return;
        if (fullscreen) { setFullscreen(false); return; }
        super.onBackPressed();
    }

    @Override
    public boolean onKeyDown(int code, KeyEvent e) {
        switch (code) {
            case KeyEvent.KEYCODE_PAGE_DOWN:
            case KeyEvent.KEYCODE_DPAD_RIGHT:
            case KeyEvent.KEYCODE_DPAD_DOWN:
            case KeyEvent.KEYCODE_SPACE:
            case KeyEvent.KEYCODE_MEDIA_NEXT:
                navNext();
                return true;
            case KeyEvent.KEYCODE_PAGE_UP:
            case KeyEvent.KEYCODE_DPAD_LEFT:
            case KeyEvent.KEYCODE_DPAD_UP:
            case KeyEvent.KEYCODE_MEDIA_PREVIOUS:
                navPrev();
                return true;
        }
        return super.onKeyDown(code, e);
    }

    // ================= रिकॉर्डिंग / कास्ट =================
    // ================= कैमरा =================
    private CameraOverlay camOverlay;

    private void toggleCamera() {
        if (camOverlay != null) { onCameraClosed(); return; }
        if (checkSelfPermission(Manifest.permission.CAMERA) != PackageManager.PERMISSION_GRANTED) {
            requestPermissions(new String[]{Manifest.permission.CAMERA}, REQ_CAM);
            return;
        }
        openCamera();
    }

    private void openCamera() {
        camOverlay = new CameraOverlay(this, this);
        camOverlay.removeBg = prefs.getBoolean("camRemoveBg", true);
        ViewGroup root = findViewById(R.id.root);
        int w = prefs.getInt("camW", dp(300)), h = prefs.getInt("camH", dp(400));
        android.widget.FrameLayout.LayoutParams lp = new android.widget.FrameLayout.LayoutParams(w, h);
        root.addView(camOverlay, 1, lp);
        camOverlay.post(() -> {
            View ws = findViewById(R.id.workspace);
            float dx = prefs.getFloat("camX", -1), dy = prefs.getFloat("camY", -1);
            if (dx < 0 || dy < 0) { dx = root.getWidth() - camOverlay.getWidth() - dp(24); dy = root.getHeight() - camOverlay.getHeight() - dp(90); }
            camOverlay.setX(Math.max(0, Math.min(root.getWidth() - camOverlay.getWidth(), dx)));
            camOverlay.setY(Math.max(0, Math.min(root.getHeight() - camOverlay.getHeight(), dy)));
        });
        camOverlay.start();
        refreshCamButtons();
        toast("📷 कैमरा चालू। उँगली से खिसकाएँ, दो उँगली से छोटा-बड़ा करें, एक बार छूकर बटन देखें। स्टाइलस से उसके नीचे की स्लाइड पर लिख सकते हैं।");
    }

    @Override public void onCameraClosed() {
        if (camOverlay == null) return;
        prefs.edit().putFloat("camX", camOverlay.getX()).putFloat("camY", camOverlay.getY())
                .putInt("camW", camOverlay.getWidth()).putInt("camH", camOverlay.getHeight())
                .putBoolean("camRemoveBg", camOverlay.removeBg).apply();
        camOverlay.release();
        ((ViewGroup) camOverlay.getParent()).removeView(camOverlay);
        camOverlay = null;
        refreshCamButtons();
    }

    @Override public void onCameraMessage(String m) { toast(m); }

    private void refreshCamButtons() {
        boolean on = camOverlay != null;
        Button a = findViewById(R.id.btnCam), b = findViewById(R.id.fCam);
        a.setText(on ? "📷\nCamera ON" : "📷\nCamera");
        b.setText(on ? "📷\nCamera ON" : "📷\nCamera");
        chip(a, on ? R.drawable.chip_green : R.drawable.chip_bg);
        chip(b, on ? R.drawable.chip_green : R.drawable.chip_bg);
    }

    private void onPausePressed() {
        if (!RecordService.recording) return;
        startService(new Intent(this, RecordService.class)
                .setAction(RecordService.paused ? RecordService.ACTION_RESUME : RecordService.ACTION_PAUSE));
        toast(RecordService.paused ? "▶ रिकॉर्डिंग फिर से चालू" : "⏸ रिकॉर्डिंग रुकी है। Resume दबाकर आगे बढ़ाएँ");
    }

    private void onRecPressed() {
        if (RecordService.recording) {
            startService(new Intent(this, RecordService.class).setAction(RecordService.ACTION_STOP));
            return;
        }
        ArrayList<String> need = new ArrayList<>();
        if (checkSelfPermission(Manifest.permission.RECORD_AUDIO) != PackageManager.PERMISSION_GRANTED
                && !prefs.getBoolean("askedMic", false)) need.add(Manifest.permission.RECORD_AUDIO);
        if (Build.VERSION.SDK_INT >= 33 && checkSelfPermission(Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
                && !prefs.getBoolean("askedNotif", false)) need.add(Manifest.permission.POST_NOTIFICATIONS);
        if (!need.isEmpty()) {
            prefs.edit().putBoolean("askedMic", true).putBoolean("askedNotif", true).apply();
            requestPermissions(need.toArray(new String[0]), REQ_PERM);
            return;
        }
        launchCapture();
    }

    @Override
    public void onRequestPermissionsResult(int req, String[] perms, int[] res) {
        super.onRequestPermissionsResult(req, perms, res);
        if (req == REQ_PERM) launchCapture();
        if (req == REQ_CAM) {
            if (res.length > 0 && res[0] == PackageManager.PERMISSION_GRANTED) openCamera();
            else toast("कैमरे की अनुमति नहीं मिली");
        }
    }

    private void launchCapture() {
        MediaProjectionManager mpm = getSystemService(MediaProjectionManager.class);
        if (mpm == null) { toast("इस टैबलेट पर रिकॉर्डिंग नहीं चलती"); return; }
        if (checkSelfPermission(Manifest.permission.RECORD_AUDIO) != PackageManager.PERMISSION_GRANTED)
            toast("माइक की अनुमति नहीं है, वीडियो बिना आवाज़ के बनेगा");
        try { startActivityForResult(mpm.createScreenCaptureIntent(), REQ_CAPTURE); }
        catch (Exception e) { toast("रिकॉर्डिंग शुरू नहीं हुई: " + e.getMessage()); }
    }

    private void startRecordService(int code, Intent data) {
        boolean mic = checkSelfPermission(Manifest.permission.RECORD_AUDIO) == PackageManager.PERMISSION_GRANTED;
        Intent s = new Intent(this, RecordService.class).putExtra("code", code).putExtra("data", data).putExtra("mic", mic)
                .putExtra("maxSide", prefs.getInt("recMax", 1920))
                .putExtra("bpp", sizeBpp(prefs.getString("recSize", "normal")))
                .putExtra("fps", sizeFps(prefs.getString("recSize", "normal")));
        try {
            startForegroundService(s);
            toast("🔴 रिकॉर्डिंग शुरू। रोकने के लिए ⏹ दबाएँ।");
        } catch (Exception e) {
            toast("रिकॉर्डिंग शुरू नहीं हुई: " + e.getMessage());
        }
    }

    private void refreshRec() {
        boolean r = RecordService.recording;
        boolean pz = r && RecordService.paused;
        btnRecPause.setVisibility(r ? View.VISIBLE : View.GONE);
        fPause.setVisibility(r ? View.VISIBLE : View.GONE);
        btnRecPause.setText(pz ? "▶\nResume" : "⏸\nPause");
        fPause.setText(pz ? "▶\nResume" : "⏸\nPause");
        chip(btnRecPause, pz ? R.drawable.chip_green : R.drawable.chip_bg);
        chip(fPause, pz ? R.drawable.chip_green : R.drawable.chip_bg);
        floatMini.setText(r ? (pz ? "☰  ⏸" : "☰  ⏺") : "☰");
        if (r) {
            long s = RecordService.elapsedSec();
            String t = String.format(java.util.Locale.US, "%02d:%02d", s / 60, s % 60);
            btnRec.setText("⏹\nStop " + t);
            chip(btnRec, R.drawable.chip_red);
            fRec.setText("⏹\nStop " + t);
            chip(fRec, R.drawable.chip_red);
            if (!barVisible && floatBar.getVisibility() != View.VISIBLE) floatMini.setText((pz ? "⏸ " : "⏺ ") + t);
        } else {
            btnRec.setText("⏺\nRecord");
            chip(btnRec, R.drawable.chip_bg);
            fRec.setText("⏺\nRecord");
            chip(fRec, R.drawable.chip_bg);
        }
    }

    private void onRecordState() {
        refreshRec();
        applySystemBars();
        ui.removeCallbacks(recTick);
        if (RecordService.recording) ui.post(recTick);
        String m = RecordService.lastMessage;
        if (m != null) {
            RecordService.lastMessage = null;
            new AlertDialog.Builder(this).setMessage(m).setPositiveButton("OK", null).show();
        }
    }

    private void openCast() {
        String[] actions = {Settings.ACTION_CAST_SETTINGS, "android.settings.WIFI_DISPLAY_SETTINGS", Settings.ACTION_DISPLAY_SETTINGS};
        for (String a : actions) {
            try {
                startActivity(new Intent(a));
                toast("अपना टीवी चुनें। टैबलेट की पूरी स्क्रीन टीवी पर दिखेगी, फिर यहाँ लौट आएँ।");
                return;
            } catch (Exception ignored) { }
        }
        toast("कास्ट की सेटिंग नहीं मिली। ऊपर से नीचे खींचकर 'Screen Cast/Smart View' दबाएँ।");
    }

    // ================= और (⋮) =================
    private void showMore(View anchor) {
        PopupMenu pm = new PopupMenu(this, anchor);
        Menu m = pm.getMenu();
        m.add(0, 1, 1, "📝 Import Slide Notes (PPTX / TXT)");
        m.add(0, 2, 2, "🔢 Go to Page");
        m.add(0, 3, 3, "⬇️ Save as PDF (with writing)");
        m.add(0, 4, 4, pressureOn ? "✍️ Pressure Sensitivity: ON" : "✍️ Pressure Sensitivity: OFF");
        m.add(0, 5, 5, "🧹 Erase All Writing in This File");
        m.add(0, 6, 6, "❓ How to Use");
        m.add(0, 7, 7, "🎥 Recording Resolution: " + qualityName(prefs.getInt("recMax", 1920)));
        m.add(0, 10, 10, "💾 Recording File Size: " + sizeName(prefs.getString("recSize", "normal"))
                + " (≈ " + mbPerMin(prefs.getInt("recMax", 1920), prefs.getString("recSize", "normal")) + " MB/min)");
        m.add(0, 8, 8, "✨ Slide Transition: " + transName(Pane.transition));
        m.add(0, 9, 9, prefs.getBoolean("recAppOnly", true) ? "🖥️ Recording Area: App Only (bars hidden)" : "🖥️ Recording Area: Full Screen");
        pm.setOnMenuItemClickListener(item -> {
            switch (item.getItemId()) {
                case 1:
                    if (active == null || (active.doc.type != BoardDoc.PDF && active.doc.type != BoardDoc.PPT)) toast("पहले स्लाइड की PDF खोलें और उसे छूकर चुनें");
                    else pick(REQ_NOTES, new String[]{"application/vnd.openxmlformats-officedocument.presentationml.presentation",
                            "text/plain", "application/octet-stream", "application/zip"}, false);
                    break;
                case 2: askGoTo(); break;
                case 3: pickExport(); break;
                case 4:
                    pressureOn = !pressureOn;
                    prefs.edit().putBoolean("pressure2", pressureOn).apply();
                    applyAll();
                    toast(pressureOn ? "हल्का दबाने पर पतली, ज़ोर से दबाने पर मोटी लकीर" : "लकीर हमेशा एक जैसी मोटी");
                    break;
                case 5: askClearAll(); break;
                case 6: showHelp(); break;
                case 7: askQuality(); break;
                case 10: askFileSize(); break;
                case 8: askTransition(); break;
                case 9: {
                    boolean v = !prefs.getBoolean("recAppOnly", true);
                    prefs.edit().putBoolean("recAppOnly", v).apply();
                    toast(v ? "रिकॉर्डिंग में ऊपर-नीचे की फ़ोन वाली पट्टियाँ नहीं आएँगी, सिर्फ़ ऐप दिखेगा" : "रिकॉर्डिंग में पूरी स्क्रीन आएगी");
                    break;
                }
            }
            return true;
        });
        pm.show();
    }

    private static String transName(String t) {
        switch (t) {
            case "none": return "None";
            case "slide": return "Slide In";
            case "zoom": return "Zoom In";
            default: return "Fade";
        }
    }

    private void askTransition() {
        final String[] vals = {"fade", "slide", "zoom", "none"};
        String[] names = {"Fade", "Slide In", "Zoom In", "None"};
        new AlertDialog.Builder(this).setTitle("Slide Transition")
                .setItems(names, (d, w) -> {
                    Pane.transition = vals[w];
                    prefs.edit().putString("transition", vals[w]).apply();
                    for (Pane p : panes) p.setTransition(vals[w]);
                    toast("अब स्लाइड " + transName(vals[w]) + " बदलेगी");
                }).show();
    }

    private static String qualityName(int v) {
        return v >= 2560 ? "2K" : v >= 1920 ? "Full HD 1080p" : v >= 1280 ? "HD 720p" : "SD 480p";
    }

    private static final String[] SIZE_KEYS = {"small", "normal", "high"};
    private static final String[] SIZE_NAMES = {"Small File", "Normal", "High Quality"};

    private float sizeBpp(String k) { return "small".equals(k) ? 1.2f : "high".equals(k) ? 5f : 2.5f; }
    private int sizeFps(String k) { return "small".equals(k) ? 24 : 30; }
    private String sizeName(String k) {
        for (int i = 0; i < SIZE_KEYS.length; i++) if (SIZE_KEYS[i].equals(k)) return SIZE_NAMES[i];
        return "Normal";
    }

    /** लगभग कितने MB प्रति मिनट बनेगा */
    private int mbPerMin(int maxSide, String sizeKey) {
        android.util.DisplayMetrics dm = new android.util.DisplayMetrics();
        getWindowManager().getDefaultDisplay().getRealMetrics(dm);
        int sw = dm.widthPixels, sh = dm.heightPixels;
        float k = Math.min(1f, (float) maxSide / Math.max(sw, sh));
        int vw = Math.max(16, (Math.round(sw * k) / 16) * 16), vh = Math.max(16, (Math.round(sh * k) / 16) * 16);
        int fps = sizeFps(sizeKey);
        long br = Math.min(24_000_000, Math.max(800_000, Math.round(vw * vh * sizeBpp(sizeKey) * fps / 30f)));
        return Math.max(1, Math.round(br * 60f / 8f / 1_000_000f + 1.2f));
    }

    private void askQuality() {
        final int[] vals = {854, 1280, 1920, 2560};
        String sk = prefs.getString("recSize", "normal");
        String[] names = new String[vals.length];
        for (int i = 0; i < vals.length; i++) names[i] = qualityName(vals[i]) + "  (≈ " + mbPerMin(vals[i], sk) + " MB/min)";
        new AlertDialog.Builder(this).setTitle("Recording Resolution")
                .setItems(names, (d, w) -> {
                    prefs.edit().putInt("recMax", vals[w]).apply();
                    toast("अब रिकॉर्डिंग " + qualityName(vals[w]) + " में होगी, लगभग " + mbPerMin(vals[w], sk) + " MB प्रति मिनट");
                }).show();
    }

    private void askFileSize() {
        int mx = prefs.getInt("recMax", 1920);
        String[] names = new String[SIZE_KEYS.length];
        for (int i = 0; i < SIZE_KEYS.length; i++) names[i] = SIZE_NAMES[i] + "  (≈ " + mbPerMin(mx, SIZE_KEYS[i]) + " MB/min)";
        new AlertDialog.Builder(this).setTitle("Recording File Size")
                .setItems(names, (d, w) -> {
                    prefs.edit().putString("recSize", SIZE_KEYS[w]).apply();
                    toast("फ़ाइल का आकार: " + SIZE_NAMES[w] + ", लगभग " + mbPerMin(mx, SIZE_KEYS[w]) + " MB प्रति मिनट");
                }).show();
    }

    private void askClearAll() {
        if (active == null || !active.doc.ready) { toast("पहले कोई फ़ाइल चुनें"); return; }
        Pane p = active;
        new AlertDialog.Builder(this).setTitle("Erase all writing?")
                .setMessage("'" + p.doc.title + "' के सभी पेज की लिखावट हट जाएगी।")
                .setPositiveButton("Yes, Erase", (d, w) -> {
                    for (int i = 0; i < p.doc.pageCount; i++) p.doc.store.get(i).clear();
                    p.ink.refreshInk();
                    p.doc.store.save();
                    toast("सारी लिखावट मिट गई");
                })
                .setNegativeButton("No", null).show();
    }

    private void showHelp() {
        String msg = "1. बाईं पट्टी से '📄 PDF', '🖼️ फ़ोटो', '⬜ नोटपैड' या '🌐 वेब' खोलें। दो चीज़ें एक साथ आधी-आधी स्क्रीन पर दिखती हैं। लिखने के औज़ार नीचे की पट्टी में हैं।\n\n"
                + "☰ बटन छुपाने पर कोने में बस एक छोटा ☰ बटन रहता है। उसे दबाएँ (या 'Stylus Only' में उँगली से एक बार छूएँ) तो Prev, Next, Zoom, Undo, Record, Pause और Full Screen वाली पट्टी आती है, जो 4 सेकंड बाद अपने-आप छुप जाती है। 'Show All' से सारे बटन वापस।\n\n"
                + "⏸ रिकॉर्डिंग के बीच Pause दबाकर रोकें और Resume से आगे बढ़ाएँ; सब एक ही वीडियो में जुड़ता है। More में Recording Resolution (480p से 2K) और File Size (Small / Normal / High) चुनें।\n\n"
                + "📷 Camera: बाईं पट्टी में 'Camera' दबाएँ। सामने वाला कैमरा स्लाइड के ऊपर दिखता है, पीछे का दृश्य हटाकर। उँगली से खिसकाएँ, दो उँगली से छोटा-बड़ा करें, एक बार छूकर BG / − / + / Flip / Off बटन पाएँ। स्टाइलस से उसके नीचे वाली स्लाइड पर लिखते रहें। रिकॉर्डिंग में कैमरा भी साथ आता है।\n\n"
                + "🗑️ 'मेरी फ़ाइलें' → 'Remove Files' में कई फ़ाइलों पर निशान लगाकर एक साथ हटाएँ।\n\n"
                + "🔍 ज़ूम: नीचे 'Zoom In / Zoom Out' दबाएँ या दो उँगलियों से पिंच करें। ज़ूम होने पर दो उँगलियों से (या 'Stylus Only' चालू हो तो एक उँगली से) पेज सरकाएँ। 'Fit' से वापस पूरा पेज।\n\n"
                + "📊 PPT: बाईं पट्टी में 'PPT' दबाकर .pptx फ़ाइल सीधे खोलें। उसके नोट्स अपने-आप नीचे आ जाते हैं। '✨ एक-एक करके' चालू हो तो स्टाइलस से छूने पर (या ▶ दबाने पर) स्लाइड की चीज़ें एक-एक करके चमक के साथ खुलती हैं; दिख रही चीज़ को छूने पर वह चमक उठती है। स्लाइड बदलने का असर '⋮ और' में बदलें।\n\n"
                + "🌐 वेब: ऊपर की जगह में गूगल पर खोजें या पता लिखें। वेब पर कोई PDF दबाएँगे तो वह बगल वाले हिस्से में खुल जाएगी। वेब पर लिखने के लिए उसकी पट्टी में '✏️ लिखना' चालू करें।\n\n"
                + "2. हर हिस्से के नीचे की छोटी पट्टी में ◀ ▶ से पेज बदलें, '▁ छोटा' से उसे छोटा करें, '⛶ बड़ा' से पूरी जगह में फैलाएँ, '✕ बंद' से बंद करें। छोटी की हुई चीज़ '🗂 खुली' से वापस आती है।\n\n"
                + "3. '📚 मेरी फ़ाइलें' में एक बार जोड़ी गई PDF और फ़ोटो रहती हैं; क्लास में वहीं से तुरंत खोलें। 'नई फ़ाइलें जोड़ो' से कई फ़ाइलें पहले से रख लें।\n\n"
                + "4. ✏️ पेन, 🖍️ हाइलाइटर, 🧽 रबर। रंग के गोले, '🎨 सारे रंग' में पूरा रंग-डिब्बा। − / + से मोटाई, '𝐁 बोल्ड' से पेन दुगना मोटा।\n\n"
                + "5. '✋ सिर्फ़ स्टाइलस' चालू हो तो हथेली से निशान नहीं बनते; उँगली से बाएँ-दाएँ सरकाकर पेज बदलें, एक बार छूकर बटन छुपाएँ/दिखाएँ।\n\n"
                + "6. '☰ छुपाओ' से सारी बटनें छुप जाती हैं; कोने के '☰ बटन' से वापस आती हैं।\n\n"
                + "7. '🔴 रिकॉर्ड' से स्क्रीन और आपकी आवाज़ की वीडियो बनती है, जो गैलरी में Movies/XL Board में सेव होती है। '📺 कास्ट' से टीवी पर दिखाएँ।\n\n"
                + "8. स्लाइड के नोट्स: ⋮ और → 'स्लाइड के नोट्स लाओ' में उसी की PPTX चुनें।\n\n"
                + "9. लिखावट अपने-आप सेव होती है। ⋮ और → 'लिखावट के साथ PDF सेव करो' से बच्चों को भेजने लायक PDF बनती है।";
        new AlertDialog.Builder(this).setTitle("How to Use").setMessage(msg).setPositiveButton("OK", null).show();
    }

    // ================= नोट्स =================
    private File inkFile(String key) {
        if (key.startsWith("web_")) return new File(new File(getCacheDir(), "webink"), key + ".json");
        return new File(new File(getFilesDir(), "ink"), key + ".json");
    }
    private File notesFile(String key) { return new File(new File(getFilesDir(), "notes"), key + ".json"); }

    private List<String> loadNotes(String key) {
        ArrayList<String> out = new ArrayList<>();
        File f = notesFile(key);
        if (!f.exists()) return out;
        try {
            JSONArray a = new JSONArray(AnnotationStore.readAll(new FileInputStream(f)));
            for (int i = 0; i < a.length(); i++) out.add(a.optString(i, ""));
        } catch (Exception e) { e.printStackTrace(); }
        return out;
    }

    private void saveNotes(String key, List<String> list) {
        try {
            File f = notesFile(key);
            if (f.getParentFile() != null) f.getParentFile().mkdirs();
            JSONArray a = new JSONArray();
            for (String s : list) a.put(s);
            FileOutputStream fo = new FileOutputStream(f);
            fo.write(a.toString().getBytes(StandardCharsets.UTF_8));
            fo.close();
        } catch (Exception e) { e.printStackTrace(); }
    }

    private void importNotes(Uri u) {
        final Pane p = active;
        if (p == null) return;
        final ContentResolver cr = getContentResolver();
        io.execute(() -> {
            try {
                InputStream in = cr.openInputStream(u);
                if (in == null) throw new Exception("फ़ाइल नहीं खुली");
                List<String> list = NotesParser.parse(NotesParser.readBytes(in));
                int filled = 0;
                for (String s : list) if (s != null && s.trim().length() > 0) filled++;
                final int ff = filled;
                ui.post(() -> {
                    p.doc.notes = list;
                    saveNotes(p.doc.key, list);
                    setNotesVisible(true);
                    refreshNotes();
                    String msg = ff + " स्लाइड के नोट्स मिले";
                    if (list.size() != p.doc.pageCount) msg += " (नोट्स में " + list.size() + ", PDF में " + p.doc.pageCount + " पेज)";
                    toast(msg);
                });
            } catch (Throwable t) {
                ui.post(() -> toast("नोट्स नहीं निकले: " + t.getMessage()));
            }
        });
    }

    private void refreshNotes() {
        Pane p = active;
        if (p == null) {
            notesTitle.setText("📝 Slide Notes");
            notesText.setText("कोई फ़ाइल चुनी नहीं है।");
            return;
        }
        notesTitle.setText("📝 Notes: " + p.doc.title + "  (Page " + (p.doc.page + 1) + ")");
        if (p.doc.type != BoardDoc.PDF && p.doc.type != BoardDoc.PPT) {
            notesText.setText(p.doc.type == BoardDoc.NOTE ? "नोटपैड के साथ नोट्स नहीं होते।"
                    : p.doc.type == BoardDoc.WEB ? "वेब पेज के साथ नोट्स नहीं होते। वेब पर लिखने के लिए उसकी पट्टी में '✏️ लिखना' चालू करें।"
                    : "फ़ोटो के साथ नोट्स नहीं होते।");
        } else {
            String t = p.doc.page < p.doc.notes.size() ? p.doc.notes.get(p.doc.page) : null;
            if (t != null && !t.trim().isEmpty()) notesText.setText(t.trim());
            else if (p.doc.notes.isEmpty())
                notesText.setText("इस PDF के नोट्स अभी नहीं जुड़े। नीचे '⋮ और' → 'स्लाइड के नोट्स लाओ' में उसकी PPTX चुनें।");
            else notesText.setText("इस स्लाइड के लिए कोई नोट नहीं है।");
        }
        notesScroll.scrollTo(0, 0);
    }

    private void setNotesVisible(boolean v) {
        notesVisible = v;
        prefs.edit().putBoolean("notesVisible", v).apply();
        notesPanel.setVisibility(v && barVisible ? View.VISIBLE : View.GONE);
        refreshButtons();
    }

    private void setNotesSize(float s) {
        notesSize = Math.max(12f, Math.min(40f, s));
        notesText.setTextSize(TypedValue.COMPLEX_UNIT_SP, notesSize);
        prefs.edit().putFloat("notesSize", notesSize).apply();
    }

    private void applyNotesHeight() {
        int[] dps = {120, 180, 260, 360};
        ViewGroup.LayoutParams lp = notesPanel.getLayoutParams();
        lp.height = dp(dps[Math.max(0, Math.min(3, notesHeightStep))]);
        notesPanel.setLayoutParams(lp);
        notesPanel.setVisibility(notesVisible && barVisible ? View.VISIBLE : View.GONE);
    }

    // ================= PDF सेव =================
    private void pickExport() {
        if (active == null || !active.doc.ready) { toast("पहले कोई फ़ाइल खोलकर उसे छूकर चुनें"); return; }
        if (active.isWeb()) { toast("वेब पेज की PDF नहीं बनती। PDF, फ़ोटो या नोटपैड चुनकर सेव करें।"); return; }
        if (active.doc.type == BoardDoc.PPT) { toast("PPT की लिखावट वाली PDF अभी नहीं बनती। उसी की PDF खोलकर लिखेंगे तो PDF सेव हो जाएगी।"); return; }
        saveAll();
        exportPane = active;
        Intent i = new Intent(Intent.ACTION_CREATE_DOCUMENT);
        i.addCategory(Intent.CATEGORY_OPENABLE);
        i.setType("application/pdf");
        String base = active.doc.title.replaceAll("(?i)\\.(pdf|jpe?g|png|webp)$", "");
        i.putExtra(Intent.EXTRA_TITLE, base + "_likhawat.pdf");
        try { startActivityForResult(i, REQ_EXPORT); } catch (Exception e) { toast("सेव करने वाला नहीं खुला"); }
    }

    private void exportPdf(Uri out) {
        final Pane p = exportPane != null && panes.contains(exportPane) ? exportPane : active;
        if (p == null || !p.doc.ready) return;
        final BoardDoc doc = p.doc;
        final HashMap<Integer, ArrayList<Stroke>> snap = doc.store.snapshot();
        final int n = doc.pageCount;
        final ContentResolver cr = getContentResolver();
        final AlertDialog dlg = new AlertDialog.Builder(this).setTitle("Saving PDF").setMessage("शुरू हो रहा है…")
                .setCancelable(false).create();
        dlg.show();
        doc.runOnDocThread(() -> {
            PdfDocument pd = new PdfDocument();
            Paint paint = new Paint(Paint.ANTI_ALIAS_FLAG);
            Paint fp = new Paint(Paint.FILTER_BITMAP_FLAG | Paint.ANTI_ALIAS_FLAG);
            Path path = new Path();
            try {
                for (int i = 0; i < n; i++) {
                    final int cur = i + 1;
                    ui.post(() -> dlg.setMessage("पेज " + cur + " / " + n));
                    int[] sz = doc.pageSizePt(i);
                    int w = sz[0], h = sz[1];
                    float scale = Math.min(2.5f, 2200f / Math.max(w, h));
                    int bw = Math.max(1, Math.round(w * scale)), bh = Math.max(1, Math.round(h * scale));
                    Bitmap b = doc.exportBitmap(i, bw, bh);
                    ArrayList<Stroke> list = snap.get(i);
                    if (list != null) {
                        Canvas c = new Canvas(b);
                        for (Stroke s : list) InkView.drawStroke(c, s, 0, 0, bw, bh, paint, path);
                    }
                    PdfDocument.Page page = pd.startPage(new PdfDocument.PageInfo.Builder(w, h, i + 1).create());
                    page.getCanvas().drawBitmap(b, null, new Rect(0, 0, w, h), fp);
                    pd.finishPage(page);
                    b.recycle();
                }
                OutputStream os = cr.openOutputStream(out);
                if (os == null) throw new Exception("सेव की जगह नहीं खुली");
                pd.writeTo(os);
                os.close();
                pd.close();
                ui.post(() -> { dlg.dismiss(); toast("✅ लिखावट वाली PDF सेव हो गई"); });
            } catch (Throwable t) {
                try { pd.close(); } catch (Exception ignored) { }
                ui.post(() -> { dlg.dismiss(); toast("PDF सेव नहीं हुई: " + t.getMessage()); });
            }
        });
    }

    // ================= सेव =================
    private void saveSoon() {
        ui.removeCallbacks(saveRunnable);
        ui.postDelayed(saveRunnable, 1200);
    }

    private void saveAll() {
        for (Pane p : panes) if (p.doc.store != null && p.doc.type != BoardDoc.WEB) p.doc.store.save();
    }

    @Override
    protected void onResume() {
        super.onResume();
        RecordService.listener = this::onRecordState;
        onRecordState();
        applySystemBars();
        if (camOverlay != null) camOverlay.start();
    }

    @Override
    protected void onPause() {
        super.onPause();
        if (camOverlay != null) camOverlay.stop();
        ui.removeCallbacks(saveRunnable);
        saveAll();
        SharedPreferences.Editor e = prefs.edit();
        for (Pane p : panes) e.putInt("page_" + p.doc.key, p.doc.page);
        e.putBoolean("pptReveal", Pane.pptReveal);
        e.apply();
        saveSession();
    }

    @Override
    protected void onDestroy() {
        if (RecordService.listener != null) RecordService.listener = null;
        if (camOverlay != null) camOverlay.release();
        for (Pane p : panes) { p.doc.close(); p.destroy(); }
        io.shutdown();
        super.onDestroy();
    }

    private int dp(int v) { return Math.round(v * getResources().getDisplayMetrics().density); }

    private Toast lastToast;
    private void toast(String s) {
        if (lastToast != null) lastToast.cancel();
        lastToast = Toast.makeText(this, s, Toast.LENGTH_LONG);
        lastToast.show();
    }
}
