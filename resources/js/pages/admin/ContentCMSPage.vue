<template>
  <div class="space-y-5">
    <PageHeader title="পেজ ও পলিসি" subtitle="শিপিং ও রিটার্ন পলিসি, সাইজ গাইড, শর্তাবলি — এমন আলাদা পেজ। ব্লক দিয়ে সাজান: শিরোনাম, লেখা, ছবি, প্রশ্ন-উত্তর, বোতাম।">
      <template #actions>
        <button type="button" class="adm-btn adm-btn-primary" @click="openNew"><Plus :size="16" /> নতুন পেজ</button>
      </template>
    </PageHeader>

    <div class="adm-card">
      <div v-if="loading" class="p-4 space-y-3">
        <div v-for="n in 4" :key="n" class="h-14 rounded-lg bg-admin-bg animate-pulse"></div>
      </div>
      <EmptyState v-else-if="!pages.length" :icon="FileText" title="এখনো কোনো পেজ নেই" text="যেমন: শিপিং ও রিটার্ন পলিসি, সাইজ গাইড, প্রাইভেসি পলিসি।">
        <button type="button" class="adm-btn adm-btn-primary" @click="openNew"><Plus :size="16" /> প্রথম পেজ বানান</button>
      </EmptyState>
      <ul v-else class="divide-y divide-admin-border">
        <li v-for="p in pages" :key="p.id" class="flex items-center gap-3 px-4 py-3 hover:bg-admin-bg/60">
          <span class="w-9 h-9 rounded-lg bg-emerald-50 text-admin-sidebar flex items-center justify-center shrink-0"><FileText :size="17" /></span>
          <button type="button" class="flex-1 min-w-0 text-left" @click="openEdit(p)">
            <p class="font-semibold text-admin-text truncate">{{ p.title }}</p>
            <p class="text-[12px] text-admin-muted font-mono truncate">/pages/{{ p.slug }}</p>
          </button>
          <StatusBadge :status="p.is_active ? 'published' : 'draft'" />
          <a :href="`/pages/${p.slug}`" target="_blank" rel="noopener" class="adm-btn adm-btn-ghost px-2" title="সাইটে দেখুন"><ExternalLink :size="15" /></a>
          <button type="button" class="adm-btn" @click="openEdit(p)"><Pencil :size="15" /> এডিট</button>
          <button type="button" class="adm-btn adm-btn-ghost adm-btn-danger px-2" title="মুছুন" @click="remove(p)"><Trash2 :size="15" /></button>
        </li>
      </ul>
    </div>

    <ContentEditorShell
      :open="!!form"
      kind="পেজ"
      :title="form?.title"
      v-model:blocks="blocksModel"
      :dirty="dirty"
      :saving="saving"
      :view-url="form?.id && savedActive ? `/pages/${form.slug}` : ''"
      :revision-key="form?.id ? `page:${form.id}` : ''"
      @save="save"
      @close="form = null"
      @restored="openEdit({ id: form.id }); load()"
    >
      <template #top>
        <input v-model="form.title" maxlength="255" class="w-full bg-transparent text-2xl font-bold text-admin-text placeholder:text-admin-muted/60 focus:outline-none" placeholder="পেজের নাম, যেমন: শিপিং ও রিটার্ন পলিসি" />
        <p v-if="errors.title" class="adm-error">{{ errors.title }}</p>
      </template>
      <template #preview-head>
        <h1 class="font-serif text-3xl sm:text-4xl text-[#111111] pb-6 mb-8 border-b border-[#D8CCBC]/40">{{ form.title || 'পেজের নাম' }}</h1>
      </template>
      <template #sidebar>
        <div>
          <span class="adm-label">অবস্থা</span>
          <label class="flex items-center justify-between gap-3 rounded-lg border border-admin-border px-3 py-2.5 cursor-pointer">
            <span class="text-[13px]">{{ form.is_active ? 'সাইটে প্রকাশিত' : 'ড্রাফট (লুকানো)' }}</span>
            <input v-model="form.is_active" type="checkbox" class="w-4 h-4 accent-admin-sidebar" />
          </label>
        </div>
        <div>
          <label class="adm-label" for="pg-slug">পেজের লিংক</label>
          <div class="flex items-center rounded-[9px] border border-[#D5DCD8] focus-within:border-admin-accent">
            <span class="pl-3 text-[12.5px] text-admin-muted">/pages/</span>
            <input id="pg-slug" v-model.trim="form.slug" class="flex-1 min-w-0 py-2 pr-3 bg-transparent text-[13px] font-mono focus:outline-none" placeholder="shipping-returns" @input="slugTouched = true" />
          </div>
          <p v-if="errors.slug" class="adm-error">{{ errors.slug }}</p>
          <p v-else class="adm-help">শুধু ইংরেজি ছোট হাতের অক্ষর, সংখ্যা আর - । প্রকাশের পর বদলালে পুরনো লিংক কাজ করবে না।</p>
        </div>
        <details class="rounded-lg border border-admin-border" open>
          <summary class="px-3 py-2 text-[12.5px] font-semibold text-admin-text cursor-pointer select-none">গুগল ও শেয়ার (SEO)</summary>
          <div class="px-3 pb-3 space-y-2.5">
            <div>
              <label class="adm-label" for="pg-seo-t">গুগলে শিরোনাম</label>
              <input id="pg-seo-t" v-model="form.seo_title" maxlength="255" class="adm-input" :placeholder="form.title" />
            </div>
            <div>
              <label class="adm-label" for="pg-seo-d">গুগলে ছোট বিবরণ</label>
              <textarea id="pg-seo-d" v-model="form.seo_description" rows="3" maxlength="300" class="adm-input" placeholder="১৫০–১৬০ অক্ষরে পেজটা কী নিয়ে"></textarea>
              <p class="adm-help">{{ (form.seo_description || '').length }}/১৬০</p>
            </div>
          </div>
        </details>
      </template>
    </ContentEditorShell>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { Plus, FileText, Pencil, Trash2, ExternalLink } from 'lucide-vue-next';
import PageHeader from '../../components/admin/ui/PageHeader.vue';
import EmptyState from '../../components/admin/ui/EmptyState.vue';
import StatusBadge from '../../components/admin/StatusBadge.vue';
import ContentEditorShell from '../../components/admin/ContentEditorShell.vue';
import { useToastStore } from '../../stores/toast';
import { useAdminDeepLink } from '../../composables/useAdminDeepLink';
import api from '../../api';

const toast = useToastStore();
const pages = ref([]);
const loading = ref(true);
const form = ref(null);
const snapshot = ref('');
const saving = ref(false);
const errors = ref({});
const slugTouched = ref(false);
const savedActive = ref(false);

const blocksModel = computed({
  get: () => form.value?.blocks || [],
  set: (v) => { form.value.blocks = v; },
});
const serialize = (f) => JSON.stringify(f && { ...f, blocks: f.blocks });
const dirty = computed(() => !!form.value && serialize(form.value) !== snapshot.value);
const slugify = (s = '') => s.toLowerCase().normalize('NFKD').replace(/[^a-z0-9\s-]/g, '').trim().replace(/[\s-]+/g, '-').replace(/^-|-$/g, '');

watch(() => form.value?.title, (t) => {
  if (form.value && !form.value.id && !slugTouched.value) form.value.slug = slugify(t);
});

async function load() {
  loading.value = true;
  try {
    pages.value = (await api.get('/admin/resources/pages', { params: { per_page: -1 } })).data.data || [];
  } catch (err) {
    toast.error(err.response?.data?.message || 'পেজ লোড হয়নি');
  } finally {
    loading.value = false;
  }
}

function start(data) {
  form.value = data;
  snapshot.value = serialize(data);
  errors.value = {};
  slugTouched.value = !!data.id;
  savedActive.value = !!data.is_active;
}

function openNew() {
  start({ title: '', slug: '', is_active: true, seo_title: '', seo_description: '', template: 'default', blocks: [] });
}

async function openEdit(p) {
  try {
    const full = (await api.get(`/admin/resources/pages/${p.id}`)).data.data;
    start({ id: full.id, title: full.title, slug: full.slug, is_active: !!full.is_active, seo_title: full.seo_title || '', seo_description: full.seo_description || '', template: full.template || 'default', blocks: full.blocks || [] });
  } catch (err) {
    toast.error(err.response?.data?.message || 'পেজ খোলা যায়নি');
  }
}

async function save() {
  const f = form.value;
  errors.value = {};
  if (!f.title.trim()) errors.value.title = 'পেজের নাম দিন।';
  if (!/^[a-z0-9]+(-[a-z0-9]+)*$/.test(f.slug || '')) errors.value.slug = 'লিংক দিন — শুধু ইংরেজি ছোট হাতের অক্ষর, সংখ্যা আর -';
  if (Object.keys(errors.value).length) return toast.error('কিছু তথ্য ঠিক করতে হবে');

  saving.value = true;
  try {
    const payload = { title: f.title, slug: f.slug, is_active: f.is_active, seo_title: f.seo_title || null, seo_description: f.seo_description || null, template: f.template, blocks: f.blocks };
    const res = f.id ? await api.put(`/admin/resources/pages/${f.id}`, payload) : await api.post('/admin/resources/pages', payload);
    const saved = res.data.data;
    f.id = saved.id;
    f.blocks = saved.blocks || [];
    snapshot.value = serialize(f);
    savedActive.value = !!saved.is_active;
    toast.success(saved.is_active ? 'পেজ সেভ হয়েছে — সাইটে দেখা যাচ্ছে' : 'পেজ সেভ হয়েছে (ড্রাফট)');
    load();
  } catch (err) {
    const e = err.response?.data?.errors || {};
    if (e.slug) errors.value.slug = 'এই লিংকে আগে থেকেই একটা পেজ আছে, অন্য লিংক দিন।';
    toast.error(Object.keys(e).length ? 'কিছু তথ্য ঠিক করতে হবে' : (err.response?.data?.message || 'সেভ করা যায়নি'));
  } finally {
    saving.value = false;
  }
}

async function remove(p) {
  if (!confirm(`“${p.title}” পেজটি মুছে ফেলবেন? এর লিংক আর কাজ করবে না।`)) return;
  try {
    await api.delete(`/admin/resources/pages/${p.id}`);
    toast.success('পেজ মুছে ফেলা হয়েছে');
    load();
  } catch (err) {
    toast.error(err.response?.data?.message || 'মুছে ফেলা যায়নি');
  }
}

onMounted(load);
useAdminDeepLink({ onNew: openNew });
</script>
