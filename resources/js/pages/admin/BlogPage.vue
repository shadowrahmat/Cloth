<template>
  <div class="space-y-5">
    <PageHeader title="ব্লগ" subtitle="স্টাইল গাইড, নতুন কালেকশনের গল্প, অফারের খবর লিখুন। ভালো লেখা Google থেকে নতুন গ্রাহক আনে।">
      <template #actions>
        <button type="button" class="adm-btn adm-btn-primary" @click="openNew"><PenLine :size="16" /> নতুন লেখা</button>
      </template>
    </PageHeader>

    <div class="adm-card">
      <div class="flex flex-col gap-3 p-4 border-b border-admin-border lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap gap-1.5">
          <button v-for="t in TABS" :key="t.key" type="button" @click="setStatus(t.key)" :class="['adm-chip px-3 py-1.5 text-[12px] transition-colors', status === t.key ? 'bg-admin-sidebar text-white' : 'bg-admin-bg text-admin-muted hover:text-admin-text']">{{ t.label }}</button>
        </div>
        <label class="relative w-full lg:w-72">
          <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-admin-muted" />
          <input v-model="search" type="search" class="adm-input pl-9" placeholder="লেখার শিরোনাম…" @input="debouncedLoad" />
        </label>
      </div>

      <div v-if="loading" class="p-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <div v-for="n in 3" :key="n" class="h-56 rounded-xl bg-admin-bg animate-pulse"></div>
      </div>
      <EmptyState v-else-if="!posts.length" :icon="Newspaper" :title="search || status ? 'কোনো লেখা পাওয়া যায়নি' : 'এখনো কোনো লেখা নেই'" text="যেমন: “ঈদে কোন পাঞ্জাবি মানাবে”, “গরমে আরামের ৫টি টি-শার্ট”।">
        <button type="button" class="adm-btn adm-btn-primary" @click="openNew"><PenLine :size="16" /> প্রথম লেখা লিখুন</button>
      </EmptyState>
      <div v-else class="p-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <article v-for="p in posts" :key="p.id" class="group rounded-xl border border-admin-border overflow-hidden bg-white flex flex-col">
          <button type="button" class="aspect-[16/9] bg-admin-bg overflow-hidden" @click="openEdit(p)">
            <img v-if="p.featured_image" :src="p.featured_image" alt="" class="w-full h-full object-cover transition-transform group-hover:scale-[1.03]" />
            <span v-else class="w-full h-full flex items-center justify-center text-admin-muted"><ImageOff :size="22" /></span>
          </button>
          <div class="p-3.5 flex-1 flex flex-col gap-1.5">
            <div class="flex items-center gap-2 text-[11.5px] text-admin-muted">
              <StatusBadge :status="postStatus(p)" />
              <span v-if="p.category">{{ p.category.name }}</span>
            </div>
            <button type="button" class="text-left font-semibold text-admin-text leading-snug hover:underline" @click="openEdit(p)">{{ p.title }}</button>
            <p class="text-[12px] text-admin-muted">{{ dateText(p.published_at || p.created_at) }} · {{ p.views_count || 0 }} বার পড়া হয়েছে</p>
            <div class="mt-auto pt-2 flex gap-1.5">
              <button type="button" class="adm-btn flex-1" @click="openEdit(p)"><Pencil :size="15" /> এডিট</button>
              <a v-if="postStatus(p) === 'published'" :href="`/blog/${p.slug}`" target="_blank" rel="noopener" class="adm-btn adm-btn-ghost px-2" title="সাইটে দেখুন"><ExternalLink :size="15" /></a>
              <button type="button" class="adm-btn adm-btn-ghost adm-btn-danger px-2" title="মুছুন" @click="remove(p)"><Trash2 :size="15" /></button>
            </div>
          </div>
        </article>
      </div>

      <div v-if="meta.last_page > 1" class="flex items-center justify-end gap-1.5 px-4 py-3 border-t border-admin-border">
        <button type="button" class="adm-btn" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">আগের</button>
        <button type="button" class="adm-btn" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">পরের</button>
      </div>
    </div>

    <ContentEditorShell
      :open="!!form"
      kind="ব্লগের লেখা"
      :title="form?.title"
      v-model:blocks="blocksModel"
      :dirty="dirty"
      :saving="saving"
      :view-url="form?.id && savedLive ? `/blog/${form.slug}` : ''"
      :revision-key="form?.id ? `blog:${form.id}` : ''"
      @restored="reopenAfterRestore"
      @save="save"
      @close="form = null"
    >
      <template #top>
        <input v-model="form.title" maxlength="255" class="w-full bg-transparent text-2xl font-bold text-admin-text placeholder:text-admin-muted/60 focus:outline-none" placeholder="লেখার শিরোনাম" />
        <p v-if="errors.title" class="adm-error">{{ errors.title }}</p>
        <textarea v-model="form.excerpt" rows="2" maxlength="500" class="w-full bg-transparent text-[15px] text-admin-muted placeholder:text-admin-muted/60 focus:outline-none resize-none" placeholder="এক-দুই লাইনে লেখাটা কী নিয়ে (ব্লগের তালিকায় দেখায়)"></textarea>
      </template>
      <template #preview-head>
        <header class="text-center mb-8">
          <p class="text-[10px] uppercase tracking-[0.2em] text-[#A89B8A]">{{ categoryName }}</p>
          <h1 class="mt-3 font-serif text-3xl sm:text-4xl text-[#111111] leading-tight">{{ form.title || 'লেখার শিরোনাম' }}</h1>
          <p v-if="form.excerpt" class="mt-4 text-sm text-[#111111]/70 font-light">{{ form.excerpt }}</p>
        </header>
        <img v-if="form.featured_image" :src="form.featured_image" alt="" class="w-full max-h-80 object-cover mb-8" />
      </template>
      <template #sidebar>
        <div>
          <span class="adm-label">প্রকাশ</span>
          <div class="grid grid-cols-3 gap-1.5">
            <button v-for="s in STATUSES" :key="s.value" type="button" @click="form.status = s.value" :class="['rounded-lg border px-2 py-2 text-[12px] font-semibold transition-colors', form.status === s.value ? 'border-admin-accent bg-emerald-50/60 text-admin-sidebar ring-2 ring-admin-accent/20' : 'border-admin-border text-admin-text hover:border-admin-muted']">{{ s.label }}</button>
          </div>
          <div v-if="form.status === 'scheduled'" class="mt-2">
            <label class="adm-label" for="bp-when">কখন প্রকাশ হবে</label>
            <input id="bp-when" v-model="form.published_at" type="datetime-local" class="adm-input" />
            <p v-if="errors.published_at" class="adm-error">{{ errors.published_at }}</p>
          </div>
        </div>
        <div>
          <span class="adm-label">কভার ছবি</span>
          <MediaPicker v-model="form.featured_image" />
        </div>
        <div>
          <label class="adm-label" for="bp-cat">ক্যাটাগরি</label>
          <div class="flex gap-2">
            <select id="bp-cat" v-model="form.category_id" class="adm-input">
              <option :value="null">— নেই —</option>
              <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <button type="button" class="adm-btn px-2.5" title="নতুন ক্যাটাগরি" @click="addCategory"><Plus :size="15" /></button>
          </div>
        </div>
        <div>
          <label class="adm-label" for="bp-slug">লেখার লিংক</label>
          <div class="flex items-center rounded-[9px] border border-[#D5DCD8] focus-within:border-admin-accent">
            <span class="pl-3 text-[12.5px] text-admin-muted">/blog/</span>
            <input id="bp-slug" v-model.trim="form.slug" class="flex-1 min-w-0 py-2 pr-3 bg-transparent text-[13px] font-mono focus:outline-none" placeholder="eid-panjabi-guide" @input="slugTouched = true" />
          </div>
          <p v-if="errors.slug" class="adm-error">{{ errors.slug }}</p>
          <p v-else class="adm-help">খালি রাখলে নিজে থেকে তৈরি হবে। শুধু ইংরেজি ছোট হাতের অক্ষর, সংখ্যা আর -।</p>
        </div>
        <details class="rounded-lg border border-admin-border">
          <summary class="px-3 py-2 text-[12.5px] font-semibold text-admin-text cursor-pointer select-none">গুগল ও শেয়ার (SEO)</summary>
          <div class="px-3 pb-3 space-y-2.5">
            <input v-model="form.seo_title" maxlength="255" class="adm-input" :placeholder="form.title || 'গুগলে শিরোনাম'" />
            <textarea v-model="form.seo_description" rows="3" maxlength="300" class="adm-input" :placeholder="form.excerpt || 'গুগলে ছোট বিবরণ'"></textarea>
          </div>
        </details>
      </template>
    </ContentEditorShell>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { Search, PenLine, Newspaper, ImageOff, Pencil, Trash2, ExternalLink, Plus } from 'lucide-vue-next';
import PageHeader from '../../components/admin/ui/PageHeader.vue';
import EmptyState from '../../components/admin/ui/EmptyState.vue';
import StatusBadge from '../../components/admin/StatusBadge.vue';
import MediaPicker from '../../components/admin/MediaPicker.vue';
import ContentEditorShell from '../../components/admin/ContentEditorShell.vue';
import { useToastStore } from '../../stores/toast';
import { useAdminDeepLink } from '../../composables/useAdminDeepLink';
import api from '../../api';

const toast = useToastStore();
const TABS = [{ key: '', label: 'সব' }, { key: 'published', label: 'প্রকাশিত' }, { key: 'draft', label: 'ড্রাফট' }, { key: 'scheduled', label: 'নির্ধারিত সময়ে' }];
const STATUSES = [{ value: 'draft', label: 'ড্রাফট' }, { value: 'published', label: 'প্রকাশ করুন' }, { value: 'scheduled', label: 'পরে প্রকাশ' }];

const posts = ref([]);
const categories = ref([]);
const meta = ref({ current_page: 1, last_page: 1 });
const loading = ref(true);
const search = ref('');
const status = ref('');

const form = ref(null);
const snapshot = ref('');
const saving = ref(false);
const errors = ref({});
const slugTouched = ref(false);
const savedLive = ref(false);

const blocksModel = computed({ get: () => form.value?.blocks || [], set: (v) => { form.value.blocks = v; } });
const dirty = computed(() => !!form.value && JSON.stringify(form.value) !== snapshot.value);
const categoryName = computed(() => categories.value.find((c) => c.id === form.value?.category_id)?.name || '');
const dateText = (d) => (d ? new Date(d).toLocaleDateString('bn-BD', { day: 'numeric', month: 'short', year: 'numeric' }) : '');
const slugify = (s = '') => s.toLowerCase().normalize('NFKD').replace(/[^a-z0-9\s-]/g, '').trim().replace(/[\s-]+/g, '-').replace(/^-|-$/g, '');
const toLocalInput = (d) => (d ? new Date(new Date(d).getTime() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 16) : '');
const postStatus = (p) => (p.status === 'scheduled' && p.published_at && new Date(p.published_at) <= new Date() ? 'published' : p.status);

watch(() => form.value?.title, (t) => {
  if (form.value && !form.value.id && !slugTouched.value) form.value.slug = slugify(t);
});

async function load(page = 1) {
  loading.value = true;
  try {
    const res = await api.get('/admin/blog', { params: { page, status: status.value || undefined, search: search.value || undefined } });
    const p = res.data.data.posts || {};
    posts.value = p.data || [];
    meta.value = { current_page: p.current_page || 1, last_page: p.last_page || 1 };
    categories.value = res.data.data.categories || [];
  } catch (err) {
    toast.error(err.response?.data?.message || 'ব্লগ লোড হয়নি');
  } finally {
    loading.value = false;
  }
}

let timer = null;
const debouncedLoad = () => { clearTimeout(timer); timer = setTimeout(() => load(1), 300); };
const setStatus = (key) => { status.value = key; load(1); };

function start(data) {
  form.value = data;
  snapshot.value = JSON.stringify(data);
  errors.value = {};
  slugTouched.value = !!data.id;
  savedLive.value = !!data.id && postStatus(data) === 'published';
}
const openNew = () => start({ title: '', slug: '', excerpt: '', featured_image: '', category_id: null, status: 'draft', published_at: '', seo_title: '', seo_description: '', blocks: [] });
const openEdit = (p) => start({
  id: p.id, title: p.title, slug: p.slug, excerpt: p.excerpt || '', featured_image: p.featured_image || '', category_id: p.category_id || null,
  status: p.status, published_at: toLocalInput(p.published_at), seo_title: p.seo_title || '', seo_description: p.seo_description || '', blocks: p.blocks || [],
});

// after restoring an earlier version, reload the list and reopen the post with the restored text
async function reopenAfterRestore() {
  const id = form.value?.id;
  await load(meta.value.current_page || 1);
  const p = posts.value.find((x) => x.id === id);
  if (p) openEdit(p);
}

async function save() {
  const f = form.value;
  errors.value = {};
  if (!f.title.trim()) errors.value.title = 'শিরোনাম দিন।';
  if (f.slug && !/^[a-z0-9]+(-[a-z0-9]+)*$/.test(f.slug)) errors.value.slug = 'শুধু ইংরেজি ছোট হাতের অক্ষর, সংখ্যা আর - দিন।';
  if (f.status === 'scheduled' && !f.published_at) errors.value.published_at = 'কখন প্রকাশ হবে, তারিখ দিন।';
  if (Object.keys(errors.value).length) return toast.error('কিছু তথ্য ঠিক করতে হবে');

  saving.value = true;
  try {
    const payload = {
      title: f.title, slug: f.slug || null, excerpt: f.excerpt || null, featured_image: f.featured_image || null, category_id: f.category_id,
      status: f.status, published_at: f.published_at ? new Date(f.published_at).toISOString() : null,
      seo_title: f.seo_title || null, seo_description: f.seo_description || null, blocks: f.blocks,
    };
    const res = f.id ? await api.put(`/admin/blog/${f.id}`, payload) : await api.post('/admin/blog', payload);
    const saved = res.data.data;
    Object.assign(f, { id: saved.id, slug: saved.slug, blocks: saved.blocks || [], published_at: toLocalInput(saved.published_at) });
    snapshot.value = JSON.stringify(f);
    savedLive.value = postStatus(saved) === 'published';
    toast.success(savedLive.value ? 'লেখা সেভ হয়েছে — সাইটে দেখা যাচ্ছে' : 'লেখা সেভ হয়েছে');
    load(meta.value.current_page);
  } catch (err) {
    const e = err.response?.data?.errors || {};
    if (e.slug) errors.value.slug = 'এই লিংকে আগে থেকেই একটা লেখা আছে, অন্য লিংক দিন।';
    toast.error(Object.keys(e).length ? 'কিছু তথ্য ঠিক করতে হবে' : (err.response?.data?.message || 'সেভ করা যায়নি'));
  } finally {
    saving.value = false;
  }
}

async function addCategory() {
  const name = prompt('নতুন ক্যাটাগরির নাম');
  if (!name?.trim()) return;
  try {
    const slug = slugify(name) || `category-${Date.now().toString(36)}`;
    const res = await api.post('/admin/resources/blog-categories', { name: name.trim(), slug, is_active: true });
    categories.value.push(res.data.data);
    form.value.category_id = res.data.data.id;
  } catch (err) {
    toast.error(err.response?.data?.message || 'ক্যাটাগরি যোগ হয়নি');
  }
}

async function remove(p) {
  if (!confirm(`“${p.title}” লেখাটি মুছে ফেলবেন? এটা ফেরানো যাবে না।`)) return;
  try {
    await api.delete(`/admin/blog/${p.id}`);
    toast.success('লেখা মুছে ফেলা হয়েছে');
    load(meta.value.current_page);
  } catch (err) {
    toast.error(err.response?.data?.message || 'মুছে ফেলা যায়নি');
  }
}

onMounted(() => load());
useAdminDeepLink({ search, onNew: openNew, reload: () => load(1) });
</script>
