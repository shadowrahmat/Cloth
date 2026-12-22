<template>
  <div class="space-y-5">
    <PageHeader title="কুপন ও ডিসকাউন্ট" subtitle="চেকআউটে গ্রাহক যে কোড লিখে ছাড় পাবে। শতাংশ বা নির্দিষ্ট টাকা, ন্যূনতম কেনাকাটা, সর্বোচ্চ ছাড় আর মেয়াদ ঠিক করুন।">
      <template #actions>
        <button type="button" class="adm-btn adm-btn-primary" @click="openCreate"><Plus :size="16" /> নতুন কুপন</button>
      </template>
    </PageHeader>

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
            {{ t.label }}
          </button>
        </div>
        <label class="relative w-full lg:w-72">
          <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-admin-muted" />
          <input v-model="search" type="search" class="adm-input pl-9" placeholder="কুপন কোড খুঁজুন…" @input="debouncedLoad" />
        </label>
      </div>

      <div v-if="loading" class="p-4 space-y-3">
        <div v-for="n in 4" :key="n" class="h-14 rounded-lg bg-admin-bg animate-pulse"></div>
      </div>

      <EmptyState
        v-else-if="!coupons.length"
        :icon="TicketPercent"
        :title="search || status !== 'all' ? 'এই ফিল্টারে কোনো কুপন নেই' : 'এখনো কোনো কুপন নেই'"
        text="ঈদ, নতুন গ্রাহক বা বিশেষ অফারের জন্য কোড বানান — যেমন EID20।"
      >
        <button type="button" class="adm-btn adm-btn-primary" @click="openCreate"><Plus :size="16" /> প্রথম কুপন বানান</button>
      </EmptyState>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-[13px]">
          <thead>
            <tr class="text-[11.5px] text-admin-muted border-b border-admin-border">
              <th class="py-3 px-4 font-semibold">কোড</th>
              <th class="py-3 px-4 font-semibold">ছাড়</th>
              <th class="py-3 px-4 font-semibold">শর্ত</th>
              <th class="py-3 px-4 font-semibold">ব্যবহার</th>
              <th class="py-3 px-4 font-semibold">মেয়াদ</th>
              <th class="py-3 px-4 font-semibold">চালু</th>
              <th class="py-3 px-4"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-admin-border">
            <tr v-for="c in coupons" :key="c.id" class="hover:bg-admin-bg/60">
              <td class="py-3 px-4">
                <button
                  type="button"
                  class="group inline-flex items-center gap-1.5 font-mono font-bold text-admin-sidebar bg-emerald-50 ring-1 ring-inset ring-emerald-200 rounded-md px-2 py-0.5"
                  :title="'কোড কপি করুন'"
                  @click="copy(c.code)"
                >
                  {{ c.code }}
                  <Copy :size="13" class="opacity-40 group-hover:opacity-100" />
                </button>
              </td>
              <td class="py-3 px-4 font-semibold text-admin-text whitespace-nowrap">{{ discountText(c) }}</td>
              <td class="py-3 px-4 text-admin-muted text-[12.5px]">
                <div v-if="Number(c.min_order_amount) > 0">৳{{ fmt(c.min_order_amount) }}+ অর্ডারে</div>
                <div v-if="c.type === 'percentage' && Number(c.max_discount_amount) > 0">সর্বোচ্চ ছাড় ৳{{ fmt(c.max_discount_amount) }}</div>
                <div v-if="!(Number(c.min_order_amount) > 0) && !(c.type === 'percentage' && Number(c.max_discount_amount) > 0)">কোনো শর্ত নেই</div>
              </td>
              <td class="py-3 px-4 min-w-[130px]">
                <div class="text-[12.5px] text-admin-text tabular-nums">{{ c.used_count || 0 }} <span class="text-admin-muted">/ {{ c.usage_limit || '∞' }}</span></div>
                <div v-if="c.usage_limit" class="mt-1 h-1.5 rounded-full bg-admin-bg overflow-hidden">
                  <div class="h-full rounded-full bg-admin-accent" :style="{ width: Math.min(100, ((c.used_count || 0) / c.usage_limit) * 100) + '%' }"></div>
                </div>
              </td>
              <td class="py-3 px-4 text-[12.5px] whitespace-nowrap">
                <StatusBadge v-if="isExpired(c)" status="expired" />
                <span v-else-if="c.expires_at" class="text-admin-text">{{ dateText(c.expires_at) }} পর্যন্ত</span>
                <span v-else class="text-admin-muted">মেয়াদ শেষ হয় না</span>
              </td>
              <td class="py-3 px-4">
                <button
                  type="button"
                  role="switch"
                  :aria-checked="!!c.is_active"
                  :title="c.is_active ? 'বন্ধ করতে ক্লিক করুন' : 'চালু করতে ক্লিক করুন'"
                  :disabled="busy[c.id]"
                  @click="toggleActive(c)"
                  :class="['relative inline-flex h-5 w-9 rounded-full transition-colors disabled:opacity-50', c.is_active ? 'bg-admin-accent' : 'bg-slate-300']"
                >
                  <span :class="['absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all', c.is_active ? 'left-[18px]' : 'left-0.5']"></span>
                </button>
              </td>
              <td class="py-3 px-4">
                <div class="flex justify-end gap-1">
                  <button type="button" class="adm-btn adm-btn-ghost px-2" title="এডিট" @click="openEdit(c)"><Pencil :size="15" /></button>
                  <button type="button" class="adm-btn adm-btn-ghost adm-btn-danger px-2" title="মুছুন" @click="remove(c)"><Trash2 :size="15" /></button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="meta.last_page > 1" class="flex items-center justify-between gap-3 px-4 py-3 border-t border-admin-border text-[12.5px] text-admin-muted">
        <span>মোট {{ meta.total }}টির মধ্যে {{ meta.from }}–{{ meta.to }}</span>
        <div class="flex gap-1.5">
          <button type="button" class="adm-btn" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">আগের</button>
          <button type="button" class="adm-btn" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">পরের</button>
        </div>
      </div>
    </div>

    <!-- Create / edit -->
    <BaseModal :is-open="modalOpen" :title="editingId ? 'কুপন এডিট' : 'নতুন কুপন'" size="md" @close="modalOpen = false">
      <form id="coupon-form" class="space-y-4" @submit.prevent="save">
        <div>
          <label class="adm-label" for="cp-code">কুপন কোড</label>
          <input id="cp-code" v-model.trim="form.code" required maxlength="50" class="adm-input font-mono uppercase" placeholder="যেমন: EID20" @input="form.code = form.code.toUpperCase().replace(/\s+/g, '')" />
          <p class="adm-help">গ্রাহক চেকআউটে এই কোড লিখবে। শুধু ইংরেজি অক্ষর আর সংখ্যা।</p>
          <p v-if="errors.code" class="adm-error">{{ errors.code }}</p>
        </div>

        <div>
          <span class="adm-label">ছাড়ের ধরন</span>
          <div class="grid grid-cols-2 gap-2">
            <button
              v-for="t in TYPES"
              :key="t.value"
              type="button"
              @click="form.type = t.value"
              :class="['rounded-lg border px-3 py-2.5 text-left transition-colors', form.type === t.value ? 'border-admin-accent bg-emerald-50/60 ring-2 ring-admin-accent/20' : 'border-admin-border hover:border-admin-muted']"
            >
              <span class="block text-[13px] font-semibold text-admin-text">{{ t.label }}</span>
              <span class="block text-[11.5px] text-admin-muted">{{ t.hint }}</span>
            </button>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="adm-label" for="cp-value">{{ form.type === 'percentage' ? 'ছাড় (%)' : 'ছাড় (৳)' }}</label>
            <input id="cp-value" v-model.number="form.value" type="number" min="0" :max="form.type === 'percentage' ? 100 : undefined" step="any" required class="adm-input" />
            <p v-if="errors.value" class="adm-error">{{ errors.value }}</p>
          </div>
          <div v-if="form.type === 'percentage'">
            <label class="adm-label" for="cp-max">সর্বোচ্চ ছাড় (৳)</label>
            <input id="cp-max" v-model.number="form.max_discount_amount" type="number" min="0" step="any" class="adm-input" placeholder="সীমা নেই" />
          </div>
          <div>
            <label class="adm-label" for="cp-min">ন্যূনতম কেনাকাটা (৳)</label>
            <input id="cp-min" v-model.number="form.min_order_amount" type="number" min="0" step="any" class="adm-input" placeholder="শর্ত নেই" />
          </div>
          <div>
            <label class="adm-label" for="cp-limit">মোট কতবার ব্যবহার করা যাবে</label>
            <input id="cp-limit" v-model.number="form.usage_limit" type="number" min="1" step="1" class="adm-input" placeholder="সীমাহীন" />
          </div>
          <div>
            <label class="adm-label" for="cp-exp">শেষ তারিখ</label>
            <input id="cp-exp" v-model="form.expires_at" type="date" class="adm-input" />
            <p class="adm-help">খালি রাখলে মেয়াদ শেষ হবে না।</p>
          </div>
          <label class="flex items-center gap-2 self-center pt-3 text-[13px] text-admin-text cursor-pointer select-none">
            <input v-model="form.is_active" type="checkbox" class="w-4 h-4 accent-admin-sidebar" />
            এখনই চালু রাখুন
          </label>
        </div>

        <div class="rounded-lg bg-admin-bg px-4 py-3 text-[13px] text-admin-text">
          <span class="text-admin-muted">গ্রাহক যা পাবে:</span> {{ previewText }}
        </div>
      </form>
      <template #footer>
        <button type="button" class="adm-btn" @click="modalOpen = false">বাতিল</button>
        <button type="submit" form="coupon-form" class="adm-btn adm-btn-primary" :disabled="saving">{{ saving ? 'সেভ হচ্ছে…' : 'সেভ করুন' }}</button>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { Plus, Search, Copy, Pencil, Trash2, TicketPercent } from 'lucide-vue-next';
import PageHeader from '../../components/admin/ui/PageHeader.vue';
import EmptyState from '../../components/admin/ui/EmptyState.vue';
import BaseModal from '../../components/admin/BaseModal.vue';
import StatusBadge from '../../components/admin/StatusBadge.vue';
import { useToastStore } from '../../stores/toast';
import { useAdminDeepLink } from '../../composables/useAdminDeepLink';
import api from '../../api';

const toast = useToastStore();

const TABS = [
  { key: 'all', label: 'সব' },
  { key: 'active', label: 'চালু আছে' },
  { key: 'inactive', label: 'বন্ধ' },
  { key: 'expired', label: 'মেয়াদ শেষ' },
];
const TYPES = [
  { value: 'percentage', label: 'শতাংশ (%)', hint: 'যেমন ১০% ছাড়' },
  { value: 'fixed', label: 'নির্দিষ্ট টাকা (৳)', hint: 'যেমন ১০০ টাকা ছাড়' },
];

const coupons = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0, from: 0, to: 0 });
const loading = ref(true);
const search = ref('');
const status = ref('all');
const busy = reactive({});

const modalOpen = ref(false);
const editingId = ref(null);
const saving = ref(false);
const errors = ref({});
const blank = () => ({ code: '', type: 'percentage', value: 10, min_order_amount: null, max_discount_amount: null, usage_limit: null, expires_at: '', is_active: true });
const form = ref(blank());

const fmt = (n) => Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });
const dateText = (d) => new Date(d).toLocaleDateString('bn-BD', { day: 'numeric', month: 'short', year: 'numeric' });
const isExpired = (c) => c.expires_at && new Date(c.expires_at) <= new Date();
const discountText = (c) => (c.type === 'percentage' ? `${fmt(c.value)}% ছাড়` : `৳${fmt(c.value)} ছাড়`);

const previewText = computed(() => {
  const f = form.value;
  if (!f.value) return 'ছাড়ের পরিমাণ দিন';
  let s = f.type === 'percentage' ? `${fmt(f.value)}% ছাড়` : `৳${fmt(f.value)} ছাড়`;
  if (f.type === 'percentage' && Number(f.max_discount_amount) > 0) s += ` (সর্বোচ্চ ৳${fmt(f.max_discount_amount)})`;
  if (Number(f.min_order_amount) > 0) s += `, ৳${fmt(f.min_order_amount)} বা তার বেশি অর্ডারে`;
  if (f.expires_at) s += `, ${dateText(f.expires_at)} পর্যন্ত`;
  return s;
});

async function load(page = 1) {
  loading.value = true;
  try {
    const res = await api.get('/admin/coupons', { params: { page, search: search.value || undefined, status: status.value === 'all' ? undefined : status.value } });
    const p = res.data?.data || {};
    coupons.value = p.data || [];
    meta.value = { current_page: p.current_page || 1, last_page: p.last_page || 1, total: p.total || 0, from: p.from || 0, to: p.to || 0 };
  } catch (err) {
    toast.error(err.response?.data?.message || 'কুপন লোড হয়নি');
  } finally {
    loading.value = false;
  }
}

let timer = null;
const debouncedLoad = () => { clearTimeout(timer); timer = setTimeout(() => load(1), 300); };
const setStatus = (key) => { status.value = key; load(1); };

function openCreate() {
  editingId.value = null;
  errors.value = {};
  form.value = blank();
  modalOpen.value = true;
}

function openEdit(c) {
  editingId.value = c.id;
  errors.value = {};
  form.value = {
    code: c.code,
    type: c.type || 'percentage',
    value: Number(c.value),
    min_order_amount: Number(c.min_order_amount) > 0 ? Number(c.min_order_amount) : null,
    max_discount_amount: c.max_discount_amount != null ? Number(c.max_discount_amount) : null,
    usage_limit: c.usage_limit || null,
    expires_at: c.expires_at ? String(c.expires_at).slice(0, 10) : '',
    is_active: !!c.is_active,
  };
  modalOpen.value = true;
}

async function save() {
  saving.value = true;
  errors.value = {};
  const f = form.value;
  const payload = {
    code: f.code,
    type: f.type,
    value: f.value,
    min_order_amount: f.min_order_amount || 0,
    max_discount_amount: f.type === 'percentage' && f.max_discount_amount ? f.max_discount_amount : null,
    usage_limit: f.usage_limit || null,
    expires_at: f.expires_at || null,
    is_active: !!f.is_active,
  };
  try {
    if (editingId.value) await api.put(`/admin/coupons/${editingId.value}`, payload);
    else await api.post('/admin/coupons', payload);
    toast.success(editingId.value ? 'কুপন আপডেট হয়েছে' : 'কুপন তৈরি হয়েছে');
    modalOpen.value = false;
    load(meta.value.current_page);
  } catch (err) {
    const e = err.response?.data?.errors || {};
    errors.value = Object.fromEntries(Object.entries(e).map(([k, v]) => [k, v[0]]));
    if (e.code) errors.value.code = 'এই কোড আগে থেকেই আছে, অন্য কোড দিন।';
    toast.error(Object.keys(e).length ? 'কিছু তথ্য ঠিক করতে হবে' : (err.response?.data?.message || 'সেভ করা যায়নি'));
  } finally {
    saving.value = false;
  }
}

async function toggleActive(c) {
  busy[c.id] = true;
  try {
    await api.put(`/admin/coupons/${c.id}`, { code: c.code, is_active: !c.is_active });
    c.is_active = !c.is_active;
    toast.success(c.is_active ? `${c.code} চালু হয়েছে` : `${c.code} বন্ধ হয়েছে`);
  } catch (err) {
    toast.error(err.response?.data?.message || 'বদলানো যায়নি');
  } finally {
    delete busy[c.id];
  }
}

async function remove(c) {
  if (!confirm(`“${c.code}” কুপনটি মুছে ফেলবেন? এটা ফেরানো যাবে না।`)) return;
  try {
    await api.delete(`/admin/coupons/${c.id}`);
    toast.success('কুপন মুছে ফেলা হয়েছে');
    load(meta.value.current_page);
  } catch (err) {
    toast.error(err.response?.data?.message || 'কুপন মুছে ফেলা যায়নি');
  }
}

async function copy(code) {
  try {
    await navigator.clipboard.writeText(code);
    toast.success(`${code} কপি হয়েছে`);
  } catch {
    toast.error('কপি করা যায়নি');
  }
}

onMounted(() => load());
useAdminDeepLink({ search, onNew: openCreate, reload: () => load(1) });
</script>
