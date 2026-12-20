/* Builds examhub-pro/assets/eh-tutor-data.js and checks every key.
   Run: node build.js   (fails loudly if any text can't be typed on its layout) */
'use strict';
const fs = require('fs'), path = require('path');
const THEME = path.join(__dirname, '..', 'examhub-pro');
global.window = globalThis;
eval(fs.readFileSync(path.join(THEME, 'assets/eh-hindi.js'), 'utf8'));
const H = globalThis.EHHindi;
const EN = require('./content-en.js'), HI = require('./content-hi.js');
const norm = s => s.normalize('NFC');
const uniq = a => [...new Set(a)];
const split = s => uniq(s.split(/\s+/).filter(Boolean));
const BAD_EN = new Set(['slave', 'kill', 'gun', 'die', 'dead', 'death', 'lass', 'gash', 'pound']);
const BAD_HI = new Set(['रसा', 'सीरा', 'कीर', 'साही', 'रसीला']);

/* ---------- typable sets ---------- */
const US_CH = new Set(); Object.values(H.US).forEach(v => v.forEach(c => US_CH.add(c)));
const INS_SINGLE = new Set(); const INS_MULTI = new Set();
Object.values(H.INSCRIPT).forEach(v => v.forEach(c => (c.length === 1 ? INS_SINGLE : INS_MULTI).add(c)));
let errors = [];
const toKD = s => H.unicodeToKD(norm(s)).replace(/Å/g, 'mw');
function checkRem(s, where) {
  const kd = toKD(s);
  for (const c of kd) if (!US_CH.has(c)) { errors.push(`REM ${where}: "${s}" needs non-keyboard char ${JSON.stringify(c)}`); return null; }
  const back = H.kdToUnicode(kd);
  if (back !== norm(s)) { errors.push(`REM ${where}: "${s}" -> ${kd} -> "${back}"`); return null; }
  return kd;
}
function checkIns(s, where) {
  for (const c of norm(s)) if (!INS_SINGLE.has(c)) { errors.push(`INS ${where}: "${s}" char ${JSON.stringify(c)} U+${c.codePointAt(0).toString(16)}`); return null; }
  return norm(s);
}
function checkEn(s, where) {
  for (const c of s) if (!US_CH.has(c)) { errors.push(`EN ${where}: "${s}" char ${JSON.stringify(c)}`); return null; }
  return s;
}

/* ---------- lists ---------- */
function lists(kind) {
  const conv = kind === 'rem' ? checkRem : kind === 'insc' ? checkIns : checkEn;
  const C = kind === 'en' ? EN : HI;
  const bad = kind === 'en' ? BAD_EN : BAD_HI;
  const mk = (arr, name) => arr.filter(w => !bad.has(w)).map(w => conv(w, name)).filter(Boolean);
  const L = {
    common: mk(split(C.words), 'words'), exam: mk(split(C.exam), 'exam'),
    sents: mk(C.sents, 'sent'), paras: mk(C.paras, 'para'),
  };
  if (kind === 'en') L.names = mk(split(EN.names), 'names');
  else for (const k of Object.keys(HI.conj)) L['c_' + k] = mk(split(HI.conj[k]), 'conj ' + k);
  return L;
}

/* ---------- lesson helpers ---------- */
let LID = 0;
function course(id) { LID = 0; return id; }
const K = (t, n, a, h) => ({ ty: 'k', t, n: [...n], a: a ? [...a] : null, h: h || '' });         /* key drill: new keys n, learned a */
const W = (t, from, allow, h) => allow === 'ALL' ? { ty: 'w', t, from, all: 1, allow: null, h: h || '' } : ({ ty: 'w', t, from, allow: allow ? [...allow] : null, h: h || '' }); /* words from a list, only learned keys */
const T = (t, tk, h) => ({ ty: 'tk', t, tk, h: h || '' });                                      /* tokens (syllables / shortcuts) */
const X = (t, from, idx, h) => ({ ty: 'x', t, from, idx, h: h || '' });                         /* fixed text: list + index (or array) */
const S = (t, min, h) => ({ ty: 's', t, m: min, h: h || '' });                                  /* timed speed test */
function finalize(cid, chapters, L, kind) {
  let learned = new Set(); let n = 0;
  for (const ch of chapters) {
    ch.ls.forEach((l, i) => {
      n++; l.id = cid + '-' + n;
      if (l.ty === 'k') { l.n.forEach(u => learned.add(u)); if (!l.a) l.a = [...learned]; }
      if (l.ty === 'w' && l.all) { l.cnt = L[l.from].length; }
      else if (l.ty === 'w') { if (!l.allow) l.allow = [...learned, ' ']; const pool = filterWords(L[l.from], l.allow, kind); if (pool.length < 6) errors.push(`${l.id} "${l.t}" only ${pool.length} words fit`); l.cnt = pool.length; }
      if (l.ty === 'x') { const idx = Array.isArray(l.idx) ? l.idx : [l.idx]; idx.forEach(j => { if (!L[l.from][j]) errors.push(`${l.id} missing ${l.from}[${j}]`); }); }
    });
  }
  return n;
}
function units(s, kind) { return [...s]; }
function filterWords(arr, allow, kind) { const A = new Set(allow); return arr.filter(w => units(w, kind).every(u => A.has(u))); }

/* ---------- ENGLISH ---------- */
function english() {
  const L = lists('en'), c = course('en');
  const home = 'asdfghjkl;', top = 'qwertyuiop', bot = 'zxcvbnm,./';
  const chunk = (arr, k) => { const out = []; for (let i = 0; i < arr.length; i += k) out.push(i); return out; };
  const ch = [
    { t: 'Home Row', hi: 'होम रो — उंगलियों की जगह', ls: [K('F and J', 'fj', null, 'दोनों तर्जनी F और J पर रखें। इन पर छोटा उभार होता है।'), K('D and K', 'dk'), K('Review: F J D K', '', 'fjdk'), K('S and L', 'sl'), K('A and ;', 'a;'), K('Review: A S D F J K L ;', '', 'asdfjkl;'), K('G and H', 'gh', null, 'G बाईं तर्जनी से, H दाईं तर्जनी से।'), K('Home Row Review', '', home), W('Home Row Words', 'common')] },
    { t: 'Top Row', hi: 'ऊपरी पंक्ति', ls: [K('R and U', 'ru'), K('E and I', 'ei'), K('Review: R U E I', '', 'ruei'), K('T and Y', 'ty'), K('W and O', 'wo'), K('Q and P', 'qp'), K('Top Row Review', '', top), W('Home + Top Row Words', 'common'), W('Home + Top Row Words 2', 'common')] },
    { t: 'Bottom Row', hi: 'निचली पंक्ति', ls: [K('V and M', 'vm'), K('C and Comma', 'c,'), K('X and Full stop', 'x.'), K('Z and Slash', 'z/'), K('B and N', 'bn'), K('Bottom Row Review', '', bot), W('All Letters Words', 'common'), W('All Letters Words 2', 'common')] },
    { t: 'Shift & Capital Letters', hi: 'शिफ्ट और बड़े अक्षर', ls: [K('Left Shift (Y U I O P H J K L N M)', 'YUIOPHJKLNM', null, 'दाएं हाथ के अक्षर का बड़ा रूप: बायां Shift छोटी उंगली से दबाएं।'), K('Right Shift (Q W E R T A S D F G Z X C V B)', 'QWERTASDFGZXCVB', null, 'बाएं हाथ के अक्षर का बड़ा रूप: दायां Shift छोटी उंगली से।'), K('All Capitals Review', '', 'QWERTYUIOPASDFGHJKLZXCVBNM'), W('Names & Places', 'names'), X('Capital Letter Sentences', 'sents', [0, 3, 8, 13])] },
    { t: 'Punctuation', hi: 'विराम चिह्न', ls: [K('Semicolon and Colon', ';:'), K("Apostrophe and Quote", "'\""), K('Question and Exclamation', '?!'), K('Hyphen and Brackets', '-()'), X('Punctuation Sentences', 'sents', [1, 5, 9, 13, 17, 21])] },
    { t: 'Number Row', hi: 'अंक पंक्ति', ls: [K('1 2 3 4 5', '12345'), K('6 7 8 9 0', '67890'), K('All Numbers', '', '1234567890'), X('Dates and Amounts', 'nums', [0, 1, 2, 3])] },
    { t: 'Symbols', hi: 'चिह्न (Symbols)', ls: [K('@ # $ %', '@#$%'), K('^ & * _', '^&*_'), K('+ = [ ]', '+=[]'), K('{ } \\ |', '{}\\|'), K('< > ~ `', '<>~`'), K('All Symbols Review', '', '!@#$%^&*()_+-=[]{}\\|;:\'",.<>/?~`')] },
    { t: 'Finger Practice', hi: 'हर उंगली का अभ्यास', ls: [K('Index Fingers', '', 'rtfgvbyuhjnm45 67'.replace(/ /g, '')), K('Middle Fingers', '', 'edcik,38'), K('Ring Fingers', '', 'wsxol.29'), K('Little Fingers', '', 'qaz;p/10-'), K('All Fingers Mix', '', home + top + bot)] },
    { t: 'Common Words', hi: 'सबसे ज़्यादा आने वाले शब्द', ls: [X('Top Words 1', 'common', 'w0'), X('Top Words 2', 'common', 'w1'), X('Top Words 3', 'common', 'w2'), X('Top Words 4', 'common', 'w3'), X('Top Words 5', 'common', 'w4'), X('Top Words 6', 'common', 'w5'), X('Exam Words 1', 'exam', 'w0'), X('Exam Words 2', 'exam', 'w1'), X('Tricky Spellings', 'exam', 'w2')] },
    { t: 'Sentences', hi: 'वाक्य', ls: [X('Sentences 1', 'sents', [0, 1, 2, 3, 4, 5]), X('Sentences 2', 'sents', [6, 7, 8, 9, 10, 11]), X('Sentences 3', 'sents', [12, 13, 14, 15, 16, 17]), X('Sentences 4', 'sents', [18, 19, 20, 21, 22, 23])] },
    { t: 'Paragraphs', hi: 'पैराग्राफ (एग्जाम जैसे)', ls: L.paras.map((p, i) => X('Paragraph ' + (i + 1), 'paras', i)) },
    { t: 'Speed Tests', hi: 'स्पीड टेस्ट', ls: [S('1 Minute Test', 1), S('2 Minute Test', 2), S('5 Minute Test', 5), S('10 Minute Test', 10)] },
  ];
  L.nums = [
    'On 15 August 1947 India became free. The Constitution came into force on 26 January 1950.',
    'The office opens at 10:00 am and closes at 5:30 pm. Call 1800 180 5555 for help.',
    'Total marks: 200; time: 120 minutes; questions: 150. Roll No. 2026-48751.',
    'Rs. 4,500 was paid on 01.10.2025 and Rs. 12,750 on 31.03.2026 (Bill No. 7/89).',
  ].map(s => checkEn(s, 'nums'));
  wordSlices(L, ch);
  return { id: c, kb: 'en', ch, L };
}
/* Top Words N / Exam Words N: fixed slices of the list so the lesson is the same each time */
function wordSlices(L, ch) {
  for (const c of ch) for (const l of c.ls) if (l.ty === 'x' && typeof l.idx === 'string') {
    const k = +l.idx.slice(1); const arr = L[l.from]; const per = Math.ceil(arr.length / (l.from === 'exam' ? 3 : 6));
    const name = l.from + '_s' + k; L[name] = [arr.slice(k * per, (k + 1) * per).join(' ')]; l.from = name; l.idx = 0;
  }
}

/* ---------- HINDI common pieces ---------- */
const CONS = 'क ख ग घ च छ ज झ ट ठ ड ढ ण त थ द ध न प फ ब भ म य र ल व श ष स ह'.split(' ');
const MATRA = ['', 'ा', 'ि', 'ी', 'ु', 'ू', 'े', 'ै', 'ो', 'ौ', 'ं'];
const bara = cs => cs.flatMap(c => MATRA.map(m => c + m));
const VOWELS = 'अ आ इ ई उ ऊ ए ऐ ओ औ ऋ अं'.split(' ');
const FULL = 'ख घ ण थ ध भ श ष'.split(' ');

function hindiTail(kind, L, conv) {
  const tok = (arr, w) => arr.map(s => conv(s, w)).filter(Boolean);
  return [
    { t: 'मात्राएँ — बारहखड़ी', hi: 'Barakhadi: हर अक्षर के साथ हर मात्रा', ls: [
      T('बारहखड़ी: क ख ग घ', tok(bara(['क', 'ख', 'ग', 'घ']), 'bara')), T('बारहखड़ी: च छ ज झ', tok(bara(['च', 'छ', 'ज', 'झ']), 'bara')),
      T('बारहखड़ी: ट ठ ड ढ ण', tok(bara(['ट', 'ठ', 'ड', 'ढ', 'ण']), 'bara')), T('बारहखड़ी: त थ द ध न', tok(bara(['त', 'थ', 'द', 'ध', 'न']), 'bara')),
      T('बारहखड़ी: प फ ब भ म', tok(bara(['प', 'फ', 'ब', 'भ', 'म']), 'bara')), T('बारहखड़ी: य र ल व', tok(bara(['य', 'र', 'ल', 'व']), 'bara')),
      T('बारहखड़ी: श ष स ह', tok(bara(['श', 'ष', 'स', 'ह']), 'bara')), T('सभी मात्राएँ मिलाकर', tok(bara(CONS), 'bara'))] },
    { t: 'स्वर', hi: 'अ आ इ ई उ ऊ ए ऐ ओ औ ऋ', ls: [T('स्वर (Vowels)', tok(VOWELS, 'vowels')), T('स्वर वाले शब्द', tok(split('अब आज इस ईख उस ऊपर एक ऐसा ओर और ऋषि अंक आम इमली उमर ऐनक ओखली औजार'), 'vowelw'))] },
    { t: 'संयुक्त अक्षर (Special)', hi: 'र के रूप, क्ष त्र ज्ञ श्र, आधे अक्षर, नुक्ता', ls: [
      W('र का पदेन रूप (्र): प्र क्र ग्र', 'c_ra', 'ALL'), W('रेफ (र्): कर्म धर्म वर्ष', 'c_reph', 'ALL'), W('क्ष त्र ज्ञ श्र', 'c_ksh', 'ALL'),
      W('द्ध द्य द्व त्त', 'c_dd', 'ALL'), W('आधे अक्षर: क्य स्थ व्य', 'c_half', 'ALL'), W('नुक्ता वाले: ड़ ढ़', 'c_nukta', 'ALL'), W('ऋ और ृ: कृषि गृह ऋतु', 'c_rri', 'ALL')] },
    { t: 'शब्द', hi: 'सबसे ज़्यादा आने वाले शब्द', ls: [X('सामान्य शब्द 1', 'common', 'w0'), X('सामान्य शब्द 2', 'common', 'w1'), X('सामान्य शब्द 3', 'common', 'w2'), X('सामान्य शब्द 4', 'common', 'w3'), X('सामान्य शब्द 5', 'common', 'w4'), X('सामान्य शब्द 6', 'common', 'w5'), X('एग्जाम शब्द 1', 'exam', 'w0'), X('एग्जाम शब्द 2', 'exam', 'w1'), X('एग्जाम शब्द 3', 'exam', 'w2')] },
    { t: 'वाक्य', hi: 'Sentences', ls: [X('वाक्य 1', 'sents', [0, 1, 2, 3, 4, 5]), X('वाक्य 2', 'sents', [6, 7, 8, 9, 10, 11]), X('वाक्य 3', 'sents', [12, 13, 14, 15, 16, 17]), X('वाक्य 4', 'sents', [18, 19, 20, 21, 22, 23])] },
    { t: 'पैराग्राफ', hi: 'एग्जाम जैसे पैराग्राफ', ls: L.paras.map((p, i) => X('पैराग्राफ ' + (i + 1), 'paras', i)) },
    { t: 'स्पीड टेस्ट', hi: 'Speed Tests', ls: [S('1 मिनट टेस्ट', 1), S('2 मिनट टेस्ट', 2), S('5 मिनट टेस्ट', 5), S('10 मिनट टेस्ट', 10)] },
  ];
}

/* ---------- HINDI REMINGTON GAIL / KRUTIDEV (keys = what you press, shown in Krutidev font) ---------- */
function remington() {
  const L = lists('rem'), c = course('rem');
  const g = k => [...k].map(x => H.kdToUnicode(x) || x).join(' ');
  const KK = (keys, h) => K(g(keys) + '  (' + keys.toUpperCase().split('').join(' ') + ')', keys, null, h);
  const ch = [
    { t: 'होम रो', hi: 'उंगलियों की जगह: A S D F — J K L ;', ls: [KK('fj', 'दोनों तर्जनी F और J पर। F = ि, J = र'), KK('dk', 'D = क, K = ा'), K('दोहराएँ: ि र क ा', '', 'fjdk'), KK('sl', 'S = े, L = स'), KK('a;', 'A = ं, ; = य'), K('दोहराएँ: होम रो के 8 अक्षर', '', 'asdfjkl;'), KK('gh', 'G = ह, H = ी'), K('होम रो पूरा', '', 'asdfghjkl;'), W('होम रो के शब्द', 'common')] },
    { t: 'ऊपरी पंक्ति', hi: 'Q W E R T — Y U I O P [ ]', ls: [KK('ru', 'R = त, U = न'), KK('ei', 'E = म, I = प'), K('दोहराएँ: त न म प', '', 'ruei'), KK('wo', 'W = ू, O = व'), KK('qp', 'Q = ु, P = च'), KK('ty', 'T = ज, Y = ल'), KK('[]', '[ = ख्, ] = , (अल्पविराम)'), K('ऊपरी पंक्ति पूरी', '', 'qwertyuiop[]'), W('होम + ऊपरी पंक्ति के शब्द', 'common'), W('होम + ऊपरी पंक्ति के शब्द 2', 'exam')] },
    { t: 'निचली पंक्ति', hi: 'Z X C V B — N M , . /', ls: [KK('vm', 'V = अ, M = उ'), KK('cn', 'C = ब, N = द'), KK('xb', 'X = ग, B = इ'), KK('z,', 'Z = ्र (पदेन र), , = ए'), KK('./', '. = ण्, / = ध्'), K('निचली पंक्ति पूरी', '', 'zxcvbnm,./'), W('तीनों पंक्तियों के शब्द', 'common'), W('तीनों पंक्तियों के शब्द 2', 'exam')] },
    { t: 'शिफ्ट: ऊपरी पंक्ति', hi: 'आधे अक्षर: म् त् ज् ल् न् प् व् च्', ls: [KK('ERT', 'Shift + E R T = म् त् ज्'), KK('YUI', 'Shift + Y U I = ल् न् प्'), KK('OP', 'Shift + O P = व् च्'), KK('QW', 'Shift + Q = फ, Shift + W = ॅ (चंद्र)'), KK('{}|', 'Shift + [ ] \\ = क्ष् द्व द्य'), K('शिफ्ट ऊपरी पंक्ति पूरी', '', 'QWERTYUIOP{}|')] },
    { t: 'शिफ्ट: होम रो', hi: '। ै क् थ् ळ भ् श्र ज्ञ स् रू ष्', ls: [KK('ASDF', 'Shift + A S D F = । ै क् थ्'), KK('GHJ', 'Shift + G H J = ळ भ् श्र'), KK('KL', 'Shift + K L = ज्ञ स्'), KK(':"', 'Shift + ; \' = रू ष्'), K('शिफ्ट होम रो पूरा', '', 'ASDFGHJKL:"')] },
    { t: 'शिफ्ट: निचली पंक्ति', hi: 'र् ग् ब् ट ठ छ ड ढ झ घ्', ls: [KK('ZXC', 'Shift + Z = र् (रेफ: अक्षर के बाद दबाएं), X C = ग् ब्'), KK('VBNM', 'Shift + V B N M = ट ठ छ ड'), KK('<>?', 'Shift + , . / = ढ झ घ्'), K('शिफ्ट निचली पंक्ति पूरी', '', 'ZXCVBNM<>?')] },
    { t: 'आधे से पूरे अक्षर', hi: 'आधा अक्षर + ा (K) = पूरा अक्षर', ls: [T('ख घ ण थ ध भ श ष', FULL.map(s => checkRem(s, 'full')).filter(Boolean), 'जैसे ख = [ + k, श = \' + k'), W('पूरे अक्षरों वाले शब्द', 'common', 'ALL')] },
    { t: 'अंक और चिह्न', hi: 'ृ ् त्र ़ रु द्ध ऋ ः', ls: [K('अंक 1 2 3 4 5', '12345'), K('अंक 6 7 8 9 0', '67890'), KK('`~=+', '` = ृ, ~ = ्, = = त्र, + = ़ (नुक्ता)'), KK('#)_%', '# = रु, ) = द्ध, _ = ऋ, % = ः'), KK('-&@$', '- = . (पूर्ण बिंदु), & = -, @ = /, $ = +'), K('अंक और चिह्न पूरे', '', '1234567890`~=+#)_%-&@$!')] },
    ...hindiTail('rem', L, checkRem),
  ];
  wordSlices(L, ch);
  return { id: c, kb: 'rem', ch, L };
}

/* ---------- HINDI MANGAL INSCRIPT ---------- */
function inscript() {
  const L = lists('insc'), c = course('insc');
  const code = {}; for (const [k, v] of Object.entries(H.INSCRIPT)) v.forEach((ch, i) => { if (!(ch in code)) code[ch] = (i ? 'Shift+' : '') + (H.US[k] ? H.US[k][0].toUpperCase() : k); });
  const KI = (chars, h) => K([...chars].join(' ') + '  (' + [...chars].map(x => code[x]).join(' ') + ')', chars, null, h);
  const ch = [
    { t: 'होम रो', hi: 'उंगलियों की जगह: A S D F — J K L ;', ls: [KI('िर', 'F = ि, J = र'), KI('्क', 'D = ् (हलंत), K = क'), K('दोहराएँ: ि र ् क', '', 'िर्क'), KI('ेत', 'S = े, L = त'), KI('ोच', 'A = ो, ; = च'), K('दोहराएँ: होम रो के 8 अक्षर', '', 'ोे्िरकतच'), KI('ुप', 'G = ु, H = प'), KI('ट', '\' = ट'), K('होम रो पूरा', '', 'ोे्िुपरकतचट'), W('होम रो के शब्द', 'common')] },
    { t: 'ऊपरी पंक्ति', hi: 'Q W E R T — Y U I O P [ ]', ls: [KI('ीह', 'R = ी, U = ह'), KI('ाग', 'E = ा, I = ग'), K('दोहराएँ: ी ह ा ग', '', 'ीहाग'), KI('ैद', 'W = ै, O = द'), KI('ौज', 'Q = ौ, P = ज'), KI('ूब', 'T = ू, Y = ब'), KI('ड़', '[ = ड, ] = ़ (नुक्ता)'), K('ऊपरी पंक्ति पूरी', '', 'ौैाीूबहगदजड़'), W('होम + ऊपरी पंक्ति के शब्द', 'common')] },
    { t: 'निचली पंक्ति', hi: 'X C V B N M , . /', ls: [KI('नस', 'V = न, M = स'), KI('म,', 'C = म, , = अल्पविराम'), KI('ं.', 'X = ं (अनुस्वार), . = पूर्ण बिंदु'), KI('य', '/ = य'), KI('वल', 'B = व, N = ल'), K('निचली पंक्ति पूरी', '', 'ंमनवलस,.य'), W('तीनों पंक्तियों के शब्द', 'common'), W('तीनों पंक्तियों के शब्द 2', 'exam')] },
    { t: 'शिफ्ट: होम रो', hi: 'ओ ए अ इ उ फ ख थ छ ठ', ls: [KI('ओएअइ', 'Shift + A S D F = ओ ए अ इ'), KI('उफ', 'Shift + G H = उ फ'), KI('खथछ', 'Shift + K L ; = ख थ छ'), KI('ठ', 'Shift + \' = ठ'), K('शिफ्ट होम रो पूरा', '', 'ओएअइउफखथछठ')] },
    { t: 'शिफ्ट: ऊपरी पंक्ति', hi: 'औ ऐ आ ई ऊ भ ङ घ ध झ ढ', ls: [KI('औऐआ', 'Shift + Q W E = औ ऐ आ'), KI('ईऊ', 'Shift + R T = ई ऊ'), KI('भङघ', 'Shift + Y U I = भ ङ घ'), KI('धझ', 'Shift + O P = ध झ'), KI('ढ', 'Shift + [ = ढ'), K('शिफ्ट ऊपरी पंक्ति पूरी', '', 'औऐआईऊभङघधझढ')] },
    { t: 'शिफ्ट: निचली पंक्ति', hi: 'ँ ण श ष ।', ls: [KI('ँण', 'Shift + X = ँ (चंद्रबिंदु), Shift + C = ण'), KI('शष।', 'Shift + M , . = श ष ।'), K('शिफ्ट निचली पंक्ति पूरी', '', 'ँणशष।')] },
    { t: 'अंक, चिह्न और शॉर्टकट', hi: 'ृ ऋ ः ॉ ऑ, क्ष त्र ज्ञ श्र', ls: [K('अंक 1 2 3 4 5', '12345'), K('अंक 6 7 8 9 0', '67890'), KI('ृऋ', '= = ृ, Shift + = = ऋ'), KI('ःॉऑ', 'Shift + - = ः, \\ = ॉ, Shift + \\ = ऑ'), KI('-', '- = योजक चिह्न'), T('शॉर्टकट: क्ष त्र ज्ञ श्र', ['क्ष', 'त्र', 'ज्ञ', 'श्र'], 'Shift + 7 = क्ष, 6 = त्र, 5 = ज्ञ, 8 = श्र — या अक्षर + ् + अक्षर')] },
    ...hindiTail('insc', L, checkIns),
  ];
  wordSlices(L, ch);
  return { id: c, kb: 'insc', ch, L };
}

/* ---------- build ---------- */
const meta = {
  en: { name: 'English Typing Tutor', short: 'English', sub: 'QWERTY · Home row से paragraph तक', glyph: 'A' },
  rem: { name: 'Hindi Remington Gail / Krutidev', short: 'Remington Gail', sub: 'Remington Gail (Mangal) और Krutidev — एक ही कीज़', glyph: 'क' },
  insc: { name: 'Hindi Mangal Inscript', short: 'Mangal Inscript', sub: 'Inscript कीबोर्ड · Mangal फ़ॉन्ट', glyph: 'अ' },
};
const out = { v: 1, courses: [] };
for (const C of [english(), remington(), inscript()]) {
  const kind = C.kb;
  const n = finalize(C.id, C.ch, C.L, kind);
  /* 'ALL' = every typable unit (special-word lessons) */
  /* key drills: every key must exist on the layout */
  for (const c of C.ch) for (const l of c.ls) if (l.ty === 'k') for (const u of l.a.concat(l.n)) {
    const ok = kind === 'insc' ? INS_SINGLE.has(u) : US_CH.has(u);
    if (!ok) errors.push(`${l.id} key ${JSON.stringify(u)} not on ${kind} layout`);
  }
  /* token lessons */
  for (const c of C.ch) for (const l of c.ls) if (l.ty === 'tk') for (const t of l.tk) for (const u of t) {
    const ok = kind === 'insc' ? (INS_SINGLE.has(u)) : US_CH.has(u);
    if (!ok) errors.push(`${l.id} token ${t} char ${u}`);
  }
  const used = new Set(); for (const c of C.ch) for (const l of c.ls) if (l.from) used.add(l.from);
  used.add('paras');
  const Lout = {}; for (const k of used) Lout[k] = C.L[k];
  out.courses.push({ id: C.id, kb: kind, ...meta[C.id], lessons: n, ch: C.ch.map(c => ({ t: c.t, hi: c.hi, ls: c.ls })), L: Lout });
  console.log(C.id, 'chapters', C.ch.length, 'lessons', n, 'words', C.L.common.length);
}
if (errors.length) { console.error(errors.join('\n')); console.error('ERRORS:', errors.length); process.exit(1); }
const js = '/* XL Study Typing Tutor — lessons. Built by typing-site/tools-tutor/build.js; edit content there, not here. */\nwindow.EHTUT=' + JSON.stringify(out) + ';\n';
fs.writeFileSync(path.join(THEME, 'assets/eh-tutor-data.js'), js);
console.log('wrote', js.length, 'bytes');
