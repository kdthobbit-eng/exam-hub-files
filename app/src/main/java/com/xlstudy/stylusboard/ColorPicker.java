package com.xlstudy.stylusboard;

import android.app.AlertDialog;
import android.content.Context;
import android.graphics.Color;
import android.graphics.drawable.GradientDrawable;
import android.view.View;
import android.widget.GridLayout;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.SeekBar;
import android.widget.TextView;

/** पूरा रंग चुनने वाला डिब्बा: बने-बनाए रंग + अपना रंग */
public class ColorPicker {
    public interface Cb { void picked(int color); }

    public static int[] presets() {
        int[] base = {
                0xFF000000, 0xFF424242, 0xFF757575, 0xFFBDBDBD, 0xFFFFFFFF, 0xFF3E2723, 0xFF795548, 0xFFD7CCC8,
                0xFFB71C1C, 0xFFE53935, 0xFFFF5252, 0xFFFF8A80, 0xFF880E4F, 0xFFD81B60, 0xFFFF4081, 0xFFF8BBD0,
                0xFF4A148C, 0xFF8E24AA, 0xFFAB47BC, 0xFFE1BEE7, 0xFF1A237E, 0xFF3949AB, 0xFF1E5EFF, 0xFF82B1FF,
                0xFF01579B, 0xFF039BE5, 0xFF00B0FF, 0xFF80D8FF, 0xFF004D40, 0xFF00897B, 0xFF1DE9B6, 0xFFA7FFEB,
                0xFF1B5E20, 0xFF2E9E44, 0xFF00E676, 0xFFB9F6CA, 0xFF827717, 0xFFC0CA33, 0xFFC6FF00, 0xFFF4FF81,
                0xFFF57F17, 0xFFFDD835, 0xFFFFEB3B, 0xFFFFFF8D, 0xFFE65100, 0xFFFF8F00, 0xFFFFAB40, 0xFFFFD180
        };
        return base;
    }

    private static int dp(Context c, int v) { return Math.round(v * c.getResources().getDisplayMetrics().density); }

    public static void show(Context c, int current, Cb cb) {
        LinearLayout box = new LinearLayout(c);
        box.setOrientation(LinearLayout.VERTICAL);
        box.setPadding(dp(c, 16), dp(c, 8), dp(c, 16), dp(c, 8));

        GridLayout grid = new GridLayout(c);
        grid.setColumnCount(8);
        final AlertDialog[] holder = new AlertDialog[1];
        for (int col : presets()) {
            View v = new View(c);
            GridLayout.LayoutParams lp = new GridLayout.LayoutParams();
            lp.width = dp(c, 44); lp.height = dp(c, 44);
            lp.setMargins(dp(c, 4), dp(c, 4), dp(c, 4), dp(c, 4));
            v.setLayoutParams(lp);
            GradientDrawable g = new GradientDrawable();
            g.setShape(GradientDrawable.OVAL);
            g.setColor(col);
            g.setStroke(dp(c, col == current ? 4 : 1), col == current ? 0xFFFFB300 : 0xFF9E9E9E);
            v.setBackground(g);
            v.setOnClickListener(x -> { cb.picked(col); if (holder[0] != null) holder[0].dismiss(); });
            grid.addView(v);
        }
        box.addView(grid);

        TextView t = new TextView(c);
        t.setText("Custom colour (Hue, Saturation, Brightness):");
        t.setTextSize(16);
        t.setPadding(0, dp(c, 14), 0, dp(c, 4));
        box.addView(t);

        float[] hsv = new float[3];
        Color.colorToHSV(current, hsv);
        final View preview = new View(c);
        preview.setLayoutParams(new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, dp(c, 40)));
        preview.setBackgroundColor(current);
        SeekBar hue = bar(c, 360, Math.round(hsv[0]));
        SeekBar sat = bar(c, 100, Math.round(hsv[1] * 100));
        SeekBar val = bar(c, 100, Math.round(hsv[2] * 100));
        final int[] custom = {current};
        SeekBar.OnSeekBarChangeListener l = new SeekBar.OnSeekBarChangeListener() {
            @Override public void onProgressChanged(SeekBar s, int p, boolean u) {
                custom[0] = Color.HSVToColor(new float[]{hue.getProgress(), sat.getProgress() / 100f, val.getProgress() / 100f});
                preview.setBackgroundColor(custom[0]);
            }
            @Override public void onStartTrackingTouch(SeekBar s) { }
            @Override public void onStopTrackingTouch(SeekBar s) { }
        };
        hue.setOnSeekBarChangeListener(l);
        sat.setOnSeekBarChangeListener(l);
        val.setOnSeekBarChangeListener(l);
        box.addView(hue);
        box.addView(sat);
        box.addView(val);
        box.addView(preview);

        ScrollView sv = new ScrollView(c);
        sv.addView(box);
        holder[0] = new AlertDialog.Builder(c)
                .setTitle("🎨 Choose Colour")
                .setView(sv)
                .setPositiveButton("Use Custom Colour", (d, w) -> cb.picked(custom[0]))
                .setNegativeButton("Cancel", null)
                .create();
        holder[0].show();
    }

    private static SeekBar bar(Context c, int max, int v) {
        SeekBar s = new SeekBar(c);
        s.setMax(max);
        s.setProgress(v);
        s.setPadding(dp(c, 8), dp(c, 10), dp(c, 8), dp(c, 10));
        return s;
    }
}
