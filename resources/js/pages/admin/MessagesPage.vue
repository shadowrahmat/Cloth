<template>
  <div class="space-y-5">
    <PageHeader title="মেসেজ" subtitle="ওয়েবসাইটের “যোগাযোগ” ফর্ম থেকে আসা প্রশ্ন। উত্তর দিয়ে “সমাধান হয়েছে” করুন, যাতে কোনো মেসেজ বাদ না পড়ে।" />

    <div class="adm-card">
      <div class="flex flex-col gap-3 p-4 border-b border-admin-border lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap gap-1.5">
          <button
            v-for="t in TABS"
            :key="t.key"
            type="button"
            @click="setStatus(t.key)"
            :class="['adm-chip px-3 py-1.5 text-[12px] transition-colors', status === t.key ? 'bg-admin-sidebar text-white' : 'bg-admin-bg text-admin-muted hover:text-admin-text']"
          >
            {{ t.label }}<span v-if="t.key && counts[t.key]" class="ml-1 tabular-nums opacity-80">{{ counts[t.key] }}</span>
          </button>
        </div>
        <label class="relative w-full lg:w-72">
          <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-admin-muted" />
          <input v-model="search" type="search" class="adm-input pl-9" placeholder="নাম, ইমেইল বা বিষয়…" @input="debouncedLoad" />
        </label>
      </div>

      <div v-if="loading" class="p-4 space-y-3">
        <div v-for="n in 4" :key="n" class="h-16 rounded-lg bg-admin-bg animate-pulse"></div>
      </div>

      <EmptyState v-else-if="!messages.length" :icon="MessageSquare" :title="status === 'new' ? 'নতুন কোনো মেসেজ নেই' : 'কোনো মেসেজ পাওয়া যায়নি'" text="গ্রাহক ওয়েবসাইটের যোগাযোগ পেজ থেকে লিখলে এখানে আসবে।" />

      <ul v-else class="divide-y divide-admin-border">
        <li v-for="m in messages" :key="m.id">
          <button type="button" class="w-full text-left px-4 py-3.5 hover:bg-admin-bg/60 flex gap-3" @click="open(m)">
            <span :class="['mt-1.5 w-2 h-2 rounded-full shrink-0', m.is_read ? 'bg-transparent' : 'bg-admin-accent']" :title="m.is_read ? '' : 'পড়া হয়নি'"></span>
            <div class="flex-1 min-w-0">
              <div class="flex items-center justify-between gap-3">
                <p :class="['truncate text-admin-text', m.is_read ? 'font-medium' : 'font-bold']">{{ m.name }}</p>
                <span class="text-[12px] text-admin-muted whitespace-nowrap">{{ dateText(m.created_at) }}</span>
              </div>
              <p class="text-[13px] text-admin-text truncate">{{ m.subject || 'বিষয় নেই' }}</p>
              <p class="text-[12.5px] text-admin-muted truncate">{{ m.message }}</p>
            </div>
            <StatusBadge :status="m.status || 'new'" class="self-center shrink-0" />
          </button>
        </li>
      </ul>

      <div v-if="meta.last_page > 1" class="flex items-center justify-end gap-1.5 px-4 py-3 border-t border-admin-border">
        <button type="button" class="adm-btn" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">আগের</button>
        <button type="button" class="adm-btn" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">পরের</button>
      </div>
    </div>

    <BaseModal :is-open="!!selected" :title="selected?.subject || 'মেসেজ'" size="lg" @close="selected = null">
      <div v-if="selected" class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-admin-bg px-4 py-3 text-[13px]">
          <div>
            <p class="font-semibold text-admin-text">{{ selected.name }}<span v-if="selected.company" class="font-normal text-admin-muted"> · {{ selected.company }}</span></p>
            <p class="text-admin-muted">{{ selected.email }}<template v-if="selected.phone"> · {{ selected.phone }}</template></p>
          </div>
          <div class="flex gap-1.5">
            <a :href="mailto(selected)" class="adm-btn"><Mail :size="15" /> ইমেইলে উত্তর</a>
            <a v-if="selected.phone" :href="`tel:${selected.phone}`" class="adm-btn"><Phone :size="15" /> ফোন</a>
          </div>
        </div>
        <p class="text-[14px] text-admin-text leading-relaxed whitespace-pre-line">{{ selected.message }}</p>
        <p class="text-[12px] text-admin-muted">{{ dateTimeText(selected.created_at) }}</p>

        <form id="msg-form" class="border-t border-admin-border pt-4 space-y-3" @submit.prevent="save">
          <div>
            <span class="adm-label">অবস্থা</span>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
              <button
                v-for="s in STATUSES"
                :key="s.value"
                type="button"
                @click="form.status = s.value"
                :class="['rounded-lg border px-2 py-2 text-[12.5px] font-semibold transition-colors', form.status === s.value ? 'border-admin-accent bg-emerald-50/60 text-admin-sidebar ring-2 ring-admin-accent/20' : 'border-admin-border text-admin-text hover:border-admin-muted']"
              >
                {{ s.label }}
              </button>
            </div>
          </div>
          <div>
            <label class="adm-label" for="msg-notes">ভেতরের নোট (শুধু স্টাফ দেখবে)</label>
            <textarea id="msg-notes" v-model="form.internal_notes" rows="2" class="adm-input" placeholder="যেমন: ফোনে কথা হয়েছে, কাল ডেলিভারি"></textarea>
          </div>
        </form>
      </div>
      <template #footer>
        <button type="button" class="adm-btn adm-btn-ghost adm-btn-danger mr-auto" @click="remove(selected)"><Trash2 :size="15" /> মুছুন</button>
        <button type="button" class="adm-btn" @click="selected = null">বন্ধ করুন</button>
        <button type="submit" form="msg-form" class="adm-btn adm-btn-primary" :disabled="saving">{{ saving ? 'সেভ হচ্ছে…' : 'সেভ করুন' }}</button>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { Search, MessageSquare, Mail, Phone, Trash2 } from 'lucide-vue-next';
import PageHeader from '../../components/admin/ui/PageHeader.vue';
import EmptyState from '../../components/admin/ui/EmptyState.vue';
import BaseModal from '../../components/admin/BaseModal.vue';
import StatusBadge from '../../components/admin/StatusBadge.vue';
import { useToastStore } from '../../stores/toast';
import { useAdminUiStore } from '../../stores/adminUi';
import { useAdminDeepLink } from '../../composables/useAdminDeepLink';
import api from '../../api';

const toast = useToastStore();
const ui = useAdminUiStore();

const TABS = [{ key: 'new', label: 'নতুন' }, { key: 'in_progress', label: 'চলছে' }, { key: 'resolved', label: 'সমাধান হয়েছে' }, { key: '', label: 'সব' }];
const STATUSES = [
  { value: 'new', label: 'নতুন' },
  { value: 'in_progress', label: 'চলছে' },
  { value: 'resolved', label: 'সমাধান হয়েছে' },
  { value: 'archived', label: 'আর্কাইভ' },
];

const messages = ref([]);
const counts = ref({});
const meta = ref({ current_page: 1, last_page: 1 });
const loading = ref(true);
const search = ref('');
const status = ref('new');
const selected = ref(null);
const saving = ref(false);
const form = ref({ status: 'new', internal_notes: '' });

const dateText = (d) => new Date(d).toLocaleDateString('bn-BD', { day: 'numeric', month: 'short' });
const dateTimeText = (d) => new Date(d).toLocaleString('bn-BD', { day: 'numeric', month: 'long', year: 'numeric', hour: 'numeric', minute: '2-digit' });
const mailto = (m) => `mailto:${m.email}?subject=${encodeURIComponent('Re: ' + (m.subject || 'DRAWER CLOTHING'))}`;

async function load(page = 1) {
  loading.value = true;
  try {
    const res = await api.get('/admin/messages', { params: { page, status: status.value || undefined, search: search.value || undefined } });
    const p = res.data.data || {};
    messages.value = p.data || [];
    meta.value = { current_page: p.current_page || 1, last_page: p.last_page || 1 };
    counts.value = res.data.counts || {};
  } catch (err) {
    toast.error(err.response?.data?.message || 'মেসেজ লোড হয়নি');
  } finally {
    loading.value = false;
  }
}

let timer = null;
const debouncedLoad = () => { clearTimeout(timer); timer = setTimeout(() => load(1), 300); };
const setStatus = (key) => { status.value = key; load(1); };

async function open(m) {
  selected.value = m;
  form.value = { status: m.status || 'new', internal_notes: m.internal_notes || '' };
  if (!m.is_read) {
    try {
      await api.put(`/admin/messages/${m.id}`, { status: m.status || 'new', is_read: true });
      m.is_read = true;
      ui.fetchBadges({ force: true });
    } catch { /* reading still works if this fails */ }
  }
}

async function save() {
  saving.value = true;
  try {
    await api.put(`/admin/messages/${selected.value.id}`, { ...form.value, is_read: true });
    toast.success('মেসেজ আপডেট হয়েছে');
    selected.value = null;
    load(meta.value.current_page);
    ui.fetchBadges({ force: true });
  } catch (err) {
    toast.error(err.response?.data?.message || 'সেভ করা যায়নি');
  } finally {
    saving.value = false;
  }
}

async function remove(m) {
  if (!confirm('মেসেজটি মুছে ফেলবেন? এটা ফেরানো যাবে না।')) return;
  try {
    await api.delete(`/admin/messages/${m.id}`);
    toast.success('মেসেজ মুছে ফেলা হয়েছে');
    selected.value = null;
    load(meta.value.current_page);
  } catch (err) {
    toast.error(err.response?.data?.message || 'মুছে ফেলা যায়নি');
  }
}

onMounted(() => load());
useAdminDeepLink({ search, reload: () => load(1) });
</script>
