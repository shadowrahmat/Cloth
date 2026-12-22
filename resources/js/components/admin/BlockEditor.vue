<template>
  <div class="space-y-3">
    <div v-if="!modelValue.length" class="rounded-xl border-2 border-dashed border-admin-border px-6 py-10 text-center">
      <p class="text-sm font-semibold text-admin-text">পেজটা এখনো খালি</p>
      <p class="mt-1 text-[13px] text-admin-muted">নিচের যেকোনো ব্লক দিয়ে শুরু করুন — শিরোনাম, লেখা, ছবি…</p>
      <div class="mt-4 flex flex-wrap justify-center gap-2">
        <button v-for="t in TYPES" :key="t.type" type="button" class="adm-btn" @click="insert(t.type, 0)">
          <component :is="t.icon" :size="15" /> {{ t.label }}
        </button>
      </div>
    </div>

    <!-- Insert above the first block -->
    <div v-if="modelValue.length" class="relative flex justify-center">
      <button type="button" :class="['inline-flex items-center gap-1 rounded-full border border-dashed px-3 py-1 text-[12px] font-semibold transition-colors', addingAt === 0 ? 'border-admin-accent text-admin-sidebar bg-emerald-50' : 'border-admin-border text-admin-muted hover:border-admin-accent hover:text-admin-sidebar']" @click="addingAt = addingAt === 0 ? null : 0">
        <Plus :size="13" /> শুরুতে ব্লক যোগ করুন
      </button>
      <div v-if="addingAt === 0" class="absolute top-full z-20 mt-1.5 w-72 rounded-xl border border-admin-border bg-white p-1.5 shadow-xl grid grid-cols-2 gap-1">
        <button v-for="t in TYPES" :key="t.type" type="button" class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-left text-[12.5px] text-admin-text hover:bg-admin-bg" @click="insert(t.type, 0)">
          <component :is="t.icon" :size="15" class="text-admin-muted" /> {{ t.label }}
        </button>
      </div>
    </div>

    <template v-for="(b, i) in modelValue" :key="b.id">
      <section :class="['group/block rounded-xl border bg-white transition-shadow', focused === b.id ? 'border-admin-accent ring-2 ring-admin-accent/15' : 'border-admin-border hover:shadow-sm']" @focusin="focused = b.id">
        <header class="flex items-center gap-2 px-3 py-2 border-b border-admin-border">
          <component :is="typeOf(b.type).icon" :size="15" class="text-admin-muted" />
          <span class="text-[12.5px] font-semibold text-admin-text">{{ typeOf(b.type).label }}</span>
          <div class="ml-auto flex items-center gap-0.5">
            <button type="button" class="p-1.5 rounded-md text-admin-muted hover:bg-admin-bg hover:text-admin-text disabled:opacity-30" :disabled="i === 0" title="উপরে নিন" @click="move(i, -1)"><ArrowUp :size="15" /></button>
            <button type="button" class="p-1.5 rounded-md text-admin-muted hover:bg-admin-bg hover:text-admin-text disabled:opacity-30" :disabled="i === modelValue.length - 1" title="নিচে নিন" @click="move(i, 1)"><ArrowDown :size="15" /></button>
            <button type="button" class="p-1.5 rounded-md text-admin-muted hover:bg-admin-bg hover:text-admin-text" title="কপি করুন" @click="duplicate(i)"><Copy :size="15" /></button>
            <button type="button" class="p-1.5 rounded-md text-admin-muted hover:bg-rose-50 hover:text-rose-600" title="ব্লক মুছুন" @click="remove(i)"><Trash2 :size="15" /></button>
          </div>
        </header>

        <div class="p-3 space-y-2.5">
          <!-- Heading -->
          <template v-if="b.type === 'heading'">
            <div class="flex gap-2">
              <select v-model.number="b.level" class="adm-input w-auto" aria-label="শিরোনামের মাপ">
                <option :value="2">বড় শিরোনাম</option>
                <option :value="3">ছোট শিরোনাম</option>
              </select>
              <input v-model="b.text" maxlength="300" :class="['adm-input font-semibold', b.level === 3 ? 'text-[15px]' : 'text-[17px]']" placeholder="শিরোনাম লিখুন" />
            </div>
          </template>

          <!-- Paragraph -->
          <template v-else-if="b.type === 'paragraph'">
            <div class="flex gap-1">
              <button type="button" class="adm-btn px-2 py-1 font-bold" title="মোটা অক্ষর (**লেখা**)" @click="wrap(b, i, '**', '**')">B</button>
              <button type="button" class="adm-btn px-2 py-1" title="লিংক যোগ করুন" @click="addLink(b, i)"><LinkIcon :size="14" /></button>
            </div>
            <textarea :ref="(el) => (textareas[i] = el)" v-model="b.text" rows="4" class="adm-input" placeholder="এখানে লেখা লিখুন…" />
            <p class="adm-help">লেখা বাছাই করে <strong>B</strong> চাপলে মোটা হবে, লিংক বোতামে লিংক বসবে। নতুন লাইন যেমন লিখবেন তেমনই দেখাবে।</p>
          </template>

          <!-- List -->
          <template v-else-if="b.type === 'list'">
            <div class="flex gap-1.5">
              <button v-for="s in [['bullet', '• বুলেট'], ['number', '১. নম্বর']]" :key="s[0]" type="button" :class="['adm-chip px-3 py-1 text-[12px]', b.style === s[0] ? 'bg-admin-sidebar text-white' : 'bg-admin-bg text-admin-muted']" @click="b.style = s[0]">{{ s[1] }}</button>
            </div>
            <textarea :value="(b.items || []).join('\n')" rows="4" class="adm-input" placeholder="প্রতি লাইনে একটা পয়েন্ট" @input="b.items = $event.target.value.split('\n')" />
          </template>

          <!-- Image -->
          <template v-else-if="b.type === 'image'">
            <MediaPicker v-model="b.url" />
            <div class="grid gap-2 sm:grid-cols-3">
              <input v-model="b.alt" maxlength="300" class="adm-input sm:col-span-2" placeholder="ছবিতে কী আছে (Google ও দৃষ্টিহীনদের জন্য)" />
              <select v-model="b.width" class="adm-input" aria-label="ছবির মাপ">
                <option value="normal">সাধারণ মাপ</option>
                <option value="wide">চওড়া</option>
                <option value="full">পুরো স্ক্রিন জুড়ে</option>
              </select>
            </div>
            <input v-model="b.caption" maxlength="500" class="adm-input" placeholder="ছবির নিচের ছোট লেখা (ঐচ্ছিক)" />
          </template>

          <!-- Button -->
          <template v-else-if="b.type === 'button'">
            <div class="grid gap-2 sm:grid-cols-2">
              <input v-model="b.label" maxlength="80" class="adm-input" placeholder="বোতামের লেখা, যেমন: কালেকশন দেখুন" />
              <input v-model.trim="b.url" class="adm-input font-mono text-[12.5px]" placeholder="/collections বা https://…" />
            </div>
            <div class="flex flex-wrap gap-1.5">
              <button v-for="s in [['primary', 'কালো বোতাম'], ['outline', 'বর্ডার বোতাম']]" :key="s[0]" type="button" :class="['adm-chip px-3 py-1 text-[12px]', b.style === s[0] ? 'bg-admin-sidebar text-white' : 'bg-admin-bg text-admin-muted']" @click="b.style = s[0]">{{ s[1] }}</button>
              <span class="w-px bg-admin-border mx-1"></span>
              <button v-for="s in [['left', 'বামে'], ['center', 'মাঝে']]" :key="s[0]" type="button" :class="['adm-chip px-3 py-1 text-[12px]', b.align === s[0] ? 'bg-admin-sidebar text-white' : 'bg-admin-bg text-admin-muted']" @click="b.align = s[0]">{{ s[1] }}</button>
            </div>
            <p v-if="b.url && !SAFE.test(b.url)" class="adm-error">লিংক “/” বা “https://” দিয়ে শুরু করুন।</p>
          </template>

          <!-- Quote -->
          <template v-else-if="b.type === 'quote'">
            <textarea v-model="b.text" rows="2" class="adm-input font-serif italic" placeholder="উক্তি লিখুন" />
            <input v-model="b.cite" maxlength="200" class="adm-input" placeholder="কার কথা (ঐচ্ছিক)" />
          </template>

          <!-- FAQ -->
          <template v-else-if="b.type === 'faq'">
            <div v-for="(item, j) in b.items" :key="j" class="rounded-lg bg-admin-bg p-2.5 space-y-1.5">
              <div class="flex gap-2">
                <input v-model="item.q" maxlength="500" class="adm-input font-semibold" :placeholder="`প্রশ্ন ${j + 1}`" />
                <button type="button" class="adm-btn adm-btn-ghost adm-btn-danger px-2" title="প্রশ্নটি মুছুন" @click="b.items.splice(j, 1)"><X :size="15" /></button>
              </div>
              <textarea v-model="item.a" rows="2" class="adm-input" placeholder="উত্তর" />
            </div>
            <button type="button" class="adm-btn" @click="b.items.push({ q: '', a: '' })"><Plus :size="15" /> প্রশ্ন যোগ করুন</button>
          </template>

          <!-- Video -->
          <template v-else-if="b.type === 'video'">
            <input v-model.trim="b.youtube" class="adm-input" placeholder="YouTube ভিডিওর লিংক" />
            <p v-if="b.youtube && !youtubeId(b.youtube)" class="adm-error">সঠিক YouTube লিংক দিন (youtube.com/watch?v=… বা youtu.be/…)।</p>
            <img v-else-if="youtubeId(b.youtube)" :src="`https://i.ytimg.com/vi/${youtubeId(b.youtube)}/mqdefault.jpg`" alt="" class="w-48 rounded-lg" />
          </template>

          <!-- Divider -->
          <p v-else-if="b.type === 'divider'" class="text-[12.5px] text-admin-muted">একটা সরু দাগ — অংশগুলো আলাদা দেখাতে।</p>
        </div>
      </section>

      <!-- Insert between blocks -->
      <div class="relative flex justify-center">
        <button type="button" :class="['inline-flex items-center gap-1 rounded-full border border-dashed px-3 py-1 text-[12px] font-semibold transition-colors', addingAt === i + 1 ? 'border-admin-accent text-admin-sidebar bg-emerald-50' : 'border-admin-border text-admin-muted hover:border-admin-accent hover:text-admin-sidebar']" @click="addingAt = addingAt === i + 1 ? null : i + 1">
          <Plus :size="13" /> ব্লক যোগ করুন
        </button>
        <div v-if="addingAt === i + 1" class="absolute top-full z-20 mt-1.5 w-72 rounded-xl border border-admin-border bg-white p-1.5 shadow-xl grid grid-cols-2 gap-1">
          <button v-for="t in TYPES" :key="t.type" type="button" class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-left text-[12.5px] text-admin-text hover:bg-admin-bg" @click="insert(t.type, i + 1)">
            <component :is="t.icon" :size="15" class="text-admin-muted" /> {{ t.label }}
          </button>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
/**
 * Block editor for CMS pages and blog posts. v-model is the block array
 * (format in app/Support/ContentBlocks.php); the server cleans it again on save.
 */
import { ref, nextTick } from 'vue';
import { Heading, Pilcrow, List, Image, MousePointerClick, Quote, CircleHelp, Youtube, Minus, ArrowUp, ArrowDown, Copy, Trash2, Plus, X, Link as LinkIcon } from 'lucide-vue-next';
import MediaPicker from './MediaPicker.vue';

const props = defineProps({ modelValue: { type: Array, default: () => [] } });
const emit = defineEmits(['update:modelValue']);

const SAFE = /^(https?:\/\/|\/(?!\/)|#|mailto:|tel:)/i;
const TYPES = [
  { type: 'heading', label: 'শিরোনাম', icon: Heading },
  { type: 'paragraph', label: 'লেখা', icon: Pilcrow },
  { type: 'image', label: 'ছবি', icon: Image },
  { type: 'list', label: 'তালিকা', icon: List },
  { type: 'button', label: 'বোতাম', icon: MousePointerClick },
  { type: 'quote', label: 'উক্তি', icon: Quote },
  { type: 'faq', label: 'প্রশ্ন-উত্তর', icon: CircleHelp },
  { type: 'video', label: 'YouTube ভিডিও', icon: Youtube },
  { type: 'divider', label: 'দাগ', icon: Minus },
];
const typeOf = (type) => TYPES.find((t) => t.type === type) || TYPES[1];

const focused = ref(null);
const addingAt = ref(null);
const textareas = ref([]);

const newId = () => Math.random().toString(36).slice(2, 12);
const blank = (type) => ({
  heading: { level: 2, text: '' },
  paragraph: { text: '' },
  list: { style: 'bullet', items: [''] },
  image: { url: '', alt: '', caption: '', width: 'normal' },
  button: { label: '', url: '', style: 'primary', align: 'left' },
  quote: { text: '', cite: '' },
  faq: { items: [{ q: '', a: '' }] },
  video: { youtube: '' },
  divider: {},
}[type]);

const update = (list) => emit('update:modelValue', list);

function insert(type, at) {
  const list = [...props.modelValue];
  const block = { id: newId(), type, ...blank(type) };
  list.splice(at, 0, block);
  update(list);
  addingAt.value = null;
  focused.value = block.id;
}
function move(i, dir) {
  const list = [...props.modelValue];
  [list[i], list[i + dir]] = [list[i + dir], list[i]];
  update(list);
}
function duplicate(i) {
  const list = [...props.modelValue];
  list.splice(i + 1, 0, { ...JSON.parse(JSON.stringify(list[i])), id: newId() });
  update(list);
}
function remove(i) {
  const b = props.modelValue[i];
  const empty = !JSON.stringify({ ...b, id: '', type: '' }).match(/[^\s",:{}[\]0-9a-z_]|[A-Za-z]{2,}/);
  if (!empty && !confirm('এই ব্লকটা মুছে ফেলবেন?')) return;
  const list = [...props.modelValue];
  list.splice(i, 1);
  update(list);
}

async function wrap(b, i, before, after) {
  const el = textareas.value[i];
  const start = el?.selectionStart ?? b.text.length;
  const end = el?.selectionEnd ?? b.text.length;
  const selected = b.text.slice(start, end) || 'লেখা';
  b.text = b.text.slice(0, start) + before + selected + after + b.text.slice(end);
  await nextTick();
  el?.focus();
  el?.setSelectionRange(start + before.length, start + before.length + selected.length);
}
function addLink(b, i) {
  const url = prompt('লিংক দিন (যেমন /collections বা https://…)');
  if (!url) return;
  if (!SAFE.test(url.trim())) {
    alert('লিংক “/” বা “https://” দিয়ে শুরু করুন।');
    return;
  }
  wrap(b, i, '[', `](${url.trim()})`);
}

function youtubeId(v = '') {
  const s = String(v).trim();
  if (/^[A-Za-z0-9_-]{11}$/.test(s)) return s;
  const m = s.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
  return m ? m[1] : null;
}
</script>
