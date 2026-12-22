<template>
  <div class="space-y-5">
    <PageHeader title="বিক্রয় রিপোর্ট" subtitle="বাতিল আর ফেরত অর্ডার বাদ দিয়ে আসল বিক্রি। “আদায় হয়েছে” মানে টাকা হাতে এসেছে; বাকিটা কুরিয়ার এখনো তুলবে।">
      <template #actions>
        <button type="button" class="adm-btn" :disabled="!data" @click="exportCsv"><Download :size="16" /> CSV ডাউনলোড</button>
      </template>
    </PageHeader>

    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
      <div class="flex flex-wrap gap-1.5">
        <button
          v-for="p in PRESETS"
          :key="p.key"
          type="button"
          @click="applyPreset(p.key)"
          :class="['adm-chip px-3 py-1.5 text-[12px] transition-colors', preset === p.key ? 'bg-admin-sidebar text-white' : 'bg-white ring-1 ring-inset ring-admin-border text-admin-muted hover:text-admin-text']"
        >
          {{ p.label }}
        </button>
      </div>
      <div class="flex items-center gap-2 text-[13px]">
        <input v-model="start" type="date" class="adm-input w-auto" :max="end" @change="preset = 'custom'; load()" />
        <span class="text-admin-muted">থেকে</span>
        <input v-model="end" type="date" class="adm-input w-auto" :min="start" :max="today" @change="preset = 'custom'; load()" />
      </div>
    </div>

    <div v-if="loading && !data" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
      <div v-for="n in 8" :key="n" class="h-24 rounded-2xl bg-white border border-admin-border animate-pulse"></div>
    </div>

    <template v-else-if="data">
      <div :class="['grid gap-3 sm:grid-cols-2 xl:grid-cols-4 transition-opacity', loading ? 'opacity-60' : '']">
        <div v-for="k in kpis" :key="k.label" class="adm-card px-4 py-3.5">
          <p class="flex items-center gap-1.5 text-[12px] text-admin-muted"><component :is="k.icon" :size="14" /> {{ k.label }}</p>
          <p :class="['mt-1 text-xl font-bold tabular-nums', k.tone || 'text-admin-text']">{{ k.value }}</p>
          <p v-if="k.sub" class="text-[11.5px] text-admin-muted mt-0.5">{{ k.sub }}</p>
        </div>
      </div>

      <div class="adm-card">
        <div class="adm-card-head">
          <div>
            <p class="adm-card-title">প্রতিদিনের বিক্রি</p>
            <p class="adm-card-sub">বাতিল বাদে অর্ডারের মোট টাকা</p>
          </div>
        </div>
        <div class="adm-card-body h-72">
          <Line v-if="hasSales" :data="chartData" :options="chartOptions" />
          <EmptyState v-else :icon="BarChart3" title="এই সময়ে কোনো বিক্রি নেই" text="অন্য তারিখ বেছে দেখুন।" />
        </div>
      </div>

      <div class="grid gap-5 lg:grid-cols-2">
        <div class="adm-card">
          <div class="adm-card-head"><p class="adm-card-title">সবচেয়ে বেশি বিক্রি হওয়া পণ্য</p></div>
          <ul v-if="data.top_products?.length" class="divide-y divide-admin-border">
            <li v-for="(p, i) in data.top_products" :key="p.product_id ?? i" class="flex items-center gap-3 px-5 py-2.5 text-[13px]">
              <span class="w-6 text-admin-muted tabular-nums">{{ i + 1 }}</span>
              <span class="flex-1 min-w-0 truncate font-medium text-admin-text">{{ p.name }}</span>
              <span class="text-admin-muted tabular-nums whitespace-nowrap">{{ Number(p.units_sold) }}টি</span>
              <span class="w-24 text-right font-semibold tabular-nums">৳{{ money(p.revenue) }}</span>
            </li>
          </ul>
          <EmptyState v-else :icon="Shirt" title="এই সময়ে কোনো পণ্য বিক্রি হয়নি" />
        </div>

        <div class="adm-card">
          <div class="adm-card-head"><p class="adm-card-title">ক্যাটাগরি অনুযায়ী বিক্রি</p></div>
          <ul v-if="data.top_categories?.length" class="px-5 py-3 space-y-3">
            <li v-for="c in data.top_categories" :key="c.name" class="text-[13px]">
              <div class="flex justify-between gap-3 mb-1">
                <span class="font-medium text-admin-text">{{ c.name }}</span>
                <span class="tabular-nums text-admin-muted">{{ Number(c.units_sold) }}টি · <span class="font-semibold text-admin-text">৳{{ money(c.revenue) }}</span></span>
              </div>
              <div class="h-2 rounded-full bg-admin-bg overflow-hidden">
                <div class="h-full rounded-full bg-admin-accent" :style="{ width: barWidth(c.revenue, data.top_categories) }"></div>
              </div>
            </li>
          </ul>
          <EmptyState v-else :icon="FolderTree" title="এখনো কোনো ক্যাটাগরির বিক্রি নেই" />
        </div>

        <div class="adm-card">
          <div class="adm-card-head"><p class="adm-card-title">পেমেন্টের মাধ্যম</p></div>
          <ul v-if="data.payment_methods?.length" class="divide-y divide-admin-border">
            <li v-for="m in data.payment_methods" :key="m.payment_method" class="flex items-center justify-between px-5 py-2.5 text-[13px]">
              <span class="font-medium text-admin-text">{{ PAYMENT[m.payment_method] || m.payment_method }}</span>
              <span class="tabular-nums text-admin-muted">{{ m.count }}টি অর্ডার · <span class="font-semibold text-admin-text">৳{{ money(m.total) }}</span></span>
            </li>
          </ul>
          <EmptyState v-else :icon="Wallet" title="এই সময়ে কোনো পেমেন্ট নেই" />
        </div>

        <div class="adm-card">
          <div class="adm-card-head"><p class="adm-card-title">অর্ডারের অবস্থা</p></div>
          <ul v-if="data.order_statuses?.length" class="divide-y divide-admin-border">
            <li v-for="s in data.order_statuses" :key="s.order_status" class="flex items-center justify-between px-5 py-2.5 text-[13px]">
              <StatusBadge :status="s.order_status" />
              <span class="tabular-nums text-admin-muted">{{ s.count }}টি · ৳{{ money(s.total) }}</span>
            </li>
          </ul>
          <EmptyState v-else :icon="ShoppingBag" title="এই সময়ে কোনো অর্ডার নেই" />
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { Line } from 'vue-chartjs';
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, Tooltip, Filler } from 'chart.js';
import { Download, BarChart3, Shirt, FolderTree, Wallet, ShoppingBag, Banknote, HandCoins, Clock, Receipt, Package, XCircle, Tag, Truck } from 'lucide-vue-next';
import PageHeader from '../../components/admin/ui/PageHeader.vue';
import EmptyState from '../../components/admin/ui/EmptyState.vue';
import StatusBadge from '../../components/admin/StatusBadge.vue';
import { adminLang } from '../../admin-i18n/state';
import { useToastStore } from '../../stores/toast';
import api from '../../api';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Tooltip, Filler);

const toast = useToastStore();
const PRESETS = [
  { key: '7', label: 'গত ৭ দিন' },
  { key: '30', label: 'গত ৩০ দিন' },
  { key: '90', label: 'গত ৯০ দিন' },
  { key: 'month', label: 'এই মাস' },
  { key: 'last_month', label: 'গত মাস' },
];
const PAYMENT = { cod: 'ক্যাশ অন ডেলিভারি', bkash: 'বিকাশ', nagad: 'নগদ', sslcommerz: 'কার্ড (SSLCommerz)', stripe: 'কার্ড' };

const iso = (d) => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
const today = iso(new Date());
const preset = ref('30');
const start = ref('');
const end = ref(today);
const data = ref(null);
const loading = ref(false);

const money = (n) => Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });

function applyPreset(key) {
  preset.value = key;
  const now = new Date();
  if (key === 'month') {
    start.value = iso(new Date(now.getFullYear(), now.getMonth(), 1));
    end.value = today;
  } else if (key === 'last_month') {
    start.value = iso(new Date(now.getFullYear(), now.getMonth() - 1, 1));
    end.value = iso(new Date(now.getFullYear(), now.getMonth(), 0));
  } else {
    const d = new Date();
    d.setDate(d.getDate() - (Number(key) - 1));
    start.value = iso(d);
    end.value = today;
  }
  load();
}

async function load() {
  loading.value = true;
  try {
    data.value = (await api.get('/admin/reports', { params: { start_date: start.value, end_date: end.value } })).data.data;
  } catch (err) {
    toast.error(err.response?.data?.message || 'রিপোর্ট লোড হয়নি');
  } finally {
    loading.value = false;
  }
}

const kpis = computed(() => {
  const m = data.value?.metrics || {};
  return [
    { label: 'মোট বিক্রি', value: `৳${money(m.gross_sales)}`, sub: 'বাতিল ও ফেরত বাদে', icon: Banknote, tone: 'text-admin-sidebar' },
    { label: 'আদায় হয়েছে', value: `৳${money(m.net_sales)}`, sub: 'টাকা হাতে এসেছে', icon: HandCoins, tone: 'text-emerald-700' },
    { label: 'আদায় বাকি', value: `৳${money(m.pending_collection)}`, sub: 'কুরিয়ার এখনো তুলবে', icon: Clock, tone: Number(m.pending_collection) > 0 ? 'text-amber-700' : '' },
    { label: 'অর্ডার', value: m.total_orders ?? 0, sub: `গড় অর্ডার ৳${money(m.average_order_value)}`, icon: Receipt },
    { label: 'বিক্রি হওয়া পিস', value: m.total_units_sold ?? 0, icon: Package },
    { label: 'বাতিল / ফেরত', value: m.cancelled_orders ?? 0, sub: `৳${money(m.refunded_amount)}`, icon: XCircle, tone: m.cancelled_orders ? 'text-rose-700' : '' },
    { label: 'কুপনে ছাড়', value: `৳${money(m.total_discounts)}`, icon: Tag },
    { label: 'ডেলিভারি চার্জ', value: `৳${money(m.shipping_revenue)}`, icon: Truck },
  ];
});

const hasSales = computed(() => (data.value?.timeline || []).some((d) => d.sales > 0));
const chartData = computed(() => ({
  labels: (data.value?.timeline || []).map((d) => new Date(d.day).toLocaleDateString(adminLang.value === 'en' ? 'en-GB' : 'bn-BD', { day: 'numeric', month: 'short' })),
  datasets: [{
    data: (data.value?.timeline || []).map((d) => d.sales),
    borderColor: '#16A36A',
    backgroundColor: 'rgba(22, 163, 106, 0.10)',
    pointBackgroundColor: '#14382A',
    pointRadius: 3,
    fill: true,
    tension: 0.3,
  }],
}));
const chartOptions = computed(() => ({
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => ` ৳${money(c.parsed.y)}` } } },
  scales: {
    x: { grid: { display: false }, ticks: { color: '#69736E', maxTicksLimit: 10 } },
    y: { beginAtZero: true, grid: { color: '#EEF1EF' }, ticks: { color: '#69736E', callback: (v) => `৳${money(v)}` } },
  },
}));

const barWidth = (value, list) => {
  const max = Math.max(...list.map((x) => Number(x.revenue) || 0), 1);
  return `${Math.max(4, (Number(value) / max) * 100)}%`;
};

function exportCsv() {
  const rows = [['date', 'orders', 'sales_bdt'], ...data.value.timeline.map((d) => [d.day, d.orders, d.sales])];
  const csv = rows.map((r) => r.join(',')).join('\n');
  const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
  const a = Object.assign(document.createElement('a'), { href: url, download: `sales-${start.value}-to-${end.value}.csv` });
  a.click();
  URL.revokeObjectURL(url);
}

onMounted(() => applyPreset('30'));
</script>
