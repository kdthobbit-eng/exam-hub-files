package com.xlstudy.stylusboard;

import java.io.ByteArrayOutputStream;
import java.io.File;
import java.io.FileInputStream;
import java.io.FileOutputStream;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.HashSet;
import java.util.regex.Matcher;
import java.util.regex.Pattern;
import java.util.zip.ZipEntry;
import java.util.zip.ZipInputStream;
import java.util.zip.ZipOutputStream;

/** कुछ PPTX (जैसे वेब से बनी) में [Content_Types].xml ऐसी फ़ाइलें गिनाती है जो अंदर नहीं होतीं; उन्हें हटाता है */
public class PptCleaner {
    public static void clean(File src, File out) throws Exception {
        ArrayList<String> names = new ArrayList<>();
        ArrayList<byte[]> datas = new ArrayList<>();
        ZipInputStream zin = new ZipInputStream(new FileInputStream(src));
        ZipEntry ze;
        byte[] buf = new byte[65536];
        while ((ze = zin.getNextEntry()) != null) {
            if (ze.isDirectory()) continue;
            ByteArrayOutputStream bo = new ByteArrayOutputStream();
            int r;
            while ((r = zin.read(buf)) > 0) bo.write(buf, 0, r);
            names.add(ze.getName());
            datas.add(bo.toByteArray());
        }
        zin.close();
        HashSet<String> set = new HashSet<>(names);
        File tmp = new File(out.getPath() + ".part");
        ZipOutputStream zo = new ZipOutputStream(new FileOutputStream(tmp));
        for (int i = 0; i < names.size(); i++) {
            String n = names.get(i);
            byte[] d = datas.get(i);
            if (n.equals("[Content_Types].xml")) {
                String ct = new String(d, StandardCharsets.UTF_8);
                Matcher m = Pattern.compile("<Override\\s+PartName=\"/([^\"]+)\"[^>]*/>").matcher(ct);
                StringBuffer sb = new StringBuffer();
                while (m.find()) m.appendReplacement(sb, set.contains(m.group(1)) ? Matcher.quoteReplacement(m.group(0)) : "");
                m.appendTail(sb);
                d = sb.toString().getBytes(StandardCharsets.UTF_8);
            }
            zo.putNextEntry(new ZipEntry(n));
            zo.write(d);
            zo.closeEntry();
        }
        zo.close();
        if (out.exists()) out.delete();
        if (!tmp.renameTo(out)) throw new Exception("फ़ाइल तैयार नहीं हुई");
    }
}
