package com.xlstudy.stylusboard;

import java.util.ArrayDeque;
import java.util.ArrayList;

/** एक पेज की लिखावट और उसका वापस/आगे (undo/redo) इतिहास */
public class PageState {
    public ArrayList<Stroke> strokes = new ArrayList<>();
    private final ArrayDeque<ArrayList<Stroke>> undo = new ArrayDeque<>();
    private final ArrayDeque<ArrayList<Stroke>> redo = new ArrayDeque<>();

    public void checkpoint() {
        undo.push(new ArrayList<>(strokes));
        while (undo.size() > 150) undo.removeLast();
        redo.clear();
    }

    public boolean undo() {
        if (undo.isEmpty()) return false;
        redo.push(new ArrayList<>(strokes));
        strokes = undo.pop();
        return true;
    }

    public boolean redo() {
        if (redo.isEmpty()) return false;
        undo.push(new ArrayList<>(strokes));
        strokes = redo.pop();
        return true;
    }

    public boolean clear() {
        if (strokes.isEmpty()) return false;
        checkpoint();
        strokes = new ArrayList<>();
        return true;
    }
}
