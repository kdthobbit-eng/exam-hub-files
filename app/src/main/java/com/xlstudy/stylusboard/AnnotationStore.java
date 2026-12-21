package com.xlstudy.stylusboard;

import org.json.JSONArray;
import org.json.JSONObject;

import java.io.ByteArrayOutputStream;
import java.io.File;
import java.io.FileInputStream;
import java.io.FileOutputStream;
import java.io.InputStream;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.Iterator;
import java.util.Map;

/** एक फ़ाइल (PDF या सफ़ेद बोर्ड) की हर पेज की लिखावट, फ़ोन में सेव */
public class AnnotationStore {
    private final File file;
    private final HashMap<Integer, PageState> pages = new HashMap<>();
    public int boardPages = 1;

    private AnnotationStore(File f) { file = f; }

    public static String readAll(InputStream in) throws Exception {
        ByteArrayOutputStream bo = new ByteArrayOutputStream();
        byte[] buf = new byte[16384];
        int r;
        while ((r = in.read(buf)) > 0) bo.write(buf, 0, r);
        in.close();
        return new String(bo.toByteArray(), StandardCharsets.UTF_8);
    }

    public static AnnotationStore load(File f) {
        AnnotationStore s = new AnnotationStore(f);
        if (!f.exists()) return s;
        try {
            JSONObject root = new JSONObject(readAll(new FileInputStream(f)));
            s.boardPages = Math.max(1, root.optInt("count", 1));
            JSONObject pg = root.optJSONObject("pages");
            if (pg != null) {
                Iterator<String> keys = pg.keys();
                while (keys.hasNext()) {
                    String k = keys.next();
                    JSONArray arr = pg.optJSONArray(k);
                    if (arr == null) continue;
                    PageState ps = new PageState();
                    for (int i = 0; i < arr.length(); i++) {
                        JSONObject o = arr.optJSONObject(i);
                        if (o != null) ps.strokes.add(Stroke.fromJson(o));
                    }
                    s.pages.put(Integer.parseInt(k), ps);
                }
            }
        } catch (Exception e) {
            e.printStackTrace();
        }
        return s;
    }

    public PageState get(int i) {
        PageState ps = pages.get(i);
        if (ps == null) {
            ps = new PageState();
            pages.put(i, ps);
        }
        return ps;
    }

    public HashMap<Integer, ArrayList<Stroke>> snapshot() {
        HashMap<Integer, ArrayList<Stroke>> m = new HashMap<>();
        for (Map.Entry<Integer, PageState> e : pages.entrySet()) {
            if (!e.getValue().strokes.isEmpty()) m.put(e.getKey(), new ArrayList<>(e.getValue().strokes));
        }
        return m;
    }

    public synchronized void save() {
        try {
            JSONObject root = new JSONObject();
            root.put("v", 1);
            root.put("count", boardPages);
            JSONObject pg = new JSONObject();
            for (Map.Entry<Integer, PageState> e : pages.entrySet()) {
                ArrayList<Stroke> list = e.getValue().strokes;
                if (list.isEmpty()) continue;
                JSONArray arr = new JSONArray();
                for (Stroke s : list) arr.put(s.toJson());
                pg.put(String.valueOf(e.getKey()), arr);
            }
            root.put("pages", pg);
            File dir = file.getParentFile();
            if (dir != null && !dir.exists()) dir.mkdirs();
            File tmp = new File(file.getPath() + ".tmp");
            FileOutputStream fo = new FileOutputStream(tmp);
            fo.write(root.toString().getBytes(StandardCharsets.UTF_8));
            fo.getFD().sync();
            fo.close();
            if (!tmp.renameTo(file)) {
                file.delete();
                tmp.renameTo(file);
            }
        } catch (Exception e) {
            e.printStackTrace();
        }
    }
}
