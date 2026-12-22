/*
 * Bangla / English switch for the admin panel.
 *
 * The admin screens are written in a mix of Bangla and English. Instead of
 * rewriting every component, this layer swaps known UI phrases (phrases.js,
 * templates.js) on screen while the admin is open:
 *   - text nodes and the placeholder / title / aria-label attributes
 *   - window.confirm / window.alert messages
 * It never touches what people type (input / textarea values), and only exact,
 * known phrases change, so product names, customer data etc. stay as they are.
 * In English mode, Bangla digits are shown as English digits.
 */
import PHRASES from './phrases';
import TEMPLATES from './templates';
import { adminLang } from './state';

export { adminLang, setAdminLang } from './state';

const ATTRS = ['placeholder', 'title', 'aria-label'];
const SKIP_TAGS = new Set(['SCRIPT', 'STYLE', 'TEXTAREA', 'INPUT', 'CODE', 'PRE', 'svg', 'SVG']);

const BN_DIGITS = '০১২৩৪৫৬৭৮৯';
const toLatinDigits = (s) => s.replace(/[০-৯]/g, (d) => String(BN_DIGITS.indexOf(d)));
const toBanglaDigits = (s) => s.replace(/[0-9]/g, (d) => BN_DIGITS[d]);
// NFC: Bangla "য়" can be one code point or য + nukta; compare them as equal.
const norm = (s) => s.normalize('NFC').replace(/\s+/g, ' ').trim();

// ---------------------------------------------------------------- lookups
// First row wins, so put the preferred translation first in phrases.js.
const exact = { bn: new Map(), en: new Map() };
for (const [bn, en, ...aliases] of PHRASES) {
  for (const form of [bn, en, ...aliases]) {
    const key = norm(form);
    if (!exact.bn.has(key)) exact.bn.set(key, bn);
    if (!exact.en.has(key)) exact.en.set(key, en);
  }
}

const NUM = '([0-9০-৯][0-9০-৯,.]*)';
function compile(pattern) {
  const order = []; // which placeholder each capture group is
  let src = '';
  for (const part of norm(pattern).split(/(\{\d\}|\{s\})/)) {
    if (part === '{s}') {
      order.push('s');
      src += '(.+?)';
    } else if (/^\{\d\}$/.test(part)) {
      order.push(Number(part[1]));
      src += `\\s*${NUM}\\s*`;
    } else if (part) {
      src += part.replace(/[.*+?^${}()|[\]\\]/g, '\\$&').replace(/ /g, '\\s*');
    }
  }
  return { re: new RegExp(`^\\s*${src}\\s*$`), order };
}

const templates = TEMPLATES.map(([bn, en, ...aliases]) => ({
  bn,
  en,
  sources: [bn, en, ...aliases].map(compile),
}));

function fill(target, values, lang) {
  return target.replace(/\{(\d|s)\}/g, (_, k) => {
    const v = values[k === 's' ? 's' : Number(k)] ?? '';
    // Inner text is usually data (a name, an order number); translate it only
    // when it is itself a known UI phrase, e.g. an email template's name.
    if (k === 's') return exact[lang].get(norm(v)) ?? (lang === 'en' ? translateDateWords(v) : undefined) ?? v;
    return lang === 'en' ? toLatinDigits(v) : toBanglaDigits(v);
  });
}

// English mode: dates and "x days ago" that the screens format in Bangla.
// Used only when the whole text becomes Bangla-free after swapping these words.
const BN_WORD = (w) => new RegExp(`(?<![\\u0980-\\u09FF])${w}(?![\\u0980-\\u09FF])`, 'g');
const DATE_WORDS = [
  ['রবিবার', 'Sunday'], ['সোমবার', 'Monday'], ['মঙ্গলবার', 'Tuesday'], ['বুধবার', 'Wednesday'],
  ['বৃহস্পতিবার', 'Thursday'], ['শুক্রবার', 'Friday'], ['শনিবার', 'Saturday'],
  ['জানুয়ারী', 'January'], ['জানুয়ারি', 'January'], ['ফেব্রুয়ারী', 'February'], ['ফেব্রুয়ারি', 'February'],
  ['মার্চ', 'March'], ['এপ্রিল', 'April'], ['মে', 'May'], ['জুন', 'June'], ['জুলাই', 'July'], ['আগস্ট', 'August'],
  ['সেপ্টেম্বর', 'September'], ['অক্টোবর', 'October'], ['নভেম্বর', 'November'], ['ডিসেম্বর', 'December'],
  ['জানু', 'Jan'], ['ফেব', 'Feb'], ['এপ্রি', 'Apr'], ['জুল', 'Jul'], ['আগ', 'Aug'], ['সেপ', 'Sep'],
  ['অক্টো', 'Oct'], ['নভে', 'Nov'], ['ডিসে', 'Dec'],
  ['সেকেন্ড আগে', 'seconds ago'], ['মিনিট আগে', 'min ago'], ['ঘণ্টা আগে', 'hours ago'], ['দিন আগে', 'days ago'],
  ['সপ্তাহ আগে', 'weeks ago'], ['মাস আগে', 'months ago'], ['বছর আগে', 'years ago'],
  ['গতকাল', 'Yesterday'], ['আজ', 'Today'], ['এইমাত্র', 'just now'],
].map(([bn, en]) => [BN_WORD(bn.normalize('NFC')), en]);

function translateDateWords(text) {
  let t = toLatinDigits(text);
  for (const [re, en] of DATE_WORDS) t = t.replace(re, en);
  return /[ঀ-৿]/.test(t) ? undefined : t;
}

const cache = { bn: new Map(), en: new Map() };

/** Translate one piece of UI text into `lang`; unknown text comes back unchanged. */
export function translate(text, lang = adminLang.value) {
  // Numbers alone (Latin or Bangla digits \u2014 the latter sit inside the Bengali block) are not phrases;
  // otherwise "\u09E7" would pick up a template such as "{0}\u099F\u09BF" in Bangla mode.
  if (!text || !/[A-Za-z\u0980-\u09E5\u09F0-\u09FF$]/.test(text)) return lang === 'en' && text ? toLatinDigits(text) : text;
  const hit = cache[lang].get(text);
  if (hit !== undefined) return hit;

  const lead = text.match(/^\s*/)[0];
  const trail = text.match(/\s*$/)[0];
  const core = norm(text);
  let out = exact[lang].get(core);

  if (out === undefined) {
    for (const t of templates) {
      for (const { re, order } of t.sources) {
        const m = core.match(re);
        if (!m) continue;
        const values = {};
        order.forEach((key, i) => { values[key] = m[i + 1]; });
        out = fill(lang === 'en' ? t.en : t.bn, values, lang);
        break;
      }
      if (out !== undefined) break;
    }
  }

  // "দেখা, যোগ, বদল" — a comma list of known words
  if (out === undefined && core.includes(',')) {
    const parts = core.split(/\s*,\s*/).map((p) => exact[lang].get(p));
    if (parts.every((p) => p !== undefined)) out = parts.join(', ');
  }

  if (out === undefined && lang === 'en' && /[ঀ-৿]/.test(core)) out = translateDateWords(core);

  let result = out === undefined ? text : lead + out + trail;
  if (lang === 'en') result = toLatinDigits(result);
  if (cache[lang].size > 5000) cache[lang].clear();
  cache[lang].set(text, result);
  return result;
}

// ---------------------------------------------------------------- DOM layer
const originalText = new WeakMap(); // text node -> source text
const writtenText = new WeakMap();  // text node -> what we last wrote
const originalAttr = new WeakMap(); // element -> { attr: source value }
const writtenAttr = new WeakMap();  // element -> { attr: last written }

function skipped(el) {
  for (let e = el; e && e !== document.body; e = e.parentElement) {
    if (SKIP_TAGS.has(e.tagName) || e.isContentEditable || e.hasAttribute?.('data-no-translate')) return true;
  }
  return false;
}

function doText(node) {
  if (!node.parentElement || skipped(node.parentElement)) return;
  const current = node.nodeValue;
  // Vue (or anyone else) changed the text since we last wrote it: that is the new source.
  if (writtenText.get(node) !== current) originalText.set(node, current);
  const out = translate(originalText.get(node), adminLang.value);
  writtenText.set(node, out);
  if (out !== current) node.nodeValue = out;
}

function doAttrs(el) {
  if (skipped(el) && !(el.tagName === 'INPUT' || el.tagName === 'TEXTAREA')) return;
  for (const attr of ATTRS) {
    if (!el.hasAttribute(attr)) continue;
    const current = el.getAttribute(attr);
    const orig = originalAttr.get(el) || {};
    const written = writtenAttr.get(el) || {};
    if (written[attr] !== current) orig[attr] = current;
    const out = translate(orig[attr], adminLang.value);
    written[attr] = out;
    originalAttr.set(el, orig);
    writtenAttr.set(el, written);
    if (out !== current) el.setAttribute(attr, out);
  }
}

function walk(root) {
  if (root.nodeType === Node.TEXT_NODE) return doText(root);
  if (root.nodeType !== Node.ELEMENT_NODE) return;
  doAttrs(root);
  const it = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT);
  for (let n = it.nextNode(); n; n = it.nextNode()) {
    if (n.nodeType === Node.TEXT_NODE) doText(n);
    else doAttrs(n);
  }
}

let observer = null;
let nativeConfirm = null;
let nativeAlert = null;

function onMutations(list) {
  for (const m of list) {
    if (m.type === 'characterData') doText(m.target);
    else if (m.type === 'attributes') doAttrs(m.target);
    else m.addedNodes.forEach(walk);
  }
}

const onLangChange = () => walk(document.body);

/** Start translating the page (called when an /admin route opens). */
export function startAdminI18n() {
  document.documentElement.lang = adminLang.value;
  if (observer) return;
  window.addEventListener('admin-lang', onLangChange);
  walk(document.body);
  observer = new MutationObserver(onMutations);
  observer.observe(document.body, { subtree: true, childList: true, characterData: true, attributes: true, attributeFilter: ATTRS });

  nativeConfirm = window.confirm;
  nativeAlert = window.alert;
  window.confirm = (msg) => nativeConfirm.call(window, translate(String(msg ?? '')));
  window.alert = (msg) => nativeAlert.call(window, translate(String(msg ?? '')));
}

/** Stop and put the original text back (called when leaving the admin). */
export function stopAdminI18n() {
  if (!observer) return;
  window.removeEventListener('admin-lang', onLangChange);
  observer.disconnect();
  observer = null;
  window.confirm = nativeConfirm;
  window.alert = nativeAlert;
  restoreAll();
}

function restoreAll() {
  const it = document.createTreeWalker(document.body, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT);
  for (let n = it.nextNode(); n; n = it.nextNode()) {
    if (n.nodeType === Node.TEXT_NODE) {
      if (originalText.has(n) && writtenText.get(n) === n.nodeValue) n.nodeValue = originalText.get(n);
    } else {
      const orig = originalAttr.get(n);
      if (orig) for (const [a, v] of Object.entries(orig)) n.setAttribute(a, v);
    }
  }
}
