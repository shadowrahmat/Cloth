<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-300 ease-out"
      enter-from-class="opacity-0 -translate-y-4"
      enter-to-class="opacity-100 translate-y-0"
      leave-active-class="transition duration-200 ease-in"
      leave-from-class="opacity-100 translate-y-0"
      leave-to-class="opacity-0 -translate-y-4"
    >
      <div v-if="isOpen" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex flex-col justify-start" @click.self="$emit('close')">
        <div class="bg-[#F7F5F0] w-full border-b border-[#D8CCBC]/40 shadow-2xl" role="dialog" aria-modal="true" aria-label="পোশাক খুঁজুন">
          <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-8">
            <!-- input -->
            <div class="flex items-center gap-3 border-b-2 border-[#111111] pb-3">
              <Search class="w-6 h-6 shrink-0 text-[#111111]" :stroke-width="1.6" />
              <input
                ref="searchInput"
                v-model="query"
                type="search"
                role="combobox"
                aria-autocomplete="list"
                :aria-expanded="results.length > 0"
                aria-controls="sd-results"
                :aria-activedescendant="active >= 0 ? `sd-opt-${active}` : undefined"
                autocomplete="off"
                enterkeyhint="search"
                placeholder="পাঞ্জাবি, টি-শার্ট, ব্যাগি প্যান্ট, পণ্যের কোড…"
                class="w-full min-w-0 text-xl sm:text-2xl font-serif text-[#111111] placeholder:text-[#A89B8A] focus:outline-none bg-transparent [&::-webkit-search-cancel-button]:hidden"
                @input="onInput"
                @keydown.down.prevent="move(1)"
                @keydown.up.prevent="move(-1)"
                @keydown.enter.prevent="onEnter"
                @keydown.esc="$emit('close')"
              />
              <span v-if="loading" class="w-5 h-5 shrink-0 rounded-full border-2 border-[#D8CCBC] border-t-[#111111] animate-spin" aria-hidden="true"></span>
              <button v-else-if="query" type="button" class="sd-icon" aria-label="লেখা মুছুন" @click="clearQuery"><X class="w-5 h-5" /></button>
              <button type="button" class="sd-icon" aria-label="সার্চ বন্ধ করুন" @click="$emit('close')"><X v-if="!query" class="w-6 h-6" /><span v-else class="text-[13px] font-medium px-1">বন্ধ</span></button>
            </div>
            <p class="sr-only" aria-live="polite">{{ liveText }}</p>

            <div data-lenis-prevent class="max-h-[calc(100svh-140px)] overflow-y-auto overscroll-contain">
              <!-- before typing: recent + categories -->
              <div v-if="query.trim().length < 2" class="pt-6 space-y-7">
                <div v-if="recent.length">
                  <div class="flex items-center justify-between mb-3">
                    <span class="sd-label">সাম্প্রতিক খোঁজ</span>
                    <button type="button" class="text-[12.5px] text-[#69736E] hover:text-[#111111] underline-offset-2 hover:underline" @click="clearRecent">সব মুছুন</button>
                  </div>
                  <div class="flex flex-wrap gap-2">
                    <span v-for="r in recent" :key="r" class="sd-chip pr-1">
                      <button type="button" class="flex items-center gap-1.5" @click="useTerm(r)"><Clock class="w-3.5 h-3.5 text-[#A89B8A]" />{{ r }}</button>
                      <button type="button" class="sd-chip-x" :aria-label="`${r} সাম্প্রতিক থেকে সরান`" @click="removeRecent(r)"><X class="w-3.5 h-3.5" /></button>
                    </span>
                  </div>
                </div>
                <div>
                  <span class="sd-label block mb-3">জনপ্রিয় খোঁজ</span>
                  <div class="flex flex-wrap gap-2">
                    <button v-for="t in POPULAR" :key="t" type="button" class="sd-chip" @click="useTerm(t)">{{ t }}</button>
                  </div>
                </div>
                <div v-if="topCategories.length">
                  <span class="sd-label block mb-3">ক্যাটাগরি</span>
                  <div class="flex flex-wrap gap-2">
                    <router-link v-for="c in topCategories" :key="c.slug" :to="`/category/${c.slug}`" class="sd-chip" @click="$emit('close')">{{ c.name }}</router-link>
                  </div>
                </div>
              </div>

              <!-- results -->
              <div v-else-if="results.length" class="pt-5">
                <div v-if="categories.length" class="flex flex-wrap items-center gap-2 mb-5">
                  <span class="text-[12.5px] text-[#69736E] mr-1">ক্যাটাগরিতে দেখুন:</span>
                  <router-link v-for="c in categories" :key="c.slug" :to="`/category/${c.slug}`" class="sd-chip" @click="remember(); $emit('close')">{{ c.name }} →</router-link>
                </div>
                <p class="sd-label mb-3">
                  <template v-if="relaxed">সব শব্দ মেলেনি — কাছাকাছি {{ bnNumber(total) }}টি পোশাক</template>
                  <template v-else>মোট {{ bnNumber(total) }}টি পোশাক পাওয়া গেছে</template>
                </p>
                <ul id="sd-results" role="listbox" aria-label="খুঁজে পাওয়া পোশাক" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                  <li v-for="(p, i) in results" :id="`sd-opt-${i}`" :key="p.id" role="option" :aria-selected="i === active">
                    <router-link :to="`/product/${p.slug}`" :class="['flex gap-3 items-center p-2 rounded-xl transition-colors', i === active ? 'bg-white ring-1 ring-[#111111]' : 'hover:bg-white']" @click="remember(); $emit('close')" @mouseenter="active = i">
                      <span class="w-16 h-20 rounded-lg bg-[#EFEBE4] overflow-hidden shrink-0"><img :src="p.image" :alt="p.name" class="w-full h-full object-cover" loading="lazy" /></span>
                      <span class="flex-1 min-w-0">
                        <span class="block text-[14px] font-semibold text-[#111111] leading-snug line-clamp-2"><template v-for="(part, k) in highlight(p.name)" :key="k"><mark v-if="part.hit" class="bg-[#EFE3C8] text-inherit rounded-sm px-px">{{ part.text }}</mark><template v-else>{{ part.text }}</template></template></span>
                        <span v-if="p.category" class="block text-[12px] text-[#69736E] mt-0.5 truncate">{{ p.category.name }}</span>
                        <span class="flex items-baseline gap-2 mt-1">
                          <span class="text-[13.5px] font-bold text-[#111111]">{{ taka(p.price) }}</span>
                          <s v-if="p.compare_at_price" class="text-[12px] text-[#69736E]">{{ taka(p.compare_at_price) }}</s>
                          <span v-if="!p.in_stock" class="text-[11.5px] font-semibold text-rose-700">স্টক শেষ</span>
                        </span>
                      </span>
                    </router-link>
                  </li>
                </ul>
                <button type="button" class="mt-5 inline-flex items-center gap-2 h-12 px-6 rounded-full bg-[#111111] text-white text-[14px] font-semibold hover:bg-black transition-colors" @click="viewAll">
                  “{{ query.trim() }}”-এর সব {{ bnNumber(total) }}টি ফলাফল ফিল্টারসহ দেখুন →
                </button>
                <p class="hidden sm:block mt-3 text-[12px] text-[#69736E]">↑ ↓ দিয়ে বাছুন, Enter চাপলে খুলবে · Esc বন্ধ করে</p>
              </div>

              <!-- nothing found -->
              <div v-else-if="searched && !loading" class="pt-8">
                <p class="text-[15px] text-[#111111]">“{{ query.trim() }}” দিয়ে কোনো পোশাক পাওয়া যায়নি।</p>
                <p class="text-[13px] text-[#69736E] mt-1">বানান একটু বদলে দেখুন, বা ছোট শব্দে খুঁজুন — যেমন “শার্ট”, “pant”।</p>
                <div v-if="suggestions.length" class="mt-6">
                  <span class="sd-label block mb-3">এগুলো দেখতে পারেন</span>
                  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <router-link v-for="p in suggestions" :key="p.id" :to="`/product/${p.slug}`" class="group" @click="$emit('close')">
                      <span class="block aspect-[4/5] rounded-xl overflow-hidden bg-[#EFEBE4]"><img :src="p.image" :alt="p.name" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy" /></span>
                      <span class="block mt-2 text-[13.5px] font-semibold text-[#111111] truncate">{{ p.name }}</span>
                      <span class="block text-[13px] font-bold">{{ taka(p.price) }}</span>
                    </router-link>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch, nextTick } from 'vue';
import { useRouter } from 'vue-router';
import { Search, X, Clock } from 'lucide-vue-next';
import api from '../../api';
import { bnNumber, taka } from '../../utils/bn';

const props = defineProps({ isOpen: { type: Boolean, default: false } });
const emit = defineEmits(['close']);
const router = useRouter();

const POPULAR = ['পাঞ্জাবি', 'টি-শার্ট', 'ব্যাগি প্যান্ট', 'পোলো', 'ড্রপ শোল্ডার', 'জিন্স'];

const query = ref('');
const results = ref([]);
const total = ref(0);
const relaxed = ref(false);
const categories = ref([]);
const suggestions = ref([]);
const terms = ref([]);
const loading = ref(false);
const searched = ref(false);
const active = ref(-1);
const searchInput = ref(null);

const liveText = computed(() => {
  if (loading.value || query.value.trim().length < 2) return '';
  return results.value.length ? `${bnNumber(total.value)}টি পোশাক পাওয়া গেছে` : (searched.value ? 'কোনো পোশাক পাওয়া যায়নি' : '');
});

// ---------------------------------------------------------------- recent searches (this browser only)
const RECENT_KEY = 'drawer_recent_searches';
const readRecent = () => { try { return JSON.parse(localStorage.getItem(RECENT_KEY) || '[]').slice(0, 6); } catch { return []; } };
const recent = ref(readRecent());
const saveRecent = (list) => { recent.value = list; try { localStorage.setItem(RECENT_KEY, JSON.stringify(list)); } catch { /* private mode */ } };
const remember = () => {
  const q = query.value.trim();
  if (q.length >= 2) saveRecent([q, ...recent.value.filter((r) => r.toLowerCase() !== q.toLowerCase())].slice(0, 6));
};
const removeRecent = (r) => saveRecent(recent.value.filter((x) => x !== r));
const clearRecent = () => saveRecent([]);

// ---------------------------------------------------------------- categories for the empty state
const topCategories = ref([]);
const loadCategories = async () => {
  if (topCategories.value.length) return;
  try {
    const res = await api.get('/public/categories');
    topCategories.value = (res.data.data || []).slice(0, 10).map((c) => ({ slug: c.slug, name: c.name }));
  } catch { /* chips just stay hidden */ }
};

watch(() => props.isOpen, (open) => {
  if (open) {
    recent.value = readRecent();
    loadCategories();
    nextTick(() => searchInput.value?.focus());
  } else {
    clearQuery();
  }
});

// ---------------------------------------------------------------- search
let timer = null;
let seq = 0;
const reset = () => { results.value = []; total.value = 0; categories.value = []; suggestions.value = []; relaxed.value = false; active.value = -1; searched.value = false; };
const run = async () => {
  const q = query.value.trim();
  const id = ++seq;
  loading.value = true;
  try {
    const { data } = await api.get('/public/search', { params: { q } });
    if (id !== seq) return; // an older request finished late
    results.value = data.data || [];
    total.value = data.total || 0;
    relaxed.value = !!data.relaxed;
    categories.value = data.categories || [];
    suggestions.value = data.suggestions || [];
    terms.value = (data.terms || []).filter((t) => /[a-z0-9]/i.test(t));
    active.value = -1;
    searched.value = true;
  } catch {
    if (id === seq) reset();
  } finally {
    if (id === seq) loading.value = false;
  }
};
const onInput = () => {
  clearTimeout(timer);
  if (query.value.trim().length < 2) { seq++; loading.value = false; reset(); return; }
  timer = setTimeout(run, 220);
};
const useTerm = (t) => { query.value = t; clearTimeout(timer); run(); searchInput.value?.focus(); };
const clearQuery = () => { query.value = ''; seq++; loading.value = false; reset(); };

const move = (d) => {
  const n = results.value.length;
  if (!n) return;
  // -1 = back in the text box; wraps around at both ends
  let next = active.value + d;
  if (next < -1) next = n - 1;
  if (next >= n) next = -1;
  active.value = next;
  document.getElementById(`sd-opt-${active.value}`)?.scrollIntoView({ block: 'nearest' });
};
const onEnter = () => {
  const p = results.value[active.value];
  if (p) {
    remember();
    emit('close');
    router.push(`/product/${p.slug}`);
    return;
  }
  viewAll();
};
// Enter / "view all": the shop page with the search applied and every filter available
const viewAll = () => {
  const q = query.value.trim();
  if (q.length < 2) return;
  remember();
  emit('close');
  router.push({ path: '/collections', query: { q } });
};

// ---------------------------------------------------------------- highlight matched words in names
const escapeRe = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
const highlight = (text) => {
  const words = terms.value.filter((t) => t.length >= 2).sort((a, b) => b.length - a.length);
  if (!words.length) return [{ text, hit: false }];
  const re = new RegExp(`(${words.map(escapeRe).join('|')})`, 'ig');
  return String(text).split(re).filter(Boolean).map((part) => ({ text: part, hit: words.some((w) => w.toLowerCase() === part.toLowerCase()) }));
};
</script>

<style scoped>
.sd-label { font-size: 12.5px; font-weight: 600; letter-spacing: .04em; color: #69736E; }
.sd-chip { display: inline-flex; align-items: center; gap: 6px; min-height: 40px; padding: 0 14px; border-radius: 999px; background: #fff; border: 1px solid #E5DED3; font-size: 13.5px; color: #111111; transition: border-color .2s, background-color .2s; }
.sd-chip:hover { border-color: #111111; }
.sd-chip-x { width: 28px; height: 28px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; color: #A89B8A; }
.sd-chip-x:hover { background: #F7F5F0; color: #111111; }
.sd-icon { min-width: 44px; height: 44px; display: inline-flex; align-items: center; justify-content: center; border-radius: 999px; color: #69736E; flex-shrink: 0; transition: color .2s, background-color .2s; }
.sd-icon:hover { color: #111111; background: #fff; }
</style>
