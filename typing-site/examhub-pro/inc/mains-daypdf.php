<?php
/* AHC Mains: "day PDF" of copies for the XL Copy Check app (21 Dec 2026).
 * Admin Panel → सभी कॉपियाँ → "दिन की PDF": every submitted copy in a time window, in upload (submit) order, one PDF.
 * Built on the server only and streamed to the admin as a download. Copies never leave the server any other way.
 * Page = landscape: [ narrow left strip (copy info, no ink) | student page | wide blank writing margin ], label strip on top.
 * A "%XLCC-INDEX <base64 json>" line near the file start tells the app and tools/split_checked.py where each copy
 * starts and where the examiner's part begins (split = fraction of width; everything right of it goes to the student). */
if (!defined('ABSPATH')) exit;

const EH_DPF_A4W = 595.28, EH_DPF_A4H = 841.89, EH_DPF_STRIP = 26.0;
const EH_DPF_LEFT = 110.0;   /* left info strip (pt) */
const EH_DPF_MARGIN = 200.0; /* blank writing margin right of the copy (pt) */

function eh_dpf_page_w() { return EH_DPF_LEFT + EH_DPF_A4W + EH_DPF_MARGIN; }
function eh_dpf_page_h() { return EH_DPF_A4H + EH_DPF_STRIP; }

/* plain ASCII for the built-in PDF font */
function eh_dpf_ascii($s) {
    $s = str_replace(["\u{2192}", '→', '–', '—', '·'], [' to ', ' to ', '-', '-', '-'], (string) $s);
    $a = function_exists('iconv') ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) : false;
    if ($a === false) $a = preg_replace('/[^\x20-\x7E]/', '', $s);
    $a = trim(preg_replace('/\s+/', ' ', preg_replace('/[^\x20-\x7E]/', '', $a)));
    return $a;
}
function eh_dpf_pdfstr($s) { return '(' . str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s) . ')'; }
function eh_dpf_fit($s, $max) { return strlen($s) > $max ? rtrim(substr($s, 0, $max - 2)) . '..' : $s; }

/* rows: submitted copies (copy/exam mode, with files) whose submit time is in [from, till], oldest first */
function eh_dpf_rows($from, $till) {
    global $wpdb; $t = eh_mns_table();
    $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE status = 'submitted' AND mode <> 'typing' AND submitted BETWEEN %d AND %d ORDER BY submitted ASC, id ASC", $from, $till), ARRAY_A) ?: [];
    return array_values(array_filter($rows, function ($r) { return (bool) eh_mns_files($r); }));
}

/* page list of a copy: sections in paper order (untagged first), upload order inside a section */
function eh_dpf_copy_files($r) {
    $o = [];
    foreach (eh_mns_files_by_sec($r) as $k => $list) foreach ($list as $i => $f) $o[] = ['i' => $i, 'f' => $f, 'sec' => $k];
    return $o;
}

/* one uploaded file -> list of JPEG pages [bytes, w, h] */
function eh_dpf_render($path, $isPdf) {
    $out = [];
    try {
        $im = new Imagick();
        if ($isPdf) $im->setResolution(130, 130);
        $im->readImage($path . ($isPdf ? '' : '[0]'));
        foreach ($im as $pg) {
            $p = $pg->getImage();
            if (!$isPdf && method_exists($p, 'autoOrient')) $p->autoOrient();
            $p->setImageBackgroundColor('white');
            if ($p->getImageAlphaChannel()) $p->setImageAlphaChannel(Imagick::ALPHACHANNEL_REMOVE);
            $p = $p->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
            if ($p->getImageColorspace() !== Imagick::COLORSPACE_SRGB) $p->transformImageColorspace(Imagick::COLORSPACE_SRGB);
            $w = $p->getImageWidth(); $h = $p->getImageHeight();
            $s = min(1, 1700 / max(1, $h), 1300 / max(1, $w));
            if ($s < 1) $p->resizeImage(max(1, (int) round($w * $s)), max(1, (int) round($h * $s)), Imagick::FILTER_LANCZOS, 1);
            $p->setImageType(Imagick::IMGTYPE_TRUECOLOR);
            $p->stripImage(); $p->setImageFormat('jpeg'); $p->setImageCompressionQuality(80);
            $p->setInterlaceScheme(Imagick::INTERLACE_NO);
            $out[] = [$p->getImageBlob(), $p->getImageWidth(), $p->getImageHeight()];
            $p->clear();
        }
        $im->clear();
    } catch (\Throwable $e) { return null; }
    return $out;
}

/* build the day PDF; returns ['path','copies','pages','skipped'=>[...]] or ['error'=>..] */
function eh_dpf_build($from, $till, $label = '') {
    if (!class_exists('Imagick')) return ['error' => 'Imagick नहीं है'];
    $dir = eh_mns_dir(); if ($dir === '') return ['error' => 'Storage not ready'];
    @set_time_limit(600); @ignore_user_abort(true);
    $rows = eh_dpf_rows($from, $till);
    if (!$rows) return ['error' => 'इस समय में कोई जमा कॉपी नहीं'];
    $sig = md5(wp_json_encode(array_map(function ($r) { return [$r['id'], $r['files'], $r['submitted']]; }, $rows)) . EH_DPF_LEFT . EH_DPF_MARGIN . 'v1');
    $path = $dir . '/daypdf-' . wp_date('Ymd-Hi', $till) . '-' . substr($sig, 0, 12) . '.pdf';
    foreach ((array) glob($dir . '/daypdf-*.pdf') as $old) if ($old !== $path && filemtime($old) < time() - 3 * DAY_IN_SECONDS) @unlink($old);
    $W = eh_dpf_page_w(); $H = eh_dpf_page_h(); $X0 = EH_DPF_LEFT; $XM = EH_DPF_LEFT + EH_DPF_A4W;
    $index = ['v' => 1, 'split' => round(EH_DPF_LEFT / $W, 5), 'top' => round(EH_DPF_STRIP / $H, 5), 'page_w' => round($W, 2), 'page_h' => round($H, 2),
              'from' => $from, 'till' => $till, 'copies' => []];
    $objs = []; $add = function ($b) use (&$objs) { $objs[] = $b; return count($objs) + 3; }; /* 1 catalog, 2 pages, 3 font */
    $pages = []; $skipped = []; $n = count($rows);
    foreach ($rows as $ci => $r) {
        $u = get_userdata((int) $r['uid']); $name = $u ? $u->display_name : ('user ' . (int) $r['uid']);
        $ts = eh_mns_test($r['test']); $tt = $ts['title'] ?? $r['test'];
        $code = 'C' . (int) $r['id'];
        $imgs = [];
        foreach (eh_dpf_copy_files($r) as $x) {
            $p = $dir . '/' . basename($x['f']['f']);
            $got = is_file($p) ? eh_dpf_render($p, strpos((string) $x['f']['t'], 'pdf') !== false) : null;
            if (!$got) { $skipped[] = $code . ' file ' . ($x['i'] + 1); continue; }
            foreach ($got as $g) $imgs[] = ['img' => $g, 'sec' => $x['sec']];
        }
        if (!$imgs) { $skipped[] = $code . ' (no readable page)'; continue; }
        $index['copies'][] = ['page' => count($pages), 'pages' => count($imgs), 'code' => $code, 'name' => $name, 'test' => $tt,
                              'id' => (int) $r['id'], 'submitted' => (int) $r['submitted']];
        $aName = eh_dpf_ascii($name) ?: ('User ' . (int) $r['uid']); $aTest = eh_dpf_ascii($tt) ?: $r['test'];
        $upAt = wp_date('d M, h:i A', (int) $r['submitted']);
        foreach ($imgs as $pi => $it) {
            [$jpg, $iw, $ih] = $it['img'];
            $img = $add("<< /Type /XObject /Subtype /Image /Width $iw /Height $ih /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($jpg) . " >>\nstream\n" . $jpg . "\nendstream");
            $s = min(EH_DPF_A4W / $iw, EH_DPF_A4H / $ih); $dw = $iw * $s; $dh = $ih * $s;
            $dx = $X0 + (EH_DPF_A4W - $dw) / 2; $dy = (EH_DPF_A4H - $dh) / 2;
            $sec = $it['sec'] !== '' ? 'Sec ' . eh_mns_sec_short($it['sec']) : 'Sec -';
            $top = eh_dpf_fit("$code  |  $aName  |  $aTest  |  $sec  |  Page " . ($pi + 1) . '/' . count($imgs) . '  |  Copy ' . ($ci + 1) . " of $n", 128);
            $left = [$code, eh_dpf_fit($aName, 20), eh_dpf_fit($aTest, 20), $sec, 'Page ' . ($pi + 1) . '/' . count($imgs), 'Copy ' . ($ci + 1) . "/$n", 'Up: ' . $upAt];
            $f = function ($v) { return number_format($v, 2, '.', ''); };
            $cs = "1 1 1 rg 0 0 {$f($W)} {$f($H)} re f\n"
                . "0.957 0.925 0.902 rg 0 0 {$f($X0)} {$f(EH_DPF_A4H)} re f\n"                      /* left strip */
                . "0.984 0.969 0.937 rg 0 {$f(EH_DPF_A4H)} {$f($W)} {$f(EH_DPF_STRIP)} re f\n"      /* top strip */
                . "q {$f($dw)} 0 0 {$f($dh)} {$f($dx)} {$f($dy)} cm /I Do Q\n"
                . "0.55 0.45 0.38 RG 0.8 w {$f($X0)} 0 m {$f($X0)} {$f($H)} l S\n"
                . "0.84 0.78 0.71 RG 0.6 w {$f($XM)} 0 m {$f($XM)} {$f(EH_DPF_A4H)} l S\n"
                . "0.84 0.78 0.71 RG 0.6 w 0 {$f(EH_DPF_A4H)} m {$f($W)} {$f(EH_DPF_A4H)} l S\n"
                . "BT /F1 10 Tf 0.18 0.15 0.13 rg {$f($X0 + 8)} {$f(EH_DPF_A4H + 9)} Td " . eh_dpf_pdfstr($top) . " Tj ET\n"
                . "BT /F1 8 Tf 0.59 0.24 0.16 rg 6 {$f(EH_DPF_A4H + 9)} Td (Copy info - no ink) Tj ET\n";
            $y = EH_DPF_A4H - 22;
            foreach ($left as $li => $t) { $cs .= "BT /F1 " . ($li === 0 ? 14 : 8.5) . " Tf 0.30 0.22 0.17 rg 8 {$f($y)} Td " . eh_dpf_pdfstr($t) . " Tj ET\n"; $y -= $li === 0 ? 20 : 13; }
            $c = $add('<< /Length ' . strlen($cs) . " >>\nstream\n" . $cs . "endstream");
            $pages[] = $add("<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$f($W)} {$f($H)}] /Resources << /Font << /F1 3 0 R >> /XObject << /I $img 0 R >> >> /Contents $c 0 R >>");
        }
    }
    if (!$pages) return ['error' => 'कोई पन्ना पढ़ा नहीं जा सका', 'skipped' => $skipped];
    $line = '%XLCC-INDEX ' . base64_encode(wp_json_encode($index, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $all = [1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [' . implode(' ', array_map(function ($p) { return "$p 0 R"; }, $pages)) . '] /Count ' . count($pages) . ' >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>'];
    foreach ($objs as $i => $b) $all[$i + 4] = $b;
    $info = count($all) + 1;
    $title = 'AHC Mains copies ' . ($label !== '' ? eh_dpf_ascii($label) : wp_date('d-m-Y H:i', $till));
    $all[$info] = '<< /Producer (XL Copy Check day PDF) /Title ' . eh_dpf_pdfstr($title) . ' >>';
    $tmp = $path . '.part'; $fh = @fopen($tmp, 'wb'); if (!$fh) return ['error' => 'Could not write'];
    $pos = 0; $w = function ($s) use ($fh, &$pos) { fwrite($fh, $s); $pos += strlen($s); };
    $w("%PDF-1.4\n%\xe2\xe3\xcf\xd3\n" . $line . "\n");
    $offs = [];
    foreach ($all as $id => $b) { $offs[$id] = $pos; $w("$id 0 obj\n$b\nendobj\n"); }
    $x = $pos; $cnt = count($all) + 1;
    $w("xref\n0 $cnt\n0000000000 65535 f \n");
    for ($i = 1; $i < $cnt; $i++) $w(sprintf("%010d 00000 n \n", $offs[$i]));
    $w("trailer\n<< /Size $cnt /Root 1 0 R /Info $info 0 R >>\nstartxref\n$x\n%%EOF\n");
    fclose($fh); @rename($tmp, $path);
    return ['path' => $path, 'copies' => count($index['copies']), 'pages' => count($pages), 'skipped' => $skipped, 'from' => $from, 'till' => $till];
}

/* time window from the form: date (Y-m-d), from/till (H:i), site time zone */
function eh_dpf_window($date, $from, $till) {
    $tz = wp_timezone();
    $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date) ? $date : wp_date('Y-m-d');
    $f = preg_match('/^\d{2}:\d{2}$/', (string) $from) ? $from : '00:00';
    $t = preg_match('/^\d{2}:\d{2}$/', (string) $till) ? $till : '23:59';
    try { $a = new DateTime("$d $f:00", $tz); $b = new DateTime("$d $t:59", $tz); } catch (\Throwable $e) { return null; }
    return [$a->getTimestamp(), $b->getTimestamp(), "$d $f-$t"];
}

/* download: admins only (manage_options) */
add_action('admin_post_eh_mns_daypdf', function () {
    if (!current_user_can('manage_options')) wp_die('No access', 403);
    check_admin_referer('eh_mns_daypdf');
    $win = eh_dpf_window($_GET['d'] ?? '', $_GET['f'] ?? '', $_GET['u'] ?? '');
    if (!$win) wp_die('तारीख/समय ठीक नहीं', 400);
    $res = eh_dpf_build($win[0], $win[1], $win[2]);
    if (!empty($res['error'])) wp_die(esc_html($res['error']) . (!empty($res['skipped']) ? '<br>' . esc_html(implode(', ', $res['skipped'])) : ''), 404);
    $name = 'AHC_Mains_Copies_' . wp_date('d-m-Y_Hi', $win[1]) . '.pdf';
    nocache_headers();
    header('Content-Type: application/pdf'); header('Content-Length: ' . filesize($res['path'])); header('X-Content-Type-Options: nosniff');
    header('X-XLCC-Copies: ' . (int) $res['copies']); header('X-XLCC-Pages: ' . (int) $res['pages']);
    header('Content-Disposition: attachment; filename="' . $name . '"');
    readfile($res['path']); exit;
});

/* the form shown on the Admin Panel copies tab */
function eh_dpf_form_html() {
    $w = eh_dpf_window(wp_date('Y-m-d'), '00:00', wp_date('H:i'));
    $today = $w ? count(eh_dpf_rows($w[0], $w[1])) : 0;
    ob_start(); ?>
    <form class="xla-dpf" method="get" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0 0 14px;padding:12px 14px;border:1px solid #e3d6c6;border-radius:12px;background:#fbf7ef;display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end">
      <input type="hidden" name="action" value="eh_mns_daypdf"><?php wp_nonce_field('eh_mns_daypdf', '_wpnonce', false); ?>
      <div style="flex:1 1 100%"><b>दिन की PDF · XL Copy Check</b><br><small class="xla-muted">चुने समय में जमा हुई सारी कॉपियाँ, जमा होने के क्रम में, एक PDF में। आज अब तक: <?php echo (int) $today; ?> कॉपियाँ।</small></div>
      <label><small>तारीख</small><br><input type="date" name="d" value="<?php echo esc_attr(wp_date('Y-m-d')); ?>"></label>
      <label><small>से</small><br><input type="time" name="f" value="00:00"></label>
      <label><small>तक</small><br><input type="time" name="u" value="<?php echo esc_attr(wp_date('H:i')); ?>"></label>
      <button type="submit" class="xla-btn" style="padding:9px 16px;border-radius:10px;border:0;background:#8a431f;color:#fff;font-weight:700;cursor:pointer">PDF डाउनलोड करें</button>
      <small class="xla-muted" style="flex:1 1 100%">बनने में आधा-एक मिनट लग सकता है। सिर्फ़ एडमिन के लिए।</small>
    </form>
    <?php return ob_get_clean();
}
