package com.xlstudy.stylusboard;

import org.json.JSONArray;
import org.json.JSONObject;

/** एक लकीर। सारे बिंदु पेज के हिसाब से 0..1 में रखे जाते हैं, ताकि हर स्क्रीन पर सही दिखें। */
public class Stroke {
    public static final int PEN = 0;
    public static final int HIGHLIGHTER = 1;

    public final int type;
    public final int color;
    /** मोटाई, पेज की चौड़ाई के हिस्से के रूप में */
    public final float width;
    public float[] pts = new float[96];
    public int n = 0;
    public boolean pressured = false;

    public Stroke(int type, int color, float width) {
        this.type = type;
        this.color = color;
        this.width = width;
    }

    public void add(float x, float y, float p) {
        if ((n + 1) * 3 > pts.length) {
            float[] np = new float[pts.length * 2];
            System.arraycopy(pts, 0, np, 0, n * 3);
            pts = np;
        }
        pts[n * 3] = x;
        pts[n * 3 + 1] = y;
        pts[n * 3 + 2] = p;
        n++;
    }

    public float x(int i) { return pts[i * 3]; }
    public float y(int i) { return pts[i * 3 + 1]; }
    public float p(int i) { return pts[i * 3 + 2]; }

    public void finish() {
        pressured = false;
        if (type != PEN) return;
        for (int i = 0; i < n; i++) {
            if (Math.abs(p(i) - 1f) > 0.02f) { pressured = true; break; }
        }
    }

    private static double r4(float v) { return Math.round(v * 10000.0) / 10000.0; }

    public JSONObject toJson() {
        JSONObject o = new JSONObject();
        try {
            o.put("t", type);
            o.put("c", color);
            o.put("w", (double) width);
            JSONArray a = new JSONArray();
            for (int i = 0; i < n * 3; i++) a.put(r4(pts[i]));
            o.put("p", a);
        } catch (Exception ignored) { }
        return o;
    }

    public static Stroke fromJson(JSONObject o) {
        Stroke s = new Stroke(o.optInt("t", PEN), o.optInt("c", 0xFF000000), (float) o.optDouble("w", 0.003));
        JSONArray a = o.optJSONArray("p");
        if (a != null) {
            for (int i = 0; i + 2 < a.length(); i += 3) {
                s.add((float) a.optDouble(i), (float) a.optDouble(i + 1), (float) a.optDouble(i + 2, 1.0));
            }
        }
        s.finish();
        return s;
    }
}
