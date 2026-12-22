<template>
  <div class="space-y-5">
    <PageHeader title="রিটার্ন ও এক্সচেঞ্জ" subtitle="গ্রাহক তাদের অ্যাকাউন্ট থেকে ফেরত বা সাইজ বদলের অনুরোধ পাঠালে এখানে আসে। দেখে অনুমোদন দিন, পণ্য হাতে পেলে “সম্পন্ন” করুন।" />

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
            <span v-if="t.key && counts[t.key]" :class="['ml-1 tabular-nums', status === t.key ? 'text-white/80' : 'text-admin-muted']">{{ counts[t.key] }}</span>
          </button>
        </div>
        <label class="relative w-full lg:w-80">
          <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-admin-muted" />
          <input v-model="search" type="search" class="adm-input pl-9" placeholder="রিটার্ন/অর্ডার নম্বর, নাম বা ফোন…" @input="debouncedLoad" />
        </label>
      </div>

      <div v-if="loading" class="p-4 space-y-3">
        <div v-for="n in 4" :key="n" class="h-16 rounded-lg bg-admin-bg animate-pulse"></div>
      </div>

      <EmptyState v-else-if="!returns.length" :icon="RotateCcw" :title="status ? 'এই ভাগে কোনো অনুরোধ নেই' : 'এখনো কোনো রিটার্নের অনুরোধ আসেনি'" text="ডেলিভারি হওয়া অর্ডারে গ্রাহক “আমার অ্যাকাউন্ট” থেকে অনুরোধ পাঠাতে পারে।" />

      <ul v-else class="divide-y divide-admin-border">
        <li v-for="r in returns" :key="r.id">
          <button type="button" class="w-full text-left px-4 py-3.5 hover:bg-admin-bg/60 flex flex-col gap-2 sm:flex-row sm:items-center" @click="openDetail(r)">
            <div class="flex-1 min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-[12.5px] font-semibold text-admin-text">{{ r.return_number }}</span>
                <span :class="['adm-chip', r.type === 'exchange' ? 'bg-sky-50 text-sky-800' : 'bg-amber-50 text-amber-800']">{{ r.type === 'exchange' ? 'সাইজ/পণ্য বদল' : 'টাকা ফেরত' }}</span>
                <StatusBadge :status="r.status" />
              </div>
              <p class="mt-1 text-[13px] text-admin-text truncate">{{ r.order?.customer_name }} · <span class="text-admin-muted">{{ r.order?.order_number }}</span></p>
              <p class="text-[12.5px] text-admin-muted truncate">{{ itemsText(r.items) }} — “{{ r.reason }}”</p>
            </div>
            <div class="text-right shrink-0">
              <p v-if="r.type === 'return'" class="font-semibold tabular-nums">৳{{ money(r.refund_amount) }}</p>
              <p class="text-[12px] text-admin-muted">{{ dateText(r.created_at) }}</p>
            </div>
          </button>
        </li>
      </ul>

      <div v-if="meta.last_page > 1" class="flex items-center justify-end gap-1.5 px-4 py-3 border-t border-admin-border">
        <button type="button" class="adm-btn" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">আগের</button>
        <button type="button" class="adm-btn" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">পরের</button>
      </div>
    </div>

    <BaseModal :is-open="!!selected" :title="selected ? `রিটার্ন ${selected.return_number}` : ''" size="lg" @close="selected = null">
      <form v-if="selected" id="return-form" class="space-y-5" @submit.prevent="save">
        <div class="grid gap-3 sm:grid-cols-2 text-[13px]">
          <div class="rounded-xl bg-admin-bg px-4 py-3">
            <p class="text-[12px] text-admin-muted">গ্রাহক</p>
            <p class="font-semibold text-admin-text">{{ selected.order?.customer_name }}</p>
            <a v-if="selected.order?.customer_phone" :href="`tel:${selected.order.customer_phone}`" class="text-admin-sidebar hover:underline">{{ selected.order.customer_phone }}</a>
          </div>
          <div class="rounded-xl bg-admin-bg px-4 py-3">
            <p class="text-[12px] text-admin-muted">অর্ডার</p>
            <router-link :to="`/admin/orders?search=${selected.order?.order_number}`" class="font-mono font-semibold text-admin-sidebar hover:underline">{{ selected.order?.order_number }}</router-link>
            <p class="text-admin-muted">{{ selected.type === 'exchange' ? 'সাইজ/পণ্য বদল চেয়েছেন' : 'টাকা ফেরত চেয়েছেন' }}</p>
          </div>
        </div>

        <div>
          <p class="adm-label">কোন পণ্য</p>
          <ul class="rounded-xl border border-admin-border divide-y divide-admin-border">
            <li v-for="it in selected.items" :key="it.id" class="flex items-center gap-3 px-3 py-2.5 text-[13px]">
              <img v-if="it.order_item?.image" :src="it.order_item.image" alt="" class="w-10 h-10 rounded-lg object-cover" />
              <div class="flex-1 min-w-0">
                <p class="font-medium text-admin-text truncate">{{ it.order_item?.product_name }}</p>
                <p class="text-[12px] text-admin-muted">{{ [it.order_item?.size, it.order_item?.color].filter(Boolean).join(' / ') }}</p>
              </div>
              <span class="tabular-nums text-admin-muted">{{ it.quantity }} × ৳{{ money(it.unit_price) }}</span>
            </li>
          </ul>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 text-[13px]">
          <div>
            <p class="adm-label">কারণ</p>
            <p class="text-admin-text">{{ selected.reason }}</p>
            <p v-if="selected.condition" class="mt-1"><span class="adm-chip bg-admin-bg text-admin-text">{{ CONDITION[selected.condition] || selected.condition }}</span></p>
          </div>
          <div v-if="selected.customer_notes || selected.replacement_product">
            <p class="adm-label">গ্রাহকের কথা</p>
            <p v-if="selected.replacement_product" class="text-admin-text">বদলে চান: <strong>{{ selected.replacement_product }}</strong></p>
            <p v-if="selected.customer_notes" class="text-admin-muted">{{ selected.customer_notes }}</p>
          </div>
        </div>

        <div class="border-t border-admin-border pt-4 space-y-3">
          <div>
            <span class="adm-label">সিদ্ধান্ত</span>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
              <button
                v-for="s in DECISIONS"
                :key="s.value"
                type="button"
                @click="form.status = s.value"
                :class="['rounded-lg border px-2 py-2 text-[12.5px] font-semibold transition-colors', form.status === s.value ? 'border-admin-accent bg-emerald-50/60 text-admin-sidebar ring-2 ring-admin-accent/20' : 'border-admin-border text-admin-text hover:border-admin-muted']"
              >
                {{ s.label }}
              </button>
            </div>
            <p class="adm-help">{{ DECISIONS.find((s) => s.value === form.status)?.hint }}</p>
          </div>

          <div class="grid gap-3 sm:grid-cols-2">
            <div v-if="selected.type === 'return'">
              <label class="adm-label" for="rt-amount">ফেরত দেওয়া টাকা (৳)</label>
              <input id="rt-amount" v-model.number="form.refund_amount" type="number" min="0" step="any" class="adm-input" />
            </div>
            <label v-if="form.status === 'completed' && selected.status !== 'completed'" class="flex items-start gap-2 text-[13px] text-admin-text cursor-pointer select-none self-end pb-2">
              <input v-model="form.restock" type="checkbox" class="mt-0.5 w-4 h-4 accent-admin-sidebar" />
              <span>ফেরত আসা পণ্য আবার স্টকে যোগ করুন <span class="block text-[12px] text-admin-muted">পণ্য ভালো অবস্থায় থাকলে টিক দিন</span></span>
            </label>
          </div>

          <div>
            <label class="adm-label" for="rt-notes">ভেতরের নোট (শুধু স্টাফ দেখবে)</label>
            <textarea id="rt-notes" v-model="form.admin_notes" rows="2" class="adm-input" placeholder="যেমন: কুরিয়ারে ফেরত এসেছে, বিকাশে টাকা পাঠানো হয়েছে"></textarea>
          </div>
        </div>
      </form>
      <template #footer>
        <button type="button" class="adm-btn" @click="selected = null">বাতিল</button>
        <button type="submit" form="return-form" class="adm-btn adm-btn-primary" :disabled="saving">{{ saving ? 'সেভ হচ্ছে…' : 'সেভ করুন' }}</button>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { Search, RotateCcw } from 'lucide-vue-next';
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

const TABS = [
  { key: 'pending', label: 'নতুন অনুরোধ' },
  { key: 'approved', label: 'অনুমোদিত' },
  { key: 'completed', label: 'সম্পন্ন' },
  { key: 'rejected', label: 'বাতিল' },
  { key: '', label: 'সব' },
];
const DECISIONS = [
  { value: 'pending', label: 'অপেক্ষমাণ', hint: 'এখনো সিদ্ধান্ত নেওয়া হয়নি।' },
  { value: 'approved', label: 'অনুমোদন', hint: 'গ্রাহককে পণ্য ফেরত পাঠাতে বলুন বা কুরিয়ার পাঠান।' },
  { value: 'completed', label: 'সম্পন্ন', hint: 'পণ্য হাতে পেয়েছেন এবং টাকা ফেরত / নতুন পণ্য পাঠানো হয়েছে।' },
  { value: 'rejected', label: 'বাতিল', hint: 'অনুরোধ গ্রহণ করা হয়নি — নোটে কারণ লিখে রাখুন।' },
];
const CONDITION = { unopened: 'খোলা হয়নি', defective: 'ত্রুটিপূর্ণ', wrong_item: 'ভুল পণ্য এসেছে', size_issue: 'সাইজ মেলেনি' };

const returns = ref([]);
const counts = ref({});
const meta = ref({ current_page: 1, last_page: 1 });
const loading = ref(true);
const search = ref('');
const status = ref('pending');
const selected = ref(null);
const saving = ref(false);
const form = ref({ status: 'pending', refund_amount: 0, admin_notes: '', restock: true });

const money = (n) => Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });
const dateText = (d) => new Date(d).toLocaleDateString('bn-BD', { day: 'numeric', month: 'short', year: 'numeric' });
const itemsText = (items = []) => items.map((i) => `${i.order_item?.product_name || 'পণ্য'}${i.quantity > 1 ? ` ×${i.quantity}` : ''}`).join(', ');

async function load(page = 1) {
  loading.value = true;
  try {
    const res = await api.get('/admin/returns', { params: { page, status: status.value || undefined, search: search.value || undefined } });
    const p = res.data.data || {};
    returns.value = p.data || [];
    meta.value = { current_page: p.current_page || 1, last_page: p.last_page || 1 };
    counts.value = res.data.counts || {};
  } catch (err) {
    toast.error(err.response?.data?.message || 'রিটার্ন লোড হয়নি');
  } finally {
    loading.value = false;
  }
}

let timer = null;
const debouncedLoad = () => { clearTimeout(timer); timer = setTimeout(() => load(1), 300); };
const setStatus = (key) => { status.value = key; load(1); };

function openDetail(r) {
  selected.value = r;
  form.value = { status: r.status, refund_amount: Number(r.refund_amount || 0), admin_notes: r.admin_notes || '', restock: true };
}

async function save() {
  saving.value = true;
  try {
    const res = await api.put(`/admin/returns/${selected.value.id}`, form.value);
    const n = res.data.restocked || 0;
    toast.success(n ? `রিটার্ন আপডেট হয়েছে — ${n}টি পণ্য আবার স্টকে যোগ হয়েছে` : 'রিটার্ন আপডেট হয়েছে');
    selected.value = null;
    load(meta.value.current_page);
    ui.fetchBadges({ force: true });
  } catch (err) {
    toast.error(err.response?.data?.message || 'রিটার্ন আপডেট হয়নি');
  } finally {
    saving.value = false;
  }
}

onMounted(() => load());
useAdminDeepLink({ search, reload: () => load(1) });
</script>
