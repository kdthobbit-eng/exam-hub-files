<?php
/* AHC Mains learning guides (/ahc-mains/learn/ and /ahc-mains/learn/<slug>/), owner's ask of 16 Dec 2026:
 * "1 poora rule bna do har cheez ka... learn precis translation kaise karna h... page ko poora english me".
 * Text lives in data/learn/<slug>.html (each <h2 id> becomes a contents link). Shown only where the Mains section is visible. */
if (!defined('ABSPATH')) exit;

/* one entry per section of the paper; used by the guides, the test library tabs and sectional tests */
function eh_mns_secmeta() {
    return [
        'A'  => ['slug' => 'essay', 'label' => 'Essay', 'long' => 'Essay Writing in English', 'marks' => 30, 'min' => 25, 'grace' => 10, 'ic' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>'],
        'B'  => ['slug' => 'precis', 'label' => 'Précis', 'long' => 'Précis Writing in English', 'marks' => 30, 'min' => 25, 'grace' => 10, 'ic' => '<path d="M5 6h14M5 10h14M5 14h9M5 18h6"/>'],
        'C1' => ['slug' => 'english-to-hindi', 'label' => 'English → Hindi', 'long' => 'Translation: English to Hindi', 'marks' => 25, 'min' => 20, 'grace' => 10, 'ic' => '<path d="M4 5h8M8 3v2M6 5c0 4 3 7 6 8M11 5c-1 4-4 7-7 8"/><path d="m13 21 4-10 4 10M14.5 18h5"/>'],
        'C2' => ['slug' => 'hindi-to-english', 'label' => 'Hindi → English', 'long' => 'Translation: Hindi to English', 'marks' => 25, 'min' => 20, 'grace' => 10, 'ic' => '<path d="m3 13 4-10 4 10M4.5 10h5"/><path d="M13 15h8M17 13v2M15 15c0 4 3 5 6 6M20 15c-1 4-4 5-7 6"/>'],
        'D'  => ['slug' => 'comprehension', 'label' => 'Comprehension', 'long' => 'Comprehension in English', 'marks' => 40, 'min' => 30, 'grace' => 10, 'ic' => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2M8.5 11h5M11 8.5v5"/>'],
    ];
}
function eh_mns_learn_pages() {
    $m = eh_mns_secmeta();
    return [
        'pattern' => ['t' => 'Exam Pattern and Answer-Writing Rules', 's' => 'Stages, marks, timing, and the ground rules every answer book must follow.', 'k' => 'Start here', 'ic' => '<path d="M5 3h10l4 4v14H5z"/><path d="M14 3v5h5M8.5 12h7M8.5 16h7"/>'],
        'essay' => ['t' => 'How to Write the Essay', 's' => 'Choosing a topic, a four-paragraph structure, a worked example and a topic bank plan.', 'k' => 'Section A · 30 marks', 'ic' => $m['A']['ic'], 'sec' => 'A'],
        'precis' => ['t' => 'How to Write a Précis', 's' => 'Cutting to one-third without losing a point, writing the title, a step-by-step example.', 'k' => 'Section B · 30 marks', 'ic' => $m['B']['ic'], 'sec' => 'B'],
        'english-to-hindi' => ['t' => 'Translating English into Hindi', 's' => 'Meaning over words, Hindi sentence order, and the legal glossary you must know.', 'k' => 'Section C (i) · 25 marks', 'ic' => $m['C1']['ic'], 'sec' => 'C1'],
        'hindi-to-english' => ['t' => 'Translating Hindi into English', 's' => 'Verb first, tense and articles, legal terms, and the errors that cost the most.', 'k' => 'Section C (ii) · 25 marks', 'ic' => $m['C2']['ic'], 'sec' => 'C2'],
        'comprehension' => ['t' => 'How to Answer Comprehension', 's' => 'Reading the questions first, answering in your own words, word meanings in context.', 'k' => 'Section D · 40 marks', 'ic' => $m['D']['ic'], 'sec' => 'D'],
        'typing' => ['t' => 'Stage-III Typing: Speed with Accuracy', 's' => 'Posture, rhythm, a four-week plan and how to type well after a long written paper.', 'k' => 'Stage-III · 50 marks', 'ic' => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><path d="M6.5 10h.01M10 10h.01M13.5 10h.01M17 10h.01M7.5 14h9"/>'],
        'strategy' => ['t' => 'Eight-Week Preparation Plan', 's' => 'How to combine learning, sectional tests and full papers, and learn from every result.', 'k' => 'Plan', 'ic' => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>'],
    ];
}
function eh_mns_learn_url($slug = '') { return home_url('/' . EH_MNS_SLUG . '/learn/' . ($slug ? $slug . '/' : '')); }
function eh_mns_learn_html($slug) {
    if (!isset(eh_mns_learn_pages()[$slug])) return '';
    return (string) @file_get_contents(EH_DIR . '/data/learn/' . $slug . '.html');
}
/* contents list from the guide's <h2 id="..">..</h2> headings */
function eh_mns_learn_toc($html) {
    preg_match_all('#<h2 id="([a-z0-9-]+)">(.*?)</h2>#', $html, $m, PREG_SET_ORDER);
    return array_map(function ($x) { return [$x[1], wp_strip_all_tags($x[2])]; }, $m);
}
