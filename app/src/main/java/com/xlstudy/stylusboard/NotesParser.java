package com.xlstudy.stylusboard;

import android.util.Xml;

import org.xmlpull.v1.XmlPullParser;

import java.io.ByteArrayInputStream;
import java.io.ByteArrayOutputStream;
import java.io.InputStream;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.TreeMap;
import java.util.regex.Matcher;
import java.util.regex.Pattern;
import java.util.zip.ZipEntry;
import java.util.zip.ZipInputStream;

/** PPTX के Speaker Notes या TXT फ़ाइल से हर स्लाइड के नोट्स निकालता है */
public class NotesParser {
    private static final String NS_A = "http://schemas.openxmlformats.org/drawingml/2006/main";
    private static final String NS_P = "http://schemas.openxmlformats.org/presentationml/2006/main";
    private static final String NS_R = "http://schemas.openxmlformats.org/officeDocument/2006/relationships";

    public static List<String> parse(byte[] data) throws Exception {
        if (data.length > 2 && data[0] == 'P' && data[1] == 'K') return parsePptx(data);
        return parseText(new String(data, StandardCharsets.UTF_8));
    }

    public static byte[] readBytes(InputStream in) throws Exception {
        ByteArrayOutputStream bo = new ByteArrayOutputStream();
        byte[] buf = new byte[32768];
        int r;
        while ((r = in.read(buf)) > 0) bo.write(buf, 0, r);
        in.close();
        return bo.toByteArray();
    }

    // ---------- TXT ----------
    /** "स्लाइड 3:" / "Slide 3" / "पेज 3" जैसे शीर्षक, नहीं तो --- से अलग किए हिस्से */
    public static List<String> parseText(String text) {
        text = text.replace("\r\n", "\n").replace('\r', '\n');
        if (text.startsWith("\uFEFF")) text = text.substring(1);
        Pattern head = Pattern.compile("^\\s*(?:स्लाइड|slide|पेज|पृष्ठ|page)\\s*(?:नं\\.?|no\\.?|#)?\\s*(\\d+)\\s*[:.\\-–)]?\\s*(.*)$",
                Pattern.CASE_INSENSITIVE | Pattern.UNICODE_CASE);
        String[] lines = text.split("\n", -1);
        TreeMap<Integer, StringBuilder> map = new TreeMap<>();
        StringBuilder cur = null;
        boolean anyHead = false;
        for (String line : lines) {
            Matcher m = head.matcher(line);
            if (m.matches()) {
                anyHead = true;
                int no = Integer.parseInt(m.group(1));
                cur = map.get(no);
                if (cur == null) { cur = new StringBuilder(); map.put(no, cur); }
                String rest = m.group(2);
                if (rest != null && rest.trim().length() > 0) cur.append(rest.trim()).append('\n');
            } else if (cur != null) {
                cur.append(line).append('\n');
            }
        }
        ArrayList<String> out = new ArrayList<>();
        if (anyHead) {
            int max = map.lastKey();
            for (int i = 1; i <= max; i++) {
                StringBuilder sb = map.get(i);
                out.add(sb == null ? "" : sb.toString().trim());
            }
            return out;
        }
        for (String part : text.split("\n\\s*-{3,}\\s*\n")) out.add(part.trim());
        return out;
    }

    // ---------- PPTX ----------
    private static List<String> parsePptx(byte[] data) throws Exception {
        HashMap<String, byte[]> files = new HashMap<>();
        ZipInputStream zin = new ZipInputStream(new ByteArrayInputStream(data));
        ZipEntry ze;
        while ((ze = zin.getNextEntry()) != null) {
            String n = ze.getName();
            if (n.equals("ppt/presentation.xml") || n.equals("ppt/_rels/presentation.xml.rels")
                    || (n.startsWith("ppt/slides/_rels/") && n.endsWith(".rels"))
                    || (n.startsWith("ppt/notesSlides/") && n.endsWith(".xml"))) {
                ByteArrayOutputStream bo = new ByteArrayOutputStream();
                byte[] buf = new byte[16384];
                int r;
                while ((r = zin.read(buf)) > 0) bo.write(buf, 0, r);
                files.put(n, bo.toByteArray());
            }
        }
        zin.close();
        byte[] pres = files.get("ppt/presentation.xml");
        if (pres == null) throw new Exception("यह PPTX फ़ाइल नहीं लगती");
        HashMap<String, String[]> presRels = rels(files.get("ppt/_rels/presentation.xml.rels"));
        ArrayList<String> order = new ArrayList<>();
        XmlPullParser xp = parser(pres);
        for (int ev = xp.getEventType(); ev != XmlPullParser.END_DOCUMENT; ev = xp.next()) {
            if (ev == XmlPullParser.START_TAG && "sldId".equals(xp.getName())) {
                String rid = xp.getAttributeValue(NS_R, "id");
                String[] rel = rid == null ? null : presRels.get(rid);
                if (rel != null) order.add(norm("ppt/presentation.xml", rel[1]));
            }
        }
        ArrayList<String> out = new ArrayList<>();
        for (String slide : order) {
            String note = "";
            String fname = slide.substring(slide.lastIndexOf('/') + 1);
            String relPath = slide.substring(0, slide.lastIndexOf('/')) + "/_rels/" + fname + ".rels";
            HashMap<String, String[]> sr = rels(files.get(relPath));
            for (String[] r : sr.values()) {
                if (r[0] != null && r[0].endsWith("/notesSlide")) {
                    byte[] nb = files.get(norm(slide, r[1]));
                    if (nb != null) note = notesText(nb);
                }
            }
            out.add(note);
        }
        return out;
    }

    private static XmlPullParser parser(byte[] b) throws Exception {
        XmlPullParser xp = Xml.newPullParser();
        xp.setFeature(XmlPullParser.FEATURE_PROCESS_NAMESPACES, true);
        xp.setInput(new ByteArrayInputStream(b), "UTF-8");
        return xp;
    }

    /** Id -> {Type, Target} */
    private static HashMap<String, String[]> rels(byte[] b) throws Exception {
        HashMap<String, String[]> m = new HashMap<>();
        if (b == null) return m;
        XmlPullParser xp = parser(b);
        for (int ev = xp.getEventType(); ev != XmlPullParser.END_DOCUMENT; ev = xp.next()) {
            if (ev == XmlPullParser.START_TAG && "Relationship".equals(xp.getName())) {
                m.put(xp.getAttributeValue(null, "Id"),
                        new String[]{xp.getAttributeValue(null, "Type"), xp.getAttributeValue(null, "Target")});
            }
        }
        return m;
    }

    private static String norm(String base, String target) {
        if (target.startsWith("/")) return target.substring(1);
        String dir = base.substring(0, base.lastIndexOf('/'));
        ArrayList<String> st = new ArrayList<>();
        for (String p : (dir + "/" + target).split("/")) {
            if (p.equals("..")) { if (!st.isEmpty()) st.remove(st.size() - 1); }
            else if (!p.isEmpty() && !p.equals(".")) st.add(p);
        }
        return String.join("/", st);
    }

    private static String notesText(byte[] b) throws Exception {
        XmlPullParser xp = parser(b);
        StringBuilder all = new StringBuilder();
        StringBuilder sp = null;
        boolean body = false;
        boolean inT = false;
        for (int ev = xp.getEventType(); ev != XmlPullParser.END_DOCUMENT; ev = xp.next()) {
            if (ev == XmlPullParser.START_TAG) {
                String n = xp.getName(), ns = xp.getNamespace();
                if ("sp".equals(n) && NS_P.equals(ns)) { sp = new StringBuilder(); body = false; }
                else if ("ph".equals(n) && NS_P.equals(ns)) { body = "body".equals(xp.getAttributeValue(null, "type")); }
                else if ("t".equals(n) && NS_A.equals(ns)) inT = true;
                else if ("br".equals(n) && NS_A.equals(ns) && sp != null) sp.append('\n');
            } else if (ev == XmlPullParser.TEXT) {
                if (inT && sp != null) sp.append(xp.getText());
            } else if (ev == XmlPullParser.END_TAG) {
                String n = xp.getName(), ns = xp.getNamespace();
                if ("t".equals(n) && NS_A.equals(ns)) inT = false;
                else if ("p".equals(n) && NS_A.equals(ns) && sp != null) sp.append('\n');
                else if ("sp".equals(n) && NS_P.equals(ns)) {
                    if (body && sp != null) all.append(sp);
                    sp = null; body = false;
                }
            }
        }
        return all.toString().trim();
    }
}
