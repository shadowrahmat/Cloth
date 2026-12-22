<template>
  <div v-if="config" class="space-y-5">
    <PageHeader :title="config.label" :subtitle="config.description || ''">
      <template #actions>
        <button v-if="config.exportUrl" type="button" class="adm-btn" :disabled="exporting" @click="exportCsv"><Download :size="16" /> {{ exporting ? 'ডাউনলোড হচ্ছে…' : 'CSV ডাউনলোড' }}</button>
        <button v-if="config.canCreate !== false" type="button" class="adm-btn adm-btn-primary" @click="openCreate"><Plus :size="16" /> নতুন {{ config.singular }}</button>
      </template>
    </PageHeader>

    <div class="adm-card">
      <div class="p-4 border-b border-admin-border">
        <label class="relative block w-full lg:w-80">
          <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-admin-muted" />
          <input v-model="search" type="search" class="adm-input pl-9" :placeholder="config.searchPlaceholder || 'খুঁজুন…'" />
        </label>
      </div>

      <div v-if="loading" class="p-4 space-y-3">
        <div v-for="n in 4" :key="n" class="h-14 rounded-lg bg-admin-bg animate-pulse"></div>
      </div>

      <EmptyState v-else-if="!items.length" :icon="Inbox" :title="search ? 'কিছু পাওয়া যায়নি' : `এখনো কোনো ${config.singular} নেই`">
        <button v-if="!search && config.canCreate !== false" type="button" class="adm-btn adm-btn-primary" @click="openCreate"><Plus :size="16" /> নতুন {{ config.singular }}</button>
      </EmptyState>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-[13px]">
          <thead>
            <tr class="text-[11.5px] text-admin-muted border-b border-admin-border">
              <th v-for="c in config.columns" :key="c.key" class="py-3 px-4 font-semibold whitespace-nowrap">
                <button v-if="c.sortable" type="button" class="inline-flex items-center gap-1 hover:text-admin-text" @click="sortBy(c.key)">
                  {{ c.label }}
                  <ChevronUp v-if="sort.key === c.key && sort.dir === 'asc'" :size="13" />
                  <ChevronDown v-else-if="sort.key === c.key" :size="13" />
                </button>
                <template v-else>{{ c.label }}</template>
              </th>
              <th class="py-3 px-4"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-admin-border">
            <tr v-for="item in items" :key="item.id" :class="['cursor-pointer transition-colors', editing?.id === item.id ? 'bg-emerald-50' : 'hover:bg-admin-bg/60']" @click="openEdit(item)">
              <td v-for="c in config.columns" :key="c.key" class="py-3 px-4 align-middle">
                <img v-if="c.type === 'image' && item[c.key]" :src="item[c.key]" alt="" class="w-11 h-11 rounded-lg object-cover bg-admin-bg" loading="lazy" />
                <span v-else-if="c.type === 'image'" class="w-11 h-11 rounded-lg bg-admin-bg flex items-center justify-center text-admin-muted"><ImageOff :size="16" /></span>

                <span v-else-if="c.type === 'rating'" class="flex text-amber-500" :aria-label="`${item[c.key]} তারা`">
                  <Star v-for="n in 5" :key="n" :size="14" :fill="n <= item[c.key] ? 'currentColor' : 'none'" :class="n <= item[c.key] ? '' : 'text-slate-300'" />
                </span>

                <button v-else-if="c.type === 'boolean'" type="button" role="switch" :aria-checked="!!item[c.key]" :aria-label="c.label" :disabled="busy[`${item.id}:${c.key}`]"
                  :class="['relative inline-flex h-5 w-9 rounded-full transition-colors disabled:opacity-50', item[c.key] ? 'bg-admin-accent' : 'bg-slate-300']" @click.stop="toggle(item, c.key)">
                  <span :class="['absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all', item[c.key] ? 'left-[18px]' : 'left-0.5']"></span>
                </button>

                <span v-else-if="c.type === 'date'" class="text-admin-muted whitespace-nowrap">{{ dateText(item[c.key]) }}</span>
                <span v-else-if="c.type === 'money'" class="tabular-nums font-semibold">{{ item[c.key] != null && item[c.key] !== '' ? `৳${money(item[c.key])}` : '—' }}</span>
                <a v-else-if="c.type === 'url' && item[c.key]" :href="item[c.key]" target="_blank" rel="noopener" class="text-admin-sidebar hover:underline truncate block max-w-[220px]" @click.stop>{{ item[c.key].replace(/^https?:\/\//, '') }}</a>
                <span v-else-if="c.type === 'excerpt'" class="block max-w-[320px] truncate text-admin-muted">{{ item[c.key] }}</span>
                <template v-else>
                  <p class="font-medium text-admin-text">{{ item[c.key] ?? '—' }}</p>
                  <p v-if="c.sub && item[c.sub]" class="text-[12px] text-admin-muted">{{ item[c.sub] }}</p>
                </template>
              </td>
              <td class="py-3 px-4 text-right whitespace-nowrap">
                <button type="button" class="adm-btn adm-btn-ghost px-2" title="এডিট" @click.stop="openEdit(item)"><Pencil :size="15" /></button>
                <button type="button" class="adm-btn adm-btn-ghost adm-btn-danger px-2" title="মুছুন" @click.stop="remove(item)"><Trash2 :size="15" /></button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="meta && meta.last_page > 1" class="flex items-center justify-between gap-3 px-4 py-3 border-t border-admin-border text-[12.5px] text-admin-muted">
        <span>মোট {{ meta.total }}টির মধ্যে {{ (meta.current_page - 1) * meta.per_page + 1 }}–{{ Math.min(meta.current_page * meta.per_page, meta.total) }}</span>
        <div class="flex gap-1.5">
          <button type="button" class="adm-btn" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">আগের</button>
          <button type="button" class="adm-btn" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">পরের</button>
        </div>
      </div>
    </div>

    <SidePanel :open="panelOpen" :kicker="editing ? `${config.singular} এডিট` : `নতুন ${config.singular}`" :title="panelTitle" @close="closePanel">
      <p v-if="errorMsg" class="mb-4 rounded-lg bg-rose-50 px-3 py-2 text-[13px] text-rose-700">{{ errorMsg }}</p>
      <DynamicForm :key="formKey" form-id="resource-form" :fields="config.fields" :initial-data="formData" :errors="fieldErrors" @submit="save" />
      <template #footer>
        <button v-if="editing" type="button" class="adm-btn adm-btn-ghost adm-btn-danger mr-auto" @click="remove(editing)"><Trash2 :size="15" /> মুছুন</button>
        <button type="button" class="adm-btn" @click="closePanel">বাতিল</button>
        <button type="submit" form="resource-form" class="adm-btn adm-btn-primary" :disabled="saving">{{ saving ? 'সেভ হচ্ছে…' : 'সেভ করুন' }}</button>
      </template>
    </SidePanel>
  </div>

  <EmptyState v-else :icon="Inbox" title="এই পেজটি পাওয়া যায়নি" />
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Plus, Search, Download, Pencil, Trash2, Star, ImageOff, Inbox, ChevronUp, ChevronDown } from 'lucide-vue-next';
import PageHeader from '../../components/admin/ui/PageHeader.vue';
import EmptyState from '../../components/admin/ui/EmptyState.vue';
import SidePanel from '../../components/admin/ui/SidePanel.vue';
import DynamicForm from '../../components/admin/DynamicForm.vue';
import { getResourceConfig, RESOURCE_REDIRECTS } from '../../admin-resources';
import { useToastStore } from '../../stores/toast';
import api from '../../api';

const route = useRoute();
const router = useRouter();
const toast = useToastStore();

const resourceKey = computed(() => route.params.resource);
const config = computed(() => getResourceConfig(resourceKey.value));

const items = ref([]);
const meta = ref(null);
const loading = ref(true);
const search = ref('');
const sort = reactive({ key: '', dir: 'asc' });
const busy = reactive({});
const exporting = ref(false);

const panelOpen = ref(false);
const editing = ref(null);
const formData = ref({});
const formKey = ref(0);
const saving = ref(false);
const errorMsg = ref('');
const fieldErrors = ref({});

const panelTitle = computed(() => (editing.value ? editing.value[config.value?.titleKey] || `#${editing.value.id}` : config.value?.label || ''));
const money = (n) => Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });
const dateText = (d) => (d ? new Date(d).toLocaleDateString('bn-BD', { day: 'numeric', month: 'short', year: 'numeric' }) : '—');

async function load(page = 1) {
  if (!config.value) return;
  loading.value = true;
  try {
    const res = await api.get(config.value.endpoint, {
      params: { page, search: search.value || undefined, sort_by: sort.key || config.value.defaultSort || undefined, sort_direction: sort.dir },
    });
    items.value = res.data.data || [];
    meta.value = res.data.meta || null;
  } catch (err) {
    toast.error(err.response?.data?.message || 'লোড হয়নি');
  } finally {
    loading.value = false;
  }
}

function sortBy(key) {
  sort.dir = sort.key === key && sort.dir === 'asc' ? 'desc' : 'asc';
  sort.key = key;
  load(1);
}

let timer = null;
watch(search, () => { clearTimeout(timer); timer = setTimeout(() => load(1), 300); });

// The server validates every field on update, so a list switch sends the record's current values with the change.
const payloadFrom = (item) => Object.fromEntries(config.value.fields.map((f) => [f.name, item[f.name] ?? null]));

async function toggle(item, key) {
  const k = `${item.id}:${key}`;
  busy[k] = true;
  try {
    await api.put(`${config.value.endpoint}/${item.id}`, { ...payloadFrom(item), [key]: !item[key] });
    item[key] = !item[key];
  } catch (err) {
    toast.error(Object.values(err.response?.data?.errors || {}).flat()[0] || err.response?.data?.message || 'বদলানো যায়নি');
  } finally {
    delete busy[k];
  }
}

function openPanel(item) {
  editing.value = item;
  formData.value = item ? { ...item } : {};
  errorMsg.value = '';
  fieldErrors.value = {};
  formKey.value++;
  panelOpen.value = true;
}
const openCreate = () => openPanel(null);
async function openEdit(item) {
  openPanel(item);
  try {
    const full = (await api.get(`${config.value.endpoint}/${item.id}`)).data.data;
    if (editing.value?.id === item.id) {
      formData.value = { ...full };
      formKey.value++;
    }
  } catch { /* the list row is good enough to edit */ }
}
function closePanel() {
  panelOpen.value = false;
  editing.value = null;
}

async function save(data) {
  saving.value = true;
  errorMsg.value = '';
  fieldErrors.value = {};
  try {
    if (editing.value) await api.put(`${config.value.endpoint}/${editing.value.id}`, data);
    else await api.post(config.value.endpoint, data);
    toast.success(editing.value ? 'সেভ হয়েছে' : `নতুন ${config.value.singular} যোগ হয়েছে`);
    closePanel();
    load(meta.value?.current_page || 1);
  } catch (err) {
    const e = err.response?.data?.errors || {};
    fieldErrors.value = Object.fromEntries(Object.entries(e).map(([k, v]) => [k, v[0]]));
    if (e.slug) fieldErrors.value.slug = 'এই লিংক আগে থেকেই আছে, বা ঠিক নেই — শুধু ইংরেজি ছোট হাতের অক্ষর, সংখ্যা আর - দিন।';
    errorMsg.value = Object.keys(e).length ? 'কিছু তথ্য ঠিক করতে হবে' : (err.response?.data?.message || 'সেভ করা যায়নি');
  } finally {
    saving.value = false;
  }
}

async function remove(item) {
  const name = item[config.value.titleKey] || config.value.singular;
  if (!confirm(`“${name}” মুছে ফেলবেন? এটা ফেরানো যাবে না।`)) return;
  try {
    await api.delete(`${config.value.endpoint}/${item.id}`);
    toast.success('মুছে ফেলা হয়েছে');
    if (editing.value?.id === item.id) closePanel();
    load(meta.value?.current_page || 1);
  } catch (err) {
    toast.error(err.response?.data?.message || 'মুছে ফেলা যায়নি');
  }
}

async function exportCsv() {
  exporting.value = true;
  try {
    const res = await api.get(config.value.exportUrl, { responseType: 'blob' });
    const url = URL.createObjectURL(new Blob([res.data], { type: 'text/csv' }));
    Object.assign(document.createElement('a'), { href: url, download: `${resourceKey.value}-${new Date().toISOString().slice(0, 10)}.csv` }).click();
    URL.revokeObjectURL(url);
  } catch {
    toast.error('ডাউনলোড করা যায়নি');
  } finally {
    exporting.value = false;
  }
}

// ?new=1 or ?edit=ID (old create/edit links and Ctrl+K land here); old resource keys go to their own pages.
function applyRoute() {
  const redirect = RESOURCE_REDIRECTS[resourceKey.value];
  if (redirect) return router.replace(redirect);
  if (route.query.new) openCreate();
  else if (route.query.edit) openEdit({ id: Number(route.query.edit) });
  if (route.query.new || route.query.edit) router.replace({ query: {} });
}

watch(resourceKey, () => {
  closePanel();
  search.value = '';
  sort.key = '';
  load(1);
  applyRoute();
});
onMounted(() => { load(1); applyRoute(); });
</script>
