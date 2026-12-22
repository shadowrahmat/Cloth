<template>
  <div class="space-y-5">
    <PageHeader title="গ্রাহক" subtitle="যারা অর্ডার করেছেন — অ্যাকাউন্ট থাকুক বা না থাকুক। একই ফোন নম্বরের সব অর্ডার একজন গ্রাহকের নামে দেখায়।" />

    <div class="grid gap-3 sm:grid-cols-3">
      <div class="adm-card px-4 py-3">
        <p class="text-[12px] text-admin-muted">মোট গ্রাহক</p>
        <p class="text-xl font-bold text-admin-text tabular-nums">{{ summary.customers }}</p>
      </div>
      <div class="adm-card px-4 py-3">
        <p class="text-[12px] text-admin-muted">অ্যাকাউন্ট খুলেছেন</p>
        <p class="text-xl font-bold text-admin-text tabular-nums">{{ summary.accounts }}</p>
      </div>
      <div class="adm-card px-4 py-3">
        <p class="text-[12px] text-admin-muted">একাধিকবার কিনেছেন (এই পাতায়)</p>
        <p class="text-xl font-bold text-admin-text tabular-nums">{{ repeatCount }}</p>
      </div>
    </div>

    <div class="adm-card">
      <div class="flex flex-col gap-3 p-4 border-b border-admin-border lg:flex-row lg:items-center lg:justify-between">
        <label class="relative w-full lg:w-80">
          <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-admin-muted" />
          <input v-model="search" type="search" class="adm-input pl-9" placeholder="নাম, ফোন বা ইমেইল দিয়ে খুঁজুন…" @input="debouncedLoad" />
        </label>
        <select v-model="sort" class="adm-input lg:w-56" @change="load(1)">
          <option value="recent">সম্প্রতি অর্ডার করেছেন</option>
          <option value="spent">সবচেয়ে বেশি কিনেছেন</option>
          <option value="orders">সবচেয়ে বেশি অর্ডার</option>
        </select>
      </div>

      <div v-if="loading" class="p-4 space-y-3">
        <div v-for="n in 5" :key="n" class="h-14 rounded-lg bg-admin-bg animate-pulse"></div>
      </div>

      <EmptyState v-else-if="!customers.length" :icon="Users" :title="search ? 'কাউকে পাওয়া যায়নি' : 'এখনো কোনো গ্রাহক নেই'" text="প্রথম অর্ডার এলে গ্রাহক এখানে নিজে থেকে দেখাবে।" />

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-[13px]">
          <thead>
            <tr class="text-[11.5px] text-admin-muted border-b border-admin-border">
              <th class="py-3 px-4 font-semibold">গ্রাহক</th>
              <th class="py-3 px-4 font-semibold">যোগাযোগ</th>
              <th class="py-3 px-4 font-semibold text-center">অর্ডার</th>
              <th class="py-3 px-4 font-semibold text-right">মোট কেনা</th>
              <th class="py-3 px-4 font-semibold">শেষ অর্ডার</th>
              <th class="py-3 px-4"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-admin-border">
            <tr v-for="c in customers" :key="c.customer_key" class="hover:bg-admin-bg/60 cursor-pointer" @click="open(c)">
              <td class="py-3 px-4">
                <div class="flex items-center gap-3">
                  <span class="w-9 h-9 rounded-full bg-emerald-50 text-admin-sidebar flex items-center justify-center text-[13px] font-bold shrink-0">{{ initial(c.name) }}</span>
                  <div class="min-w-0">
                    <p class="font-semibold text-admin-text truncate">{{ c.name || 'নাম নেই' }}</p>
                    <div class="flex flex-wrap gap-1 mt-0.5">
                      <span v-if="c.orders_count > 1" class="adm-chip bg-emerald-50 text-emerald-800">ফিরে আসা গ্রাহক</span>
                      <span v-if="c.has_account" class="adm-chip bg-sky-50 text-sky-800">অ্যাকাউন্ট আছে</span>
                      <span v-if="c.cancelled_count" class="adm-chip bg-rose-50 text-rose-700">{{ c.cancelled_count }}টি বাতিল/ফেরত</span>
                    </div>
                  </div>
                </div>
              </td>
              <td class="py-3 px-4">
                <a v-if="c.phone" :href="`tel:${c.phone}`" class="block font-medium text-admin-text hover:underline" @click.stop>{{ c.phone }}</a>
                <span class="block text-[12px] text-admin-muted truncate max-w-[220px]">{{ c.email }}</span>
              </td>
              <td class="py-3 px-4 text-center tabular-nums font-semibold">{{ c.orders_count }}</td>
              <td class="py-3 px-4 text-right tabular-nums font-semibold text-admin-sidebar whitespace-nowrap">৳{{ money(c.total_spent) }}</td>
              <td class="py-3 px-4 text-admin-muted whitespace-nowrap">{{ dateText(c.last_order_at) }}</td>
              <td class="py-3 px-4 text-right"><ChevronRight :size="16" class="inline text-admin-muted" /></td>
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

    <BaseModal :is-open="!!detail || detailLoading" :title="detail?.name || 'গ্রাহক'" size="lg" @close="detail = null">
      <div v-if="detailLoading" class="space-y-3">
        <div v-for="n in 3" :key="n" class="h-16 rounded-lg bg-admin-bg animate-pulse"></div>
      </div>
      <div v-else-if="detail" class="space-y-5">
        <div class="grid gap-3 sm:grid-cols-3">
          <div class="rounded-xl bg-admin-bg px-4 py-3">
            <p class="text-[12px] text-admin-muted">মোট কেনা</p>
            <p class="text-lg font-bold text-admin-sidebar tabular-nums">৳{{ money(detail.total_spent) }}</p>
          </div>
          <div class="rounded-xl bg-admin-bg px-4 py-3">
            <p class="text-[12px] text-admin-muted">অর্ডার / ডেলিভারড</p>
            <p class="text-lg font-bold text-admin-text tabular-nums">{{ detail.orders_count }} / {{ detail.delivered_count }}</p>
          </div>
          <div :class="['rounded-xl px-4 py-3', detail.cancelled_count ? 'bg-rose-50' : 'bg-admin-bg']">
            <p class="text-[12px] text-admin-muted">বাতিল / ফেরত</p>
            <p :class="['text-lg font-bold tabular-nums', detail.cancelled_count ? 'text-rose-700' : 'text-admin-text']">{{ detail.cancelled_count }}</p>
          </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 text-[13px]">
          <div>
            <p class="adm-label">যোগাযোগ</p>
            <p v-if="detail.phone"><a :href="`tel:${detail.phone}`" class="font-semibold text-admin-text hover:underline">{{ detail.phone }}</a></p>
            <p class="text-admin-muted">{{ detail.email || '—' }}</p>
            <p v-if="detail.has_account" class="mt-1"><span class="adm-chip bg-sky-50 text-sky-800">অ্যাকাউন্ট আছে</span></p>
          </div>
          <div>
            <p class="adm-label">শেষ ডেলিভারি ঠিকানা</p>
            <p class="text-admin-text leading-relaxed">{{ addressText(detail.address) || '—' }}</p>
          </div>
        </div>

        <div>
          <p class="adm-label">অর্ডারের ইতিহাস</p>
          <ul class="divide-y divide-admin-border rounded-xl border border-admin-border">
            <li v-for="o in detail.orders" :key="o.id">
              <router-link :to="`/admin/orders?search=${o.order_number}`" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-admin-bg/60">
                <div class="min-w-0">
                  <p class="font-mono text-[12.5px] font-semibold text-admin-text">{{ o.order_number }}</p>
                  <p class="text-[12px] text-admin-muted truncate">{{ dateText(o.created_at) }} · {{ itemsText(o.items) }}</p>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                  <StatusBadge :status="o.order_status" />
                  <span class="font-semibold tabular-nums">৳{{ money(o.total) }}</span>
                </div>
              </router-link>
            </li>
          </ul>
        </div>
      </div>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { Search, Users, ChevronRight } from 'lucide-vue-next';
import PageHeader from '../../components/admin/ui/PageHeader.vue';
import EmptyState from '../../components/admin/ui/EmptyState.vue';
import BaseModal from '../../components/admin/BaseModal.vue';
import StatusBadge from '../../components/admin/StatusBadge.vue';
import { useToastStore } from '../../stores/toast';
import { useAdminDeepLink } from '../../composables/useAdminDeepLink';
import api from '../../api';

const toast = useToastStore();

const customers = ref([]);
const summary = ref({ customers: 0, accounts: 0 });
const meta = ref({ current_page: 1, last_page: 1, total: 0, from: 0, to: 0 });
const loading = ref(true);
const search = ref('');
const sort = ref('recent');
const detail = ref(null);
const detailLoading = ref(false);

const repeatCount = computed(() => customers.value.filter((c) => c.orders_count > 1).length);
const money = (n) => Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });
const dateText = (d) => (d ? new Date(d).toLocaleDateString('bn-BD', { day: 'numeric', month: 'short', year: 'numeric' }) : '—');
const initial = (name) => (name || '?').trim().charAt(0).toUpperCase();
const addressText = (a) => (a ? [a.address_line_1, a.address_line_2, a.city, a.state].filter(Boolean).join(', ') : '');
const itemsText = (items = []) => items.map((i) => `${i.product_name}${i.quantity > 1 ? ` ×${i.quantity}` : ''}`).join(', ');

async function load(page = 1) {
  loading.value = true;
  try {
    const res = await api.get('/admin/customers', { params: { page, search: search.value || undefined, sort: sort.value } });
    const p = res.data.data || {};
    customers.value = p.data || [];
    meta.value = { current_page: p.current_page || 1, last_page: p.last_page || 1, total: p.total || 0, from: p.from || 0, to: p.to || 0 };
    summary.value = res.data.summary || summary.value;
  } catch (err) {
    toast.error(err.response?.data?.message || 'গ্রাহক লোড হয়নি');
  } finally {
    loading.value = false;
  }
}

let timer = null;
const debouncedLoad = () => { clearTimeout(timer); timer = setTimeout(() => load(1), 300); };

async function open(c) {
  detailLoading.value = true;
  detail.value = null;
  try {
    detail.value = (await api.get(`/admin/customers/${encodeURIComponent(c.customer_key)}`)).data.data;
  } catch (err) {
    toast.error(err.response?.data?.message || 'গ্রাহকের তথ্য লোড হয়নি');
  } finally {
    detailLoading.value = false;
  }
}

onMounted(() => load());
useAdminDeepLink({ search, reload: () => load(1) });
</script>
