<template>
  <div class="space-y-5">
    <PageHeader title="মিডিয়া লাইব্রেরি" subtitle="সব ছবি এক জায়গায়। ফোল্ডারে গুছিয়ে রাখুন, নাম ও বিবরণ দিন, আর দেখুন কোন ছবি কোথায় ব্যবহার হচ্ছে। বড় ছবি আপলোডের সময় নিজে থেকে ছোট হয়ে যায়।">
      <template #actions>
        <label class="adm-btn adm-btn-primary cursor-pointer">
          <Upload :size="16" /> {{ uploading ? `আপলোড হচ্ছে… ${uploadDone}/${uploadTotal}` : 'ছবি আপলোড' }}
          <input type="file" multiple accept="image/jpeg,image/png,image/webp,image/gif,image/avif,.pdf,.doc,.docx" class="hidden" :disabled="uploading" @change="onPick" />
        </label>
      </template>
    </PageHeader>

    <div class="grid gap-5 lg:grid-cols-[220px_1fr]">
      <!-- Folders -->
      <aside class="adm-card p-2 h-fit lg:sticky lg:top-20">
        <p class="px-2 pt-1 pb-2 text-[11.5px] font-semibold text-admin-muted">ফোল্ডার</p>
        <button v-for="f in folderList" :key="f.key" type="button" @click="setFolder(f.key)" @dragover.prevent @drop="dropOnFolder(f.key)"
          :class="['w-full flex items-center gap-2 rounded-lg px-2.5 py-2 text-[13px] text-left transition-colors', folder === f.key ? 'bg-admin-sidebar text-white' : 'text-admin-text hover:bg-admin-bg']">
          <component :is="f.icon" :size="15" class="shrink-0" />
          <span class="flex-1 truncate">{{ f.label }}</span>
          <span :class="['text-[11.5px] tabular-nums', folder === f.key ? 'text-white/70' : 'text-admin-muted']">{{ f.count }}</span>
        </button>
        <button type="button" class="mt-1 w-full flex items-center gap-2 rounded-lg px-2.5 py-2 text-[13px] text-admin-sidebar hover:bg-emerald-50" @click="newFolder">
          <FolderPlus :size="15" /> নতুন ফোল্ডার
        </button>
        <p class="mt-3 px-2.5 pb-1 text-[11.5px] text-admin-muted">মোট {{ summary.count }}টি ফাইল · {{ sizeText(summary.size) }}</p>
      </aside>

      <div class="space-y-4 min-w-0">
        <!-- Drop zone -->
        <div
          :class="['rounded-xl border-2 border-dashed px-4 py-5 text-center transition-colors', dragging ? 'border-admin-accent bg-emerald-50' : 'border-admin-border bg-white']"
          @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="onDrop"
        >
          <p class="text-[13px] text-admin-text"><UploadCloud :size="18" class="inline -mt-0.5 text-admin-muted" /> ছবি এখানে টেনে এনে ছাড়ুন
            <span class="text-admin-muted">— যাবে “{{ uploadTargetLabel }}” ফোল্ডারে</span></p>
          <p class="text-[11.5px] text-admin-muted mt-0.5">JPG, PNG, WebP, GIF, PDF · প্রতিটি সর্বোচ্চ ২০ MB · ২০০০ পিক্সেলের বড় ছবি নিজে থেকে ছোট হবে</p>
        </div>

        <div class="adm-card">
          <div class="flex flex-col gap-2 p-3 border-b border-admin-border lg:flex-row lg:items-center">
            <label class="relative flex-1">
              <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-admin-muted" />
              <input v-model="search" type="search" class="adm-input pl-9" placeholder="নাম দিয়ে খুঁজুন…" @input="debouncedLoad" />
            </label>
            <select v-model="sort" class="adm-input lg:w-44" @change="load(1)">
              <option value="newest">নতুন আগে</option>
              <option value="oldest">পুরনো আগে</option>
              <option value="largest">বড় ফাইল আগে</option>
              <option value="name">নাম (A–Z)</option>
            </select>
            <label class="inline-flex items-center gap-2 text-[13px] text-admin-text whitespace-nowrap cursor-pointer select-none px-1">
              <input v-model="unused" type="checkbox" class="w-4 h-4 accent-admin-sidebar" @change="load(1)" /> শুধু অব্যবহৃত
            </label>
          </div>

          <!-- Bulk bar -->
          <div v-if="selected.length" class="flex flex-wrap items-center gap-2 px-3 py-2 bg-emerald-50/70 border-b border-admin-border text-[13px]">
            <span class="font-semibold text-admin-sidebar">{{ selected.length }}টি বাছাই করা</span>
            <select v-model="moveTarget" class="adm-input w-auto py-1.5" @change="bulkMove">
              <option value="" disabled>ফোল্ডারে সরান…</option>
              <option value="_none">কোনো ফোল্ডার নয়</option>
              <option v-for="f in folders" :key="f.folder" :value="f.folder">{{ f.folder }}</option>
              <option value="__new">+ নতুন ফোল্ডার</option>
            </select>
            <button type="button" class="adm-btn adm-btn-danger py-1.5" @click="bulkDelete"><Trash2 :size="15" /> মুছুন</button>
            <button type="button" class="adm-btn adm-btn-ghost py-1.5 ml-auto" @click="selected = []">বাছাই বাতিল</button>
          </div>

          <div v-if="loading" class="p-3 grid gap-3 grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6">
            <div v-for="n in 12" :key="n" class="aspect-square rounded-lg bg-admin-bg animate-pulse"></div>
          </div>
          <EmptyState v-else-if="!files.length" :icon="Images" :title="unused ? 'অব্যবহৃত কোনো ফাইল নেই' : 'এখানে কোনো ফাইল নেই'" :text="unused ? 'দারুণ — সব ছবি কোথাও না কোথাও ব্যবহার হচ্ছে।' : 'ওপরের বক্সে ছবি টেনে আনুন বা “ছবি আপলোড” চাপুন।'" />
          <div v-else class="p-3 grid gap-3 grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6">
            <div v-for="f in files" :key="f.id" draggable="true" @dragstart="dragIds = selected.includes(f.id) ? [...selected] : [f.id]"
              :class="['group relative rounded-lg border overflow-hidden bg-admin-bg transition-shadow', selected.includes(f.id) ? 'border-admin-accent ring-2 ring-admin-accent/30' : 'border-admin-border hover:shadow-md']">
              <button type="button" class="block w-full aspect-square" :title="f.name" @click="openDetail(f)">
                <img v-if="isImage(f)" :src="f.url" :alt="f.alt_text || ''" loading="lazy" class="w-full h-full object-cover" />
                <span v-else class="w-full h-full flex flex-col items-center justify-center gap-1 text-admin-muted"><FileText :size="26" /><span class="text-[11px] uppercase">{{ ext(f) }}</span></span>
              </button>
              <label class="absolute top-1.5 left-1.5 w-6 h-6 rounded-md bg-white/90 shadow flex items-center justify-center cursor-pointer" :class="selected.includes(f.id) ? '' : 'opacity-0 group-hover:opacity-100 focus-within:opacity-100'">
                <input type="checkbox" :value="f.id" v-model="selected" class="w-4 h-4 accent-admin-sidebar" :aria-label="`${f.name} বাছাই`" />
              </label>
              <div class="px-2 py-1.5 bg-white border-t border-admin-border">
                <p class="text-[12px] text-admin-text truncate">{{ f.name }}</p>
                <p class="text-[11px] text-admin-muted">{{ sizeText(f.size) }}<template v-if="f.width"> · {{ f.width }}×{{ f.height }}</template></p>
              </div>
            </div>
          </div>

          <div v-if="meta.last_page > 1" class="flex items-center justify-between gap-3 px-4 py-3 border-t border-admin-border text-[12.5px] text-admin-muted">
            <span>মোট {{ meta.total }}টির মধ্যে {{ rangeFrom }}–{{ rangeTo }}</span>
            <div class="flex gap-1.5">
              <button type="button" class="adm-btn" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">আগের</button>
              <button type="button" class="adm-btn" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">পরের</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Details -->
    <BaseModal :is-open="!!detail" :title="detail?.name || ''" size="xl" @close="detail = null">
      <div v-if="detail" class="grid gap-5 md:grid-cols-[1fr_320px]">
        <div class="rounded-xl bg-admin-bg flex items-center justify-center min-h-[280px] overflow-hidden">
          <img v-if="isImage(detail)" :src="detail.url" :alt="detail.alt_text || ''" class="max-h-[60vh] w-auto object-contain" />
          <a v-else :href="detail.url" target="_blank" rel="noopener" class="adm-btn"><FileText :size="16" /> ফাইল খুলুন</a>
        </div>
        <div class="space-y-4">
          <form id="media-form" class="space-y-3" @submit.prevent="saveDetail">
            <div>
              <label class="adm-label" for="md-name">নাম</label>
              <input id="md-name" v-model="detailForm.name" maxlength="255" required class="adm-input" />
            </div>
            <div>
              <label class="adm-label" for="md-alt">ছবিতে কী আছে (alt লেখা)</label>
              <input id="md-alt" v-model="detailForm.alt_text" maxlength="255" class="adm-input" placeholder="যেমন: কালো পাঞ্জাবি পরা মডেল" />
              <p class="adm-help">Google আর দৃষ্টিহীন গ্রাহকরা এই লেখা দিয়ে ছবি বোঝে।</p>
            </div>
            <div>
              <label class="adm-label" for="md-folder">ফোল্ডার</label>
              <input id="md-folder" v-model="detailForm.folder" list="media-folders" maxlength="100" class="adm-input" placeholder="কোনো ফোল্ডার নয়" />
              <datalist id="media-folders"><option v-for="f in folders" :key="f.folder" :value="f.folder" /></datalist>
            </div>
          </form>
          <dl class="grid grid-cols-2 gap-y-1.5 text-[12.5px]">
            <dt class="text-admin-muted">মাপ</dt><dd class="text-admin-text">{{ sizeText(detail.size) }}<template v-if="detail.width"> · {{ detail.width }}×{{ detail.height }}</template></dd>
            <dt class="text-admin-muted">আপলোড</dt><dd class="text-admin-text">{{ dateText(detail.created_at) }}</dd>
            <dt v-if="detail.uploader" class="text-admin-muted">কে আপলোড করেছেন</dt><dd v-if="detail.uploader" class="text-admin-text">{{ detail.uploader.name }}</dd>
          </dl>
          <div class="flex gap-1.5">
            <button type="button" class="adm-btn flex-1" @click="copyUrl(detail.url)"><LinkIcon :size="15" /> লিংক কপি</button>
            <button v-if="isImage(detail) && !detail.mime_type?.includes('webp')" type="button" class="adm-btn flex-1" :disabled="optimizing" @click="optimize(detail)"><Zap :size="15" /> {{ optimizing ? 'হচ্ছে…' : 'WebP বানান' }}</button>
          </div>

          <div>
            <p class="adm-label">কোথায় ব্যবহার হচ্ছে</p>
            <p v-if="usageLoading" class="text-[12.5px] text-admin-muted">খোঁজা হচ্ছে…</p>
            <p v-else-if="!usage.length" class="text-[12.5px] text-admin-muted">কোথাও ব্যবহার হচ্ছে না — দরকার না থাকলে মুছে জায়গা খালি করতে পারেন।</p>
            <ul v-else class="space-y-1">
              <li v-for="(u, i) in usage" :key="i" class="text-[12.5px]">
                <span class="adm-chip bg-admin-bg text-admin-muted mr-1">{{ u.type }}</span>
                <router-link v-if="u.link" :to="u.link" class="text-admin-text hover:underline" @click="detail = null">{{ u.name }}</router-link>
                <span v-else class="text-admin-text">{{ u.name }}</span>
              </li>
            </ul>
          </div>
        </div>
      </div>
      <template #footer>
        <button type="button" class="adm-btn adm-btn-ghost adm-btn-danger mr-auto" @click="removeOne(detail)"><Trash2 :size="15" /> মুছুন</button>
        <button type="button" class="adm-btn" @click="detail = null">বন্ধ করুন</button>
        <button type="submit" form="media-form" class="adm-btn adm-btn-primary" :disabled="savingDetail">{{ savingDetail ? 'সেভ হচ্ছে…' : 'সেভ করুন' }}</button>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { Upload, UploadCloud, Search, Trash2, Images, FileText, Folder, FolderOpen, FolderPlus, Inbox, Link as LinkIcon, Zap } from 'lucide-vue-next';
import PageHeader from '../../components/admin/ui/PageHeader.vue';
import EmptyState from '../../components/admin/ui/EmptyState.vue';
import BaseModal from '../../components/admin/BaseModal.vue';
import { useToastStore } from '../../stores/toast';
import { useAdminDeepLink } from '../../composables/useAdminDeepLink';
import api from '../../api';

const toast = useToastStore();

const files = ref([]);
const folders = ref([]);
const extraFolders = ref([]); // created in this session, before any file is moved in
const summary = ref({ count: 0, size: 0, no_folder: 0 });
const meta = ref({ current_page: 1, last_page: 1, total: 0, per_page: 48 });
const loading = ref(true);
const search = ref('');
const sort = ref('newest');
const unused = ref(false);
const folder = ref('');
const selected = ref([]);
const moveTarget = ref('');
const dragging = ref(false);
const dragIds = ref([]);
const uploading = ref(false);
const uploadDone = ref(0);
const uploadTotal = ref(0);

const detail = ref(null);
const detailForm = ref({ name: '', alt_text: '', folder: '' });
const savingDetail = ref(false);
const usage = ref([]);
const usageLoading = ref(false);
const optimizing = ref(false);

const folderList = computed(() => [
  { key: '', label: 'সব ফাইল', icon: Images, count: summary.value.count },
  { key: '_none', label: 'ফোল্ডার ছাড়া', icon: Inbox, count: summary.value.no_folder },
  ...folders.value.map((f) => ({ key: f.folder, label: f.folder, icon: folder.value === f.folder ? FolderOpen : Folder, count: f.count })),
  ...extraFolders.value.filter((n) => !folders.value.some((f) => f.folder === n)).map((n) => ({ key: n, label: n, icon: Folder, count: 0 })),
]);
const uploadTargetLabel = computed(() => (folder.value && folder.value !== '_none' ? folder.value : 'ফোল্ডার ছাড়া'));
const rangeFrom = computed(() => (meta.value.current_page - 1) * meta.value.per_page + 1);
const rangeTo = computed(() => Math.min(meta.value.current_page * meta.value.per_page, meta.value.total));

const isImage = (f) => (f.mime_type || '').startsWith('image/');
const ext = (f) => (f.file_name || '').split('.').pop();
const sizeText = (b) => (b >= 1048576 ? `${(b / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round((b || 0) / 1024))} KB`);
const dateText = (d) => new Date(d).toLocaleDateString('bn-BD', { day: 'numeric', month: 'short', year: 'numeric' });

async function load(page = 1) {
  loading.value = true;
  selected.value = [];
  try {
    const res = await api.get('/admin/media', { params: { page, per_page: 48, search: search.value || undefined, sort: sort.value, unused: unused.value ? 1 : undefined, folder: folder.value || undefined } });
    files.value = res.data.data || [];
    meta.value = res.data.meta || meta.value;
    folders.value = res.data.folders || [];
    summary.value = res.data.summary || summary.value;
  } catch (err) {
    toast.error(err.response?.data?.message || 'মিডিয়া লোড হয়নি');
  } finally {
    loading.value = false;
  }
}

let timer = null;
const debouncedLoad = () => { clearTimeout(timer); timer = setTimeout(() => load(1), 300); };
const setFolder = (key) => { folder.value = key; load(1); };

function askFolderName() {
  const name = prompt('ফোল্ডারের নাম (যেমন: পাঞ্জাবি, ব্যানার, ঈদ ২০২৭)');
  return name?.trim().slice(0, 100) || null;
}
function newFolder() {
  const name = askFolderName();
  if (!name) return;
  extraFolders.value.push(name);
  folder.value = name;
  load(1);
}

// Upload in small batches so one huge file doesn't hold up the rest.
async function upload(list) {
  const items = [...list].filter(Boolean);
  if (!items.length) return;
  uploading.value = true;
  uploadDone.value = 0;
  uploadTotal.value = items.length;
  const target = folder.value && folder.value !== '_none' ? folder.value : '';
  let failed = 0;
  for (let i = 0; i < items.length; i += 4) {
    const fd = new FormData();
    items.slice(i, i + 4).forEach((f) => fd.append('files[]', f));
    if (target) fd.append('folder', target);
    try {
      await api.post('/admin/media/upload', fd, { headers: { 'Content-Type': 'multipart/form-data' } });
    } catch (err) {
      failed += Math.min(4, items.length - i);
      toast.error(Object.values(err.response?.data?.errors || {}).flat()[0] || err.response?.data?.message || 'আপলোড হয়নি');
    }
    uploadDone.value = Math.min(items.length, i + 4);
  }
  uploading.value = false;
  if (items.length - failed > 0) toast.success(`${items.length - failed}টি ফাইল আপলোড হয়েছে`);
  load(1);
}
const onPick = (e) => { upload(e.target.files); e.target.value = ''; };
const onDrop = (e) => { dragging.value = false; upload(e.dataTransfer.files); };

async function moveTo(ids, target) {
  try {
    await api.post('/admin/media/bulk', { action: 'move', ids, folder: target === '_none' ? null : target });
    toast.success(`${ids.length}টি ফাইল সরানো হয়েছে`);
    load(meta.value.current_page);
  } catch (err) {
    toast.error(err.response?.data?.message || 'সরানো যায়নি');
  }
}
function bulkMove() {
  let target = moveTarget.value;
  moveTarget.value = '';
  if (target === '__new') target = askFolderName();
  if (target) moveTo([...selected.value], target);
}
function dropOnFolder(key) {
  if (dragIds.value.length && key !== '') moveTo(dragIds.value, key);
  dragIds.value = [];
}

async function bulkDelete() {
  if (!confirm(`${selected.value.length}টি ফাইল মুছে ফেলবেন? যেগুলো কোথাও ব্যবহার হচ্ছে সেগুলো রেখে দেওয়া হবে।`)) return;
  try {
    const res = await api.post('/admin/media/bulk', { action: 'delete', ids: selected.value });
    const { deleted, skipped = [] } = res.data;
    toast.success(skipped.length ? `${deleted}টি মুছে ফেলা হয়েছে, ${skipped.length}টি ব্যবহার হচ্ছে বলে রাখা হয়েছে` : `${deleted}টি ফাইল মুছে ফেলা হয়েছে`);
    load(meta.value.current_page);
  } catch (err) {
    toast.error(err.response?.data?.message || 'মুছে ফেলা যায়নি');
  }
}

async function openDetail(f) {
  detail.value = f;
  detailForm.value = { name: f.name, alt_text: f.alt_text || '', folder: f.folder || '' };
  usage.value = [];
  usageLoading.value = true;
  try {
    usage.value = (await api.get(`/admin/media/${f.id}/usage`)).data.data || [];
  } catch {
    usage.value = [];
  } finally {
    usageLoading.value = false;
  }
}

async function saveDetail() {
  savingDetail.value = true;
  try {
    const res = await api.put(`/admin/media/${detail.value.id}`, { ...detailForm.value, folder: detailForm.value.folder || null });
    Object.assign(detail.value, res.data.data);
    toast.success('সেভ হয়েছে');
    load(meta.value.current_page);
  } catch (err) {
    toast.error(err.response?.data?.message || 'সেভ করা যায়নি');
  } finally {
    savingDetail.value = false;
  }
}

async function removeOne(f) {
  const msg = usage.value.length
    ? `এই ছবিটা ${usage.value.length} জায়গায় ব্যবহার হচ্ছে। মুছলে ওই জায়গাগুলোয় ছবি দেখাবে না। তবুও মুছবেন?`
    : 'ফাইলটি মুছে ফেলবেন? এটা ফেরানো যাবে না।';
  if (!confirm(msg)) return;
  try {
    await api.delete(`/admin/media/${f.id}`, { params: { force: usage.value.length ? 1 : undefined } });
    toast.success('ফাইল মুছে ফেলা হয়েছে');
    detail.value = null;
    load(meta.value.current_page);
  } catch (err) {
    toast.error(err.response?.data?.message || 'মুছে ফেলা যায়নি');
  }
}

async function copyUrl(url) {
  try {
    await navigator.clipboard.writeText(url);
    toast.success('লিংক কপি হয়েছে');
  } catch {
    toast.error('কপি করা যায়নি');
  }
}

async function optimize(f) {
  optimizing.value = true;
  try {
    const res = await api.post(`/admin/media/${f.id}/optimize`);
    await copyUrl(res.data.data.optimized_url);
    toast.success('WebP তৈরি হয়েছে — নতুন লিংক কপি করা হয়েছে');
  } catch (err) {
    toast.error(err.response?.data?.message || 'WebP বানানো যায়নি');
  } finally {
    optimizing.value = false;
  }
}

onMounted(() => load());
useAdminDeepLink({ search, reload: () => load(1) });
</script>
