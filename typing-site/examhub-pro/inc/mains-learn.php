<?php
/* AHC Mains learning guides (/ahc-mains/learn/ and /ahc-mains/learn/<slug>/), owner's ask of 16 Dec 2026:
 * "1 poora rule bna do har cheez ka... learn precis translation kaise karna h... page ko poora english me".
 * Text lives in data/learn/<slug>.html (each <h2 id> becomes a contents link). Shown only where the Mains section is visible. */
if (!defined('ABSPATH')) exit;

/* one entry per section of the paper; used by the guides, the test library tabs and sectional tests */
function eh_mns_secmeta() {
    return [
        'A'  => ['slug' => 'essay', 'hi' => 'निबंध', 'label' => 'Essay', 'long' => 'Essay Writing in English', 'marks' => 30, 'min' => 25, 'grace' => 10, 'ic' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>'],
        'B'  => ['slug' => 'precis', 'hi' => 'सार लेखन', 'label' => 'Précis', 'long' => 'Précis Writing in English', 'marks' => 30, 'min' => 25, 'grace' => 10, 'ic' => '<path d="M5 6h14M5 10h14M5 14h9M5 18h6"/>'],
        'C1' => ['slug' => 'english-to-hindi', 'hi' => 'अनुवाद: अंग्रेज़ी → हिंदी', 'label' => 'English → Hindi', 'long' => 'Translation: English to Hindi', 'marks' => 25, 'min' => 20, 'grace' => 10, 'ic' => '<path d="M4 5h8M8 3v2M6 5c0 4 3 7 6 8M11 5c-1 4-4 7-7 8"/><path d="m13 21 4-10 4 10M14.5 18h5"/>'],
        'C2' => ['slug' => 'hindi-to-english', 'hi' => 'अनुवाद: हिंदी → अंग्रेज़ी', 'label' => 'Hindi → English', 'long' => 'Translation: Hindi to English', 'marks' => 25, 'min' => 20, 'grace' => 10, 'ic' => '<path d="m3 13 4-10 4 10M4.5 10h5"/><path d="M13 15h8M17 13v2M15 15c0 4 3 5 6 6M20 15c-1 4-4 5-7 6"/>'],
        'D'  => ['slug' => 'comprehension', 'hi' => 'बोध (Comprehension)', 'label' => 'Comprehension', 'long' => 'Comprehension in English', 'marks' => 40, 'min' => 30, 'grace' => 10, 'ic' => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2M8.5 11h5M11 8.5v5"/>'],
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

/* exam rules for each section of the written paper, shown on the instructions page before a test begins, on the Mains home and at the top of each guide
 * (owner's team, 16 Dec 2026: "exam rules best trike se ek ek section ke batao"). Strings may hold <b>. */
function eh_mns_sec_rules() {
    return [
        'A' => [
            'ask' => 'An essay in English on <b>any one</b> of the topics given. The topics are usually on law and justice, governance, society, economy or science.',
            'len' => '<b>About 200 words</b> in this paper. Write the word count at the end.',
            'do' => ['Read all the topics and <b>choose the one you can support with facts</b>, not the one that sounds grand.', 'Write the <b>topic as your heading</b>.', 'Use <b>four paragraphs</b>: introduction, two body paragraphs with facts or examples, and a conclusion.', 'Give at least <b>one fact, law, scheme or example</b> in each body paragraph.', 'End with a <b>balanced, forward-looking conclusion</b>.'],
            'marks' => ['Relevance to the topic', 'Structure and flow', 'Facts and examples', 'Grammar, spelling and vocabulary', 'Staying near the word limit'],
            'avoid' => ['Writing on <b>two topics</b>', 'Long quotations and memorised openings', 'One-sided or emotional writing', 'Going far over or under the word limit'],
        ],
        'B' => [
            'ask' => 'A <b>précis</b> (summary) of the passage given, with a <b>suitable title</b>.',
            'len' => '<b>About one-third</b> of the passage. The question gives the exact number of words. Write the word count at the end.',
            'do' => ['Read the passage <b>twice</b> and underline the <b>main idea of each paragraph</b>.', 'Write a <b>rough draft</b>, count the words, then write the <b>fair copy</b>.', 'Write in <b>your own words</b>, in <b>third person</b> and in <b>past or present tense as the passage</b>.', 'Keep <b>every main point</b>; drop examples, figures of speech and repetition.', 'Give a <b>short title</b> that states the central idea.'],
            'marks' => ['All main points present', 'Own words and clear sentences', 'Correct length', 'A fitting title', 'Grammar and spelling'],
            'avoid' => ['Copying sentences from the passage', 'Adding your own opinion or new facts', '"The author says…" or "In this passage…"', 'Leaving out the title or the word count'],
        ],
        'C1' => [
            'ask' => 'Translate an <b>English passage into Hindi</b>. The passage is usually legal or administrative.',
            'len' => 'The whole passage, <b>sentence by sentence</b>. No word limit.',
            'do' => ['Read the whole passage first and <b>understand the meaning</b> before you translate.', 'Translate the <b>meaning, not word for word</b>; use natural Hindi sentence order (subject, object, verb).', 'Use <b>standard legal and official Hindi terms</b> (अधिनियम, न्यायालय, अपील, याचिका).', 'Keep <b>names, numbers, dates and section numbers</b> exactly as given.', 'Write in <b>clear Devanagari</b> with correct matras and punctuation (।).'],
            'marks' => ['Faithful meaning', 'Legal terminology', 'Sentence structure', 'Spelling and punctuation'],
            'avoid' => ['Skipping a sentence or a clause', 'Mixing English words where a Hindi term exists', 'Changing tense or number', 'Adding explanation of your own'],
        ],
        'C2' => [
            'ask' => 'Translate a <b>Hindi passage into English</b>.',
            'len' => 'The whole passage, <b>sentence by sentence</b>. No word limit.',
            'do' => ['Find the <b>verb and the tense</b> of each Hindi sentence first.', 'Write <b>simple, correct English</b>: subject, verb, object.', 'Take care with <b>articles (a, an, the)</b>, prepositions and singular or plural.', 'Use the <b>standard English legal term</b> (petition, appeal, decree, order).', 'Read your translation once more to check that <b>no idea is missing</b>.'],
            'marks' => ['Faithful meaning', 'Correct tense and grammar', 'Legal terms', 'Spelling'],
            'avoid' => ['Literal word order from Hindi', 'Hinglish or Hindi words left untranslated', 'Wrong tense', 'Very long joined sentences'],
        ],
        'D' => [
            'ask' => 'Read a passage and answer the <b>questions</b> on it, plus the <b>meanings of words</b> as used in the passage.',
            'len' => 'Answers of <b>3 to 5 sentences</b> each unless a word limit is given; word meanings in <b>a few words</b>.',
            'do' => ['<b>Read the questions first</b>, then the passage, so you know what to look for.', 'Answer <b>only from the passage</b> and in <b>your own words</b>.', 'Write the <b>question number</b> (a, b, c…) before each answer.', 'Where a question asks for your view, give it in <b>one or two clear sentences with a reason</b>.', 'Give word meanings <b>as used in the passage</b>, in the same part of speech.'],
            'marks' => ['Correct points from the passage', 'Own words', 'Complete answers for each part', 'Exact meanings in context'],
            'avoid' => ['Copying whole lines from the passage', 'Answers from outside knowledge', 'Dictionary meanings that do not fit the passage', 'Leaving out a part of a question'],
        ],
    ];
}
/* general instructions on the page before a test begins */
function eh_mns_gen_rules($sec = false) {
    return array_filter([
        $sec ? 'This is <b>one section</b> of the written paper.' : '<b>All five questions are compulsory.</b> Answer them in any order.',
        'The <b>timer starts only when you press Begin test</b> below. If you leave the page it <b>pauses</b>; open the test again from <b>My tests</b> and press <b>Resume Test</b> to continue.',
        'Write on <b>plain paper</b> with a blue or black pen. ' . ($sec ? 'Write the <b>section and question number</b> at the top.' : 'Start <b>every section on a new page</b> and write its number in the margin.'),
        '<b>Number your pages</b> and write <b>neatly</b>; the checker marks only what can be read.',
        'Write the <b>word count</b> at the end of the essay and the précis.',
        'When the writing time is over you get <b>a few more minutes only to upload</b>. Upload ' . ($sec ? 'your pages' : 'section by section') . ', then press <b>Submit copy</b>. You cannot change the copy after that.',
        'The test opens <b>full screen</b>. Keep this tab open while you write.',
    ]);
}
/* one section's rules as HTML (instructions page, Mains home, guides) */
function eh_mns_rule_html($ru) {
    $k = ['b' => []]; $li = function ($a) use ($k) { return implode('', array_map(function ($x) use ($k) { return '<li>' . wp_kses($x, $k) . '</li>'; }, $a)); };
    return '<div class="mn-rb"><p><span class="mn-rl">What is asked</span>' . wp_kses($ru['ask'], $k) . '</p><p><span class="mn-rl">Length</span>' . wp_kses($ru['len'], $k) . '</p>'
        . '<div class="mn-rc"><div><span class="mn-rl">How to write it</span><ol>' . $li($ru['do']) . '</ol></div>'
        . '<div><span class="mn-rl">Marks go to</span><ul class="mn-rm">' . $li($ru['marks']) . '</ul><span class="mn-rl no">Avoid</span><ul class="mn-ra">' . $li($ru['avoid']) . '</ul></div></div></div>';
}
