package com.xlstudy.stylusboard;

import android.app.Activity;
import android.app.AlertDialog;
import android.content.ContentResolver;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.UriPermission;
import android.database.Cursor;
import android.graphics.Bitmap;
import android.graphics.Canvas;
import android.graphics.Color;
import android.graphics.Paint;
import android.graphics.Path;
import android.graphics.Rect;
import android.graphics.drawable.GradientDrawable;
import android.graphics.pdf.PdfDocument;
import android.graphics.pdf.PdfRenderer;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.os.ParcelFileDescriptor;
import android.provider.OpenableColumns;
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
import android.widget.SeekBar;
import android.widget.TextView;
import android.widget.Toast;

import org.json.JSONArray;

import java.io.File;
import java.io.FileInputStream;
import java.io.FileOutputStream;
import java.io.InputStream;
import java.io.OutputStream;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.Iterator;
import java.util.List;
import java.util.Map;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public class MainActivity extends Activity implements InkView.Listener {

    private static final int REQ_OPEN_PDF = 11;
    private static final int REQ_OPEN_NOTES = 12;
    private static final int REQ_EXPORT = 13;

    private static final int[] COLORS = {
            0xFF000000, 0xFFE53935, 0xFF1E5EFF, 0xFF2E9E44,
            0xFFFF8F00, 0xFF8E24AA, 0xFFFFEB3B, 0xFFFFFFFF
    };
    private static final int[] MINI_COLORS = {0xFF000000, 0xFFE53935, 0xFF1E5EFF, 0xFF2E9E44, 0xFFFFEB3B};

    private InkView ink;
    private View topBar, notesPanel, miniBar;
    private TextView pageLabel, miniPage, notesText, widthLabel;
    private ScrollView notesScroll;
    private Button btnPen, btnHl, btnEraser, btnStylus, btnPressure, btnNotes;
    private Button miniPen, miniHl, miniEraser;
    private SeekBar widthBar;
    private LinearLayout colorRow, miniColorRow;
    private final ArrayList<View> swatches = new ArrayList<>();

    private final ExecutorService exec = Executors.newSingleThreadExecutor();
    private final Handler ui = new Handler(Looper.getMainLooper());
    private SharedPreferences prefs;

    // ये दो सिर्फ़ exec वाले थ्रेड पर छुए जाते हैं
    private PdfRenderer renderer;
    private ParcelFileDescriptor pfd;

    private boolean docOpen = false;
    private boolean whiteboard = false;
    private String docKey = null;
    private String docName = "";
    private int pageCount = 0;
    private int pageIndex = 0;
    private float[] pageW = new float[0], pageH = new float[0];
    private AnnotationStore store;
    private List<String> notes = new ArrayList<>();
    private int gen = 0;
    private final HashMap<Integer, Bitmap> cache = new HashMap<>();
    private int cacheW = 0, cacheH = 0;

    private boolean fullscreen = false;
    private boolean stylusOnly, pressureOn, notesVisible;
    private int penWidth, hlWidth;
    private float notesSize;
    private int notesHeightStep;

    private final Runnable saveRunnable = this::saveNow;

    @Override
    protected void onCreate(Bundle b) {
        super.onCreate(b);
        setContentView(R.layout.activity_main);
        getWindow().addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON);
        prefs = getSharedPreferences("board", MODE_PRIVATE);

        ink = findViewById(R.id.ink);
        topBar = findViewById(R.id.topBar);
        notesPanel = findViewById(R.id.notesPanel);
        miniBar = findViewById(R.id.miniBar);
        pageLabel = findViewById(R.id.pageLabel);
        miniPage = findViewById(R.id.miniPage);
        notesText = findViewById(R.id.notesText);
        notesScroll = findViewById(R.id.notesScroll);
        widthLabel = findViewById(R.id.widthLabel);
        widthBar = findViewById(R.id.widthBar);
        btnPen = findViewById(R.id.btnPen);
        btnHl = findViewById(R.id.btnHl);
        btnEraser = findViewById(R.id.btnEraser);
        btnStylus = findViewById(R.id.btnStylus);
        btnPressure = findViewById(R.id.btnPressure);
        btnNotes = findViewById(R.id.btnNotes);
        miniPen = findViewById(R.id.miniPen);
        miniHl = findViewById(R.id.miniHl);
        miniEraser = findViewById(R.id.miniEraser);
        colorRow = findViewById(R.id.colorRow);
        miniColorRow = findViewById(R.id.miniColorRow);

        ink.setListener(this);

        // पुरानी सेटिंग
        stylusOnly = prefs.getBoolean("stylusOnly", false);
        pressureOn = prefs.getBoolean("pressure", true);
        notesVisible = prefs.getBoolean("notesVisible", true);
        penWidth = prefs.getInt("penWidth", 4);
        hlWidth = prefs.getInt("hlWidth", 6);
        notesSize = prefs.getFloat("notesSize", 18f);
        notesHeightStep = prefs.getInt("notesHeight", 1);
        ink.setPenColor(prefs.getInt("penColor", 0xFF000000));
        ink.setHlColor(prefs.getInt("hlColor", 0xFFFFEB3B));
        ink.setStylusOnly(stylusOnly);
        ink.setPressureOn(pressureOn);
        ink.setTool(prefs.getInt("tool", InkView.TOOL_PEN));
        applyWidths();

        buildSwatches(colorRow, COLORS, 30);
        buildSwatches(miniColorRow, MINI_COLORS, 30);

        findViewById(R.id.btnMenu).setOnClickListener(this::showMenu);
        findViewById(R.id.btnPrev).setOnClickListener(v -> prevPage());
        findViewById(R.id.btnNext).setOnClickListener(v -> nextPage());
        findViewById(R.id.miniPrev).setOnClickListener(v -> prevPage());
        findViewById(R.id.miniNext).setOnClickListener(v -> nextPage());
        pageLabel.setOnClickListener(v -> askGoTo());
        miniPage.setOnClickListener(v -> askGoTo());

        btnPen.setOnClickListener(v -> selectTool(InkView.TOOL_PEN));
        btnHl.setOnClickListener(v -> selectTool(InkView.TOOL_HL));
        btnEraser.setOnClickListener(v -> selectTool(InkView.TOOL_ERASER));
        miniPen.setOnClickListener(v -> selectTool(InkView.TOOL_PEN));
        miniHl.setOnClickListener(v -> selectTool(InkView.TOOL_HL));
        miniEraser.setOnClickListener(v -> selectTool(InkView.TOOL_ERASER));

        View.OnClickListener undo = v -> { if (!ink.undo()) toast("वापस लेने को कुछ नहीं है"); };
        findViewById(R.id.btnUndo).setOnClickListener(undo);
        findViewById(R.id.miniUndo).setOnClickListener(undo);
        findViewById(R.id.btnRedo).setOnClickListener(v -> { if (!ink.redo()) toast("आगे करने को कुछ नहीं है"); });
        View.OnClickListener clear = v -> {
            if (ink.clearPage()) toast("पेज साफ़ हुआ। गलती से हुआ हो तो ↶ वापस दबाएँ");
        };
        findViewById(R.id.btnClear).setOnClickListener(clear);
        findViewById(R.id.miniClear).setOnClickListener(clear);

        btnStylus.setOnClickListener(v -> {
            stylusOnly = !stylusOnly;
            ink.setStylusOnly(stylusOnly);
            prefs.edit().putBoolean("stylusOnly", stylusOnly).apply();
            refreshButtons();
            toast(stylusOnly ? "अब सिर्फ़ स्टाइलस से लिखेगा। हथेली/उँगली से नहीं। उँगली से बाएँ-दाएँ सरकाकर स्लाइड बदलें।"
                    : "अब उँगली से भी लिख सकते हैं");
        });
        btnPressure.setOnClickListener(v -> {
            pressureOn = !pressureOn;
            ink.setPressureOn(pressureOn);
            prefs.edit().putBoolean("pressure", pressureOn).apply();
            refreshButtons();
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
        findViewById(R.id.btnFull).setOnClickListener(v -> setFullscreen(true));
        findViewById(R.id.miniExit).setOnClickListener(v -> setFullscreen(false));

        widthBar.setOnSeekBarChangeListener(new SeekBar.OnSeekBarChangeListener() {
            @Override public void onProgressChanged(SeekBar s, int p, boolean fromUser) {
                if (!fromUser) return;
                int val = Math.max(1, p);
                if (ink.getTool() == InkView.TOOL_HL) hlWidth = val; else penWidth = val;
                applyWidths();
                updateWidthLabel();
            }
            @Override public void onStartTrackingTouch(SeekBar s) { }
            @Override public void onStopTrackingTouch(SeekBar s) {
                prefs.edit().putInt("penWidth", penWidth).putInt("hlWidth", hlWidth).apply();
            }
        });

        notesText.setTextSize(TypedValue.COMPLEX_UNIT_SP, notesSize);
        applyNotesHeight();
        notesPanel.setVisibility(notesVisible ? View.VISIBLE : View.GONE);
        refreshButtons();
        updatePageLabel();

        if (!handleIntent(getIntent())) reopenLast();
    }

    // ---------- फ़ाइल खोलना ----------
    private boolean handleIntent(Intent it) {
        if (it == null || !Intent.ACTION_VIEW.equals(it.getAction()) || it.getData() == null) return false;
        openPdf(it.getData(), (it.getFlags() & Intent.FLAG_GRANT_PERSISTABLE_URI_PERMISSION) != 0);
        return true;
    }

    @Override
    protected void onNewIntent(Intent it) {
        super.onNewIntent(it);
        setIntent(it);
        handleIntent(it);
    }

    private void reopenLast() {
        String mode = prefs.getString("lastMode", "");
        if ("wb".equals(mode)) { openWhiteboard(); return; }
        String last = prefs.getString("lastUri", null);
        if (last == null) return;
        Uri u = Uri.parse(last);
        boolean ok = false;
        for (UriPermission p : getContentResolver().getPersistedUriPermissions()) {
            if (p.getUri().equals(u) && p.isReadPermission()) { ok = true; break; }
        }
        if (ok) openPdf(u, false);
    }

    private void pickPdf() {
        Intent i = new Intent(Intent.ACTION_OPEN_DOCUMENT);
        i.addCategory(Intent.CATEGORY_OPENABLE);
        i.setType("application/pdf");
        try { startActivityForResult(i, REQ_OPEN_PDF); } catch (Exception e) { toast("फ़ाइल चुनने वाला नहीं खुला"); }
    }

    private void pickNotes() {
        if (!docOpen || whiteboard) { toast("पहले स्लाइड की PDF खोलें, फिर उसके नोट्स लाएँ"); return; }
        Intent i = new Intent(Intent.ACTION_OPEN_DOCUMENT);
        i.addCategory(Intent.CATEGORY_OPENABLE);
        i.setType("*/*");
        i.putExtra(Intent.EXTRA_MIME_TYPES, new String[]{
                "application/vnd.openxmlformats-officedocument.presentationml.presentation",
                "text/plain", "application/octet-stream", "application/zip"});
        try { startActivityForResult(i, REQ_OPEN_NOTES); } catch (Exception e) { toast("फ़ाइल चुनने वाला नहीं खुला"); }
    }

    private void pickExport() {
        if (!docOpen) { toast("पहले कोई PDF या सफ़ेद बोर्ड खोलें"); return; }
        saveNow();
        Intent i = new Intent(Intent.ACTION_CREATE_DOCUMENT);
        i.addCategory(Intent.CATEGORY_OPENABLE);
        i.setType("application/pdf");
        String base = whiteboard ? "Safed_Board" : docName.replaceAll("(?i)\\.pdf$", "");
        i.putExtra(Intent.EXTRA_TITLE, base + "_likhawat.pdf");
        try { startActivityForResult(i, REQ_EXPORT); } catch (Exception e) { toast("सेव करने वाला नहीं खुला"); }
    }

    @Override
    protected void onActivityResult(int req, int res, Intent data) {
        super.onActivityResult(req, res, data);
        if (res != RESULT_OK || data == null || data.getData() == null) return;
        Uri u = data.getData();
        if (req == REQ_OPEN_PDF) openPdf(u, true);
        else if (req == REQ_OPEN_NOTES) importNotes(u);
        else if (req == REQ_EXPORT) exportPdf(u);
    }

    private void closeDoc() {
        saveNow();
        ui.removeCallbacks(saveRunnable);
        if (docKey != null) prefs.edit().putInt("page_" + docKey, pageIndex).apply();
        gen++;
        cache.clear();
        docOpen = false;
        store = null;
        ink.clearDoc();
        exec.execute(() -> {
            try { if (renderer != null) renderer.close(); } catch (Exception ignored) { }
            try { if (pfd != null) pfd.close(); } catch (Exception ignored) { }
            renderer = null;
            pfd = null;
        });
    }

    private void openPdf(Uri uri, boolean persist) {
        closeDoc();
        if (persist) {
            try {
                getContentResolver().takePersistableUriPermission(uri, Intent.FLAG_GRANT_READ_URI_PERMISSION);
            } catch (Exception ignored) { }
        }
        final String[] meta = nameAndSize(uri);
        final int myGen = gen;
        exec.execute(() -> {
            try {
                ParcelFileDescriptor f = getContentResolver().openFileDescriptor(uri, "r");
                if (f == null) throw new Exception("फ़ाइल नहीं खुली");
                PdfRenderer r = new PdfRenderer(f);
                int n = r.getPageCount();
                float[] w = new float[n], h = new float[n];
                for (int i = 0; i < n; i++) {
                    PdfRenderer.Page p = r.openPage(i);
                    w[i] = p.getWidth();
                    h[i] = p.getHeight();
                    p.close();
                }
                pfd = f;
                renderer = r;
                ui.post(() -> {
                    if (myGen != gen) return;
                    whiteboard = false;
                    docName = meta[0];
                    docKey = makeKey(meta[0], meta[1]);
                    pageCount = n;
                    pageW = w;
                    pageH = h;
                    prefs.edit().putString("lastUri", uri.toString()).putString("lastMode", "pdf").apply();
                    onDocReady();
                    toast("📄 " + docName + " खुली (" + n + " पेज)");
                });
            } catch (Throwable t) {
                ui.post(() -> toast("PDF नहीं खुली: " + t.getMessage()));
            }
        });
    }

    private void openWhiteboard() {
        closeDoc();
        whiteboard = true;
        docName = "सफ़ेद बोर्ड";
        docKey = "safed_board";
        prefs.edit().putString("lastMode", "wb").apply();
        onDocReady();
    }

    private void onDocReady() {
        store = AnnotationStore.load(new File(new File(getFilesDir(), "ink"), docKey + ".json"));
        if (whiteboard) {
            pageCount = store.boardPages;
            pageW = null;
            pageH = null;
        }
        notes = loadNotes(docKey);
        docOpen = true;
        pageIndex = Math.max(0, Math.min(pageCount - 1, prefs.getInt("page_" + docKey, 0)));
        showPage();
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
            if (name == null) name = "file.pdf";
        }
        return new String[]{name, size};
    }

    private static String makeKey(String name, String size) {
        String safe = name.replaceAll("[^A-Za-z0-9._-]", "_");
        if (safe.length() > 40) safe = safe.substring(0, 40);
        return safe + "_" + Integer.toHexString((name + "|" + size).hashCode());
    }

    // ---------- पेज दिखाना ----------
    private float aspectOf(int i) {
        if (whiteboard || pageW == null || i >= pageW.length || pageH[i] <= 0) return 16f / 9f;
        return pageW[i] / pageH[i];
    }

    private void showPage() {
        if (!docOpen || store == null) return;
        PageState st = store.get(pageIndex);
        Bitmap b = whiteboard ? null : cache.get(pageIndex);
        ink.setPage(b, aspectOf(pageIndex), st);
        updatePageLabel();
        showNotes();
        if (!whiteboard) {
            requestRender(pageIndex);
            if (pageIndex + 1 < pageCount) requestRender(pageIndex + 1);
            if (pageIndex - 1 >= 0) requestRender(pageIndex - 1);
            trimCache();
        }
        prefs.edit().putInt("page_" + docKey, pageIndex).apply();
    }

    private void trimCache() {
        Iterator<Map.Entry<Integer, Bitmap>> it = cache.entrySet().iterator();
        while (it.hasNext()) {
            int k = it.next().getKey();
            if (Math.abs(k - pageIndex) > 1) it.remove();
        }
    }

    private void requestRender(int idx) {
        if (whiteboard || !docOpen) return;
        int vw = ink.getWidth(), vh = ink.getHeight();
        if (vw <= 0 || vh <= 0) { ink.post(() -> { if (idx == pageIndex) requestRender(idx); }); return; }
        if (vw != cacheW || vh != cacheH) { cache.clear(); cacheW = vw; cacheH = vh; }
        if (cache.containsKey(idx)) return;
        float a = aspectOf(idx);
        int bw, bh;
        if ((float) vw / vh > a) { bh = vh; bw = Math.round(vh * a); } else { bw = vw; bh = Math.round(vw / a); }
        final int fw = Math.max(1, bw), fh = Math.max(1, bh);
        final int myGen = gen;
        cache.put(idx, null); // चल रहा है
        exec.execute(() -> {
            Bitmap bmp = null;
            try {
                if (renderer != null && idx < renderer.getPageCount()) bmp = renderPage(idx, fw, fh);
            } catch (Throwable t) { t.printStackTrace(); }
            final Bitmap result = bmp;
            ui.post(() -> {
                if (myGen != gen) return;
                if (result == null) { cache.remove(idx); return; }
                cache.put(idx, result);
                if (idx == pageIndex) ink.setBitmap(result);
            });
        });
    }

    /** exec थ्रेड पर ही चलाएँ */
    private Bitmap renderPage(int idx, int w, int h) {
        PdfRenderer.Page p = renderer.openPage(idx);
        Bitmap b = Bitmap.createBitmap(w, h, Bitmap.Config.ARGB_8888);
        b.eraseColor(Color.WHITE);
        p.render(b, null, null, PdfRenderer.Page.RENDER_MODE_FOR_DISPLAY);
        p.close();
        return b;
    }

    private void nextPage() {
        if (!docOpen) return;
        saveSoon();
        if (pageIndex < pageCount - 1) {
            pageIndex++;
            showPage();
        } else if (whiteboard) {
            pageCount++;
            store.boardPages = pageCount;
            pageIndex++;
            showPage();
            saveSoon();
            toast("नया सफ़ेद पन्ना जुड़ा");
        } else {
            toast("यह आख़िरी स्लाइड है");
        }
    }

    private void prevPage() {
        if (!docOpen) return;
        if (pageIndex > 0) {
            saveSoon();
            pageIndex--;
            showPage();
        } else toast("यह पहली स्लाइड है");
    }

    private void goTo(int i) {
        if (!docOpen) return;
        if (i < 0 || i >= pageCount) { toast("1 से " + pageCount + " के बीच नंबर लिखें"); return; }
        saveSoon();
        pageIndex = i;
        showPage();
    }

    private void askGoTo() {
        if (!docOpen) return;
        EditText et = new EditText(this);
        et.setInputType(InputType.TYPE_CLASS_NUMBER);
        et.setHint("1 से " + pageCount);
        new AlertDialog.Builder(this)
                .setTitle("किस स्लाइड पर जाएँ?")
                .setView(et)
                .setPositiveButton("जाओ", (d, w) -> {
                    try { goTo(Integer.parseInt(et.getText().toString().trim()) - 1); } catch (Exception ignored) { }
                })
                .setNegativeButton("रहने दो", null)
                .show();
    }

    private void updatePageLabel() {
        String s = docOpen ? (pageIndex + 1) + "/" + pageCount : "0/0";
        pageLabel.setText(s);
        miniPage.setText(s);
    }

    // ---------- नोट्स ----------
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
        final String key = docKey;
        final ContentResolver cr = getContentResolver();
        exec.execute(() -> {
            try {
                InputStream in = cr.openInputStream(u);
                if (in == null) throw new Exception("फ़ाइल नहीं खुली");
                List<String> list = NotesParser.parse(NotesParser.readBytes(in));
                int filled = 0;
                for (String s : list) if (s != null && s.trim().length() > 0) filled++;
                final int ff = filled;
                ui.post(() -> {
                    if (key == null || !key.equals(docKey)) return;
                    notes = list;
                    saveNotes(key, list);
                    showNotes();
                    setNotesVisible(true);
                    String msg = ff + " स्लाइड के नोट्स मिले";
                    if (list.size() != pageCount) msg += " (PPTX में " + list.size() + " स्लाइड, PDF में " + pageCount + " पेज)";
                    toast(msg);
                });
            } catch (Throwable t) {
                ui.post(() -> toast("नोट्स नहीं निकले: " + t.getMessage()));
            }
        });
    }

    private void showNotes() {
        if (!docOpen) { notesText.setText(""); return; }
        String t = pageIndex < notes.size() ? notes.get(pageIndex) : null;
        if (t == null || t.trim().isEmpty()) {
            if (notes.isEmpty() && !whiteboard)
                notesText.setText("इस फ़ाइल के नोट्स अभी नहीं जुड़े।\n📂 फ़ाइल → 'स्लाइड के नोट्स लाओ' में अपनी PPTX चुनें, उसके Speaker Notes यहाँ हर स्लाइड के नीचे दिखेंगे।");
            else notesText.setText(whiteboard ? "सफ़ेद बोर्ड के साथ नोट्स नहीं होते।" : "इस स्लाइड के लिए कोई नोट नहीं है।");
        } else {
            notesText.setText(t.trim());
        }
        notesScroll.scrollTo(0, 0);
    }

    private void setNotesVisible(boolean v) {
        notesVisible = v;
        prefs.edit().putBoolean("notesVisible", v).apply();
        if (!fullscreen) notesPanel.setVisibility(v ? View.VISIBLE : View.GONE);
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
    }

    // ---------- औज़ार ----------
    private void selectTool(int t) {
        ink.setTool(t);
        prefs.edit().putInt("tool", t).apply();
        refreshButtons();
    }

    private void applyWidths() {
        float d = getResources().getDisplayMetrics().density;
        ink.setPenPx(penWidth * d * 0.8f);
        ink.setHlPx(hlWidth * d * 3.2f);
    }

    private void updateWidthLabel() {
        int t = ink.getTool();
        int v = t == InkView.TOOL_HL ? hlWidth : penWidth;
        widthLabel.setText("मोटाई " + v);
        widthBar.setProgress(v);
        widthBar.setEnabled(t != InkView.TOOL_ERASER);
    }

    private void buildSwatches(LinearLayout row, int[] colors, int sizeDp) {
        for (int c : colors) {
            View v = new View(this);
            LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(dp(sizeDp), dp(sizeDp));
            lp.setMargins(dp(4), 0, dp(4), 0);
            v.setLayoutParams(lp);
            v.setTag(c);
            v.setOnClickListener(x -> {
                if (ink.getTool() == InkView.TOOL_ERASER) ink.setTool(InkView.TOOL_PEN);
                ink.setColorForTool(c);
                prefs.edit().putInt("tool", ink.getTool()).putInt("penColor", ink.getPenColor())
                        .putInt("hlColor", ink.getHlColor()).apply();
                refreshButtons();
            });
            row.addView(v);
            swatches.add(v);
        }
    }

    private void refreshButtons() {
        int t = ink.getTool();
        int sel = 0xFFFFB300, none = Color.TRANSPARENT;
        btnPen.setBackgroundColor(t == InkView.TOOL_PEN ? sel : none);
        btnHl.setBackgroundColor(t == InkView.TOOL_HL ? sel : none);
        btnEraser.setBackgroundColor(t == InkView.TOOL_ERASER ? sel : none);
        miniPen.setBackgroundColor(t == InkView.TOOL_PEN ? sel : none);
        miniHl.setBackgroundColor(t == InkView.TOOL_HL ? sel : none);
        miniEraser.setBackgroundColor(t == InkView.TOOL_ERASER ? sel : none);
        int active = t == InkView.TOOL_HL ? ink.getHlColor() : (t == InkView.TOOL_PEN ? ink.getPenColor() : 0);
        for (View v : swatches) {
            int c = (Integer) v.getTag();
            GradientDrawable g = new GradientDrawable();
            g.setShape(GradientDrawable.OVAL);
            g.setColor(c);
            boolean on = t != InkView.TOOL_ERASER && c == active;
            g.setStroke(dp(on ? 4 : 1), on ? 0xFFFFB300 : 0xFF9E9E9E);
            v.setBackground(g);
        }
        btnStylus.setText(stylusOnly ? "✋ सिर्फ़ स्टाइलस: चालू" : "✋ सिर्फ़ स्टाइलस: बंद");
        btnStylus.setBackgroundColor(stylusOnly ? 0xFF2E7D32 : none);
        btnPressure.setText(pressureOn ? "दबाव: चालू" : "दबाव: बंद");
        btnNotes.setBackgroundColor(notesVisible ? 0xFF5D4037 : none);
        updateWidthLabel();
    }

    // ---------- फ़ुल स्क्रीन ----------
    private void setFullscreen(boolean on) {
        fullscreen = on;
        topBar.setVisibility(on ? View.GONE : View.VISIBLE);
        notesPanel.setVisibility(!on && notesVisible ? View.VISIBLE : View.GONE);
        miniBar.setVisibility(on ? View.VISIBLE : View.GONE);
        if (Build.VERSION.SDK_INT >= 30) {
            WindowInsetsController c = getWindow().getInsetsController();
            if (c != null) {
                if (on) {
                    c.hide(WindowInsets.Type.systemBars());
                    c.setSystemBarsBehavior(WindowInsetsController.BEHAVIOR_SHOW_TRANSIENT_BARS_BY_SWIPE);
                } else {
                    c.show(WindowInsets.Type.systemBars());
                }
            }
        } else {
            View d = getWindow().getDecorView();
            d.setSystemUiVisibility(on ? (View.SYSTEM_UI_FLAG_IMMERSIVE_STICKY | View.SYSTEM_UI_FLAG_FULLSCREEN
                    | View.SYSTEM_UI_FLAG_HIDE_NAVIGATION | View.SYSTEM_UI_FLAG_LAYOUT_STABLE) : 0);
        }
        if (on) toast(stylusOnly ? "उँगली से एक बार छूकर नीचे की पट्टी छुपा/दिखा सकते हैं" : "नीचे की पट्टी से स्लाइड बदलें, ⛶ बाहर से वापस आएँ");
    }

    @Override
    public void onBackPressed() {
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
                nextPage();
                return true;
            case KeyEvent.KEYCODE_PAGE_UP:
            case KeyEvent.KEYCODE_DPAD_LEFT:
            case KeyEvent.KEYCODE_DPAD_UP:
            case KeyEvent.KEYCODE_MEDIA_PREVIOUS:
                prevPage();
                return true;
        }
        return super.onKeyDown(code, e);
    }

    // ---------- मेन्यू ----------
    private void showMenu(View anchor) {
        PopupMenu pm = new PopupMenu(this, anchor);
        Menu m = pm.getMenu();
        m.add(0, 1, 1, "📄 PDF खोलो");
        m.add(0, 2, 2, "⬜ सफ़ेद बोर्ड (खाली पन्ने)");
        m.add(0, 3, 3, "📝 स्लाइड के नोट्स लाओ (PPTX / TXT)");
        m.add(0, 4, 4, "🔢 स्लाइड नंबर पर जाओ");
        m.add(0, 5, 5, "⬇️ लिखावट के साथ PDF सेव करो");
        m.add(0, 6, 6, "🧹 इस फ़ाइल की सारी लिखावट मिटाओ");
        m.add(0, 7, 7, "❓ इस्तेमाल का तरीका");
        pm.setOnMenuItemClickListener(item -> {
            switch (item.getItemId()) {
                case 1: pickPdf(); break;
                case 2: openWhiteboard(); break;
                case 3: pickNotes(); break;
                case 4: askGoTo(); break;
                case 5: pickExport(); break;
                case 6: askClearAll(); break;
                case 7: showHelp(); break;
            }
            return true;
        });
        pm.show();
    }

    private void askClearAll() {
        if (!docOpen) return;
        new AlertDialog.Builder(this)
                .setTitle("सारी लिखावट मिटाएँ?")
                .setMessage("'" + docName + "' के सभी पेज की लिखावट हट जाएगी। हर पेज पर ↶ वापस से एक-एक करके लौटा सकते हैं, जब तक ऐप बंद न हो।")
                .setPositiveButton("हाँ, मिटाओ", (d, w) -> {
                    for (int i = 0; i < pageCount; i++) store.get(i).clear();
                    ink.refreshInk();
                    saveNow();
                    toast("सारी लिखावट मिट गई");
                })
                .setNegativeButton("नहीं", null)
                .show();
    }

    private void showHelp() {
        String msg = "1. 📂 फ़ाइल → PDF खोलो से अपनी स्लाइड की PDF चुनें (Google Slides/PowerPoint से PDF बनाकर रखें)।\n\n"
                + "2. नोट्स के लिए 📂 फ़ाइल → 'स्लाइड के नोट्स लाओ' में उसी की PPTX चुनें। हर स्लाइड के नीचे उसके नोट्स दिखेंगे।\n\n"
                + "3. ✏️ पेन, 🖍️ हाइलाइटर, 🧽 रबर, रंग और मोटाई ऊपर की पट्टी में हैं। स्टाइलस का बटन दबाकर लिखने पर भी रबर चलता है।\n\n"
                + "4. '✋ सिर्फ़ स्टाइलस' चालू करने पर हथेली या उँगली से निशान नहीं बनेंगे। तब उँगली से बाएँ/दाएँ सरकाकर स्लाइड बदलें।\n\n"
                + "5. ⛶ फ़ुल स्क्रीन में पढ़ाते समय नीचे छोटी पट्टी रहती है। ⛶ बाहर या Back से वापस आएँ।\n\n"
                + "6. लिखावट हर पेज पर अपने-आप सेव होती है। अगली बार वही फ़ाइल खोलेंगे तो लिखा हुआ मिलेगा।\n\n"
                + "7. ⬇️ 'लिखावट के साथ PDF सेव करो' से पूरी क्लास की लिखी हुई PDF बच्चों को भेज सकते हैं।\n\n"
                + "8. ब्लूटूथ क्लिकर या कीबोर्ड के Page Up/Down और तीर वाले बटन से भी स्लाइड बदलती है।";
        new AlertDialog.Builder(this).setTitle("इस्तेमाल का तरीका").setMessage(msg).setPositiveButton("ठीक है", null).show();
    }

    // ---------- एक्सपोर्ट ----------
    private void exportPdf(Uri out) {
        if (!docOpen || store == null) return;
        final HashMap<Integer, ArrayList<Stroke>> snap = store.snapshot();
        final int n = pageCount;
        final boolean wb = whiteboard;
        final float[] pw = pageW, ph = pageH;
        final ContentResolver cr = getContentResolver();
        final AlertDialog dlg = new AlertDialog.Builder(this).setTitle("PDF बन रही है").setMessage("शुरू हो रहा है…")
                .setCancelable(false).create();
        dlg.show();
        exec.execute(() -> {
            PdfDocument doc = new PdfDocument();
            Paint p = new Paint(Paint.ANTI_ALIAS_FLAG);
            Paint fp = new Paint(Paint.FILTER_BITMAP_FLAG | Paint.ANTI_ALIAS_FLAG);
            Path path = new Path();
            try {
                for (int i = 0; i < n; i++) {
                    final int cur = i + 1;
                    ui.post(() -> dlg.setMessage("पेज " + cur + " / " + n));
                    int w = wb ? 960 : Math.max(1, Math.round(pw[i]));
                    int h = wb ? 540 : Math.max(1, Math.round(ph[i]));
                    float scale = Math.min(2.5f, 2200f / Math.max(w, h));
                    int bw = Math.max(1, Math.round(w * scale)), bh = Math.max(1, Math.round(h * scale));
                    Bitmap b;
                    if (!wb && renderer != null) {
                        PdfRenderer.Page pg = renderer.openPage(i);
                        b = Bitmap.createBitmap(bw, bh, Bitmap.Config.ARGB_8888);
                        b.eraseColor(Color.WHITE);
                        pg.render(b, null, null, PdfRenderer.Page.RENDER_MODE_FOR_PRINT);
                        pg.close();
                    } else {
                        b = Bitmap.createBitmap(bw, bh, Bitmap.Config.ARGB_8888);
                        b.eraseColor(Color.WHITE);
                    }
                    ArrayList<Stroke> list = snap.get(i);
                    if (list != null) {
                        Canvas c = new Canvas(b);
                        for (Stroke s : list) InkView.drawStroke(c, s, 0, 0, bw, bh, p, path);
                    }
                    PdfDocument.Page page = doc.startPage(new PdfDocument.PageInfo.Builder(w, h, i + 1).create());
                    page.getCanvas().drawBitmap(b, null, new Rect(0, 0, w, h), fp);
                    doc.finishPage(page);
                    b.recycle();
                }
                OutputStream os = cr.openOutputStream(out);
                if (os == null) throw new Exception("सेव की जगह नहीं खुली");
                doc.writeTo(os);
                os.close();
                doc.close();
                ui.post(() -> { dlg.dismiss(); toast("✅ लिखावट वाली PDF सेव हो गई"); });
            } catch (Throwable t) {
                try { doc.close(); } catch (Exception ignored) { }
                ui.post(() -> { dlg.dismiss(); toast("PDF सेव नहीं हुई: " + t.getMessage()); });
            }
        });
    }

    // ---------- सेव ----------
    private void saveSoon() {
        ui.removeCallbacks(saveRunnable);
        ui.postDelayed(saveRunnable, 1200);
    }

    private void saveNow() {
        if (store != null) store.save();
    }

    @Override
    protected void onPause() {
        super.onPause();
        ui.removeCallbacks(saveRunnable);
        saveNow();
        if (docKey != null) prefs.edit().putInt("page_" + docKey, pageIndex).apply();
    }

    @Override
    protected void onResume() {
        super.onResume();
        if (fullscreen) setFullscreen(true);
    }

    @Override
    protected void onDestroy() {
        super.onDestroy();
        exec.execute(() -> {
            try { if (renderer != null) renderer.close(); } catch (Exception ignored) { }
            try { if (pfd != null) pfd.close(); } catch (Exception ignored) { }
        });
        exec.shutdown();
    }

    // ---------- InkView.Listener ----------
    @Override public void onInkChanged() { saveSoon(); }

    @Override public void onSwipe(int dir) { if (dir > 0) nextPage(); else prevPage(); }

    @Override public void onFingerTap() {
        if (fullscreen) miniBar.setVisibility(miniBar.getVisibility() == View.VISIBLE ? View.GONE : View.VISIBLE);
    }

    @Override public void onViewResized() {
        if (!docOpen) return;
        cache.clear();
        gen++;
        showPage();
    }

    // ---------- छोटे काम ----------
    private int dp(int v) { return Math.round(v * getResources().getDisplayMetrics().density); }

    private Toast lastToast;
    private void toast(String s) {
        if (lastToast != null) lastToast.cancel();
        lastToast = Toast.makeText(this, s, Toast.LENGTH_SHORT);
        lastToast.show();
    }
}
