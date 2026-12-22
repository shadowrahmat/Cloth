<template>
  <div class="space-y-4">
    <!-- Greeting + quick actions -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
      <div>
        <h2 class="text-xl font-bold tracking-tight text-[#171C1A]">{{ greeting }}, {{ firstName }}</h2>
        <p class="text-[12.5px] text-[#9AA39F]">{{ todayLabel }}</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <router-link
          v-for="a in quickActions"
          :key="a.to"
          :to="a.to"
          :class="[
            'inline-flex items-center gap-1.5 h-8 px-3 rounded-lg text-[13px] font-medium transition-colors',
            a.primary ? 'bg-[#14382A] text-white hover:bg-[#16A36A]' : 'text-[#4B5450] hover:bg-white hover:text-[#171C1A]',
          ]"
        >
          <component :is="a.icon" class="w-4 h-4" />
          {{ a.label }}
        </router-link>
      </div>
    </div>

    <!-- Today's work + setup checklist -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
      <section :class="['bg-white rounded-xl border border-[#ECEFED]', showSetup ? 'lg:col-span-7' : 'lg:col-span-12']">
        <div class="px-4 py-3 border-b border-[#F0F2F1] flex items-center justify-between">
          <h3 class="text-sm font-semibold text-[#171C1A] flex items-center gap-2"><ListChecks class="w-4 h-4 text-[#16A36A]" /> আজকের কাজ</h3>
          <span v-if="today.orders_today" class="text-xs text-[#69736E]">আজ {{ bnNumber(today.orders_today) }}টি অর্ডার এসেছে</span>
        </div>
        <div v-if="loading" class="p-4 space-y-2">
          <div v-for="n in 3" :key="n" class="h-11 bg-slate-50 rounded animate-pulse"></div>
        </div>
        <ul v-else-if="tasks.length" class="divide-y divide-[#F0F2F1]">
          <li v-for="t in tasks" :key="t.key" class="flex items-center gap-3 px-4 py-2.5">
            <span :class="['min-w-9 h-9 px-2 rounded-lg flex items-center justify-center text-[14px] font-bold tabular-nums', TONE_BADGE[t.tone]]">{{ bnNumber(t.count) }}</span>
            <div class="flex-1 min-w-0">
              <p class="text-[13.5px] font-medium text-[#171C1A]">{{ t.label }}</p>
              <p v-if="t.help" class="text-[11.5px] text-[#69736E]">{{ t.help }}</p>
            </div>
            <button v-if="t.action" type="button" class="adm-btn adm-btn-primary !py-1.5 whitespace-nowrap" :disabled="working" @click="t.action">{{ t.actionLabel }}</button>
            <router-link :to="t.to" class="adm-btn !py-1.5 whitespace-nowrap">{{ t.linkLabel || 'দেখুন' }}</router-link>
          </li>
        </ul>
        <p v-else class="px-4 py-8 text-center text-[13px] text-[#69736E]"><span class="text-emerald-600">✓</span> সব কাজ শেষ, এখন কিছু বাকি নেই।</p>
      </section>

      <section v-if="showSetup" class="lg:col-span-5 bg-white rounded-xl border border-[#ECEFED]">
        <div class="px-4 py-3 border-b border-[#F0F2F1]">
          <div class="flex items-center justify-between">
            <h3 class="text-sm font-semibold text-[#171C1A] flex items-center gap-2"><Rocket class="w-4 h-4 text-[#16A36A]" /> সাইট চালুর আগে সেটআপ</h3>
            <span class="text-xs font-semibold text-[#69736E]">{{ bnNumber(setupDone) }}/{{ bnNumber(setup.length) }}</span>
          </div>
          <div class="mt-2 h-1.5 rounded-full bg-[#F0F2F1] overflow-hidden"><div class="h-full bg-[#16A36A] rounded-full transition-all" :style="{ width: `${(setupDone / setup.length) * 100}%` }"></div></div>
        </div>
        <ul class="divide-y divide-[#F0F2F1]">
          <li v-for="s in setup" :key="s.key" class="flex items-start gap-3 px-4 py-2.5">
            <CircleCheck v-if="s.done" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" />
            <Circle v-else class="w-5 h-5 text-[#C4CBC8] shrink-0 mt-0.5" />
            <div class="flex-1 min-w-0">
              <p :class="['text-[13px] font-medium', s.done ? 'text-[#9AA39F] line-through' : 'text-[#171C1A]']">{{ SETUP[s.key]?.label || s.key }}</p>
              <p v-if="!s.done" class="text-[11.5px] text-[#69736E]">{{ SETUP[s.key]?.help }}</p>
            </div>
            <router-link v-if="!s.done" :to="s.to" class="text-xs font-semibold text-[#16A36A] hover:underline whitespace-nowrap mt-0.5">ঠিক করুন →</router-link>
          </li>
        </ul>
      </section>
    </div>

    <!-- KPIs -->
    <div class="grid grid-cols-2 md:grid-cols-3 2xl:grid-cols-6 gap-3">
      <MetricCard title="আজকের বিক্রি" :value="money(stats.sales_today)" :subtext="`${bnNumber(stats.orders_today || 0)} টি অর্ডার`" :loading="loading" to="/admin/orders">
        <template #icon><Banknote class="w-4 h-4" /></template>
      </MetricCard>
      <MetricCard title="গত ৭ দিনের বিক্রি" :value="money(stats.sales_week)" :change-pct="stats.sales_week_change" subtext="আগের ৭ দিনের তুলনায়" :loading="loading" to="/admin/reports">
        <template #icon><TrendingUp class="w-4 h-4" /></template>
      </MetricCard>
      <MetricCard title="গত ৭ দিনের অর্ডার" :value="bnNumber(stats.orders_week || 0)" :change-pct="stats.orders_week_change" subtext="আগের ৭ দিনের তুলনায়" :loading="loading" to="/admin/orders">
        <template #icon><ShoppingBag class="w-4 h-4" /></template>
      </MetricCard>
      <MetricCard title="মোট বিক্রি" :value="money(stats.total_sales)" :subtext="`আদায় হয়েছে ${money(stats.collected)}`" :loading="loading" to="/admin/reports">
        <template #icon><Wallet class="w-4 h-4" /></template>
      </MetricCard>
      <MetricCard title="নতুন গ্রাহক (৭ দিন)" :value="bnNumber(stats.customers_week || 0)" :change-pct="stats.customers_week_change" :subtext="`মোট ${bnNumber(stats.total_customers || 0)} জন`" :loading="loading" to="/admin/customers">
        <template #icon><UserPlus class="w-4 h-4" /></template>
      </MetricCard>
      <MetricCard title="পণ্য" :value="bnNumber(stats.total_products || 0)" :subtext="stats.low_stock_count ? `${bnNumber(stats.low_stock_count)} টির স্টক কম` : 'সব পণ্যে স্টক আছে'" :loading="loading" to="/admin/products">
        <template #icon><Shirt class="w-4 h-4" /></template>
      </MetricCard>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
      <div class="lg:col-span-8">
        <ChartCard title="বিক্রি — গত ৭ দিন" subtitle="বাতিল বাদে সব অর্ডারের মোট টাকা">
          <div v-if="loading" class="h-56 animate-pulse bg-slate-50 rounded-lg"></div>
          <div v-else-if="!hasSales" class="h-56 flex flex-col items-center justify-center text-sm text-[#69736E] gap-1">
            <ChartColumn class="w-8 h-8 text-[#C4CBC8]" />
            গত ৭ দিনে কোনো বিক্রি হয়নি
          </div>
          <div v-else class="h-56 relative"><Line :data="revenueChartData" :options="lineOptions" /></div>
        </ChartCard>
      </div>
      <div class="lg:col-span-4">
        <ChartCard title="দৈনিক অর্ডার" subtitle="প্রতিদিন কয়টি অর্ডার এসেছে">
          <div v-if="loading" class="h-56 animate-pulse bg-slate-50 rounded-lg"></div>
          <div v-else class="h-56 relative"><Bar :data="orderVolumeChartData" :options="barOptions" /></div>
        </ChartCard>
      </div>
    </div>

    <!-- Recent orders + low stock -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
      <section class="lg:col-span-7 bg-white rounded-xl border border-[#ECEFED]">
        <div class="px-4 py-3 border-b border-[#F0F2F1] flex items-center justify-between">
          <h3 class="text-sm font-semibold text-[#171C1A]">সাম্প্রতিক অর্ডার</h3>
          <router-link to="/admin/orders" class="text-xs font-semibold text-[#16A36A] hover:underline">সব অর্ডার →</router-link>
        </div>
        <div v-if="loading" class="p-5 space-y-3">
          <div v-for="n in 4" :key="n" class="h-10 bg-slate-50 rounded animate-pulse"></div>
        </div>
        <div v-else-if="recentOrders.length" class="divide-y divide-[#F0F2F1]">
          <router-link
            v-for="o in recentOrders"
            :key="o.id"
            :to="{ path: '/admin/orders', query: { search: o.order_number } }"
            class="flex items-center gap-4 px-4 py-2.5 hover:bg-[#F7F8FA] transition-colors"
          >
            <div class="min-w-0 flex-1">
              <p class="text-sm font-semibold text-[#171C1A] truncate">{{ o.customer_name }}</p>
              <p class="text-xs text-[#69736E] font-mono truncate">#{{ o.order_number }} · {{ timeAgo(o.created_at) }}</p>
            </div>
            <StatusBadge :status="o.order_status" :label="ORDER_STATUS[o.order_status]" />
            <span class="w-24 text-right text-sm font-semibold text-[#171C1A] tabular-nums">{{ money(o.total) }}</span>
          </router-link>
        </div>
        <p v-else class="px-5 py-10 text-center text-sm text-[#69736E]">এখনো কোনো অর্ডার আসেনি।</p>
      </section>

      <section class="lg:col-span-5 bg-white rounded-xl border border-[#ECEFED]">
        <div class="px-4 py-3 border-b border-[#F0F2F1] flex items-center justify-between">
          <h3 class="text-sm font-semibold text-[#171C1A] flex items-center gap-2">
            <TriangleAlert v-if="lowStock.length" class="w-4 h-4 text-amber-500" /> স্টক কম
          </h3>
          <router-link to="/admin/inventory" class="text-xs font-semibold text-[#16A36A] hover:underline">ইনভেন্টরি →</router-link>
        </div>
        <div v-if="loading" class="p-5 space-y-3">
          <div v-for="n in 4" :key="n" class="h-10 bg-slate-50 rounded animate-pulse"></div>
        </div>
        <div v-else-if="lowStock.length" class="divide-y divide-[#F0F2F1]">
          <router-link
            v-for="p in lowStock"
            :key="p.id"
            :to="{ path: '/admin/products', query: { search: p.sku || p.name } }"
            class="flex items-center gap-3 px-4 py-2 hover:bg-[#F7F8FA] transition-colors"
          >
            <img v-if="p.featured_image" :src="p.featured_image" :alt="p.name" class="w-9 h-11 object-cover rounded bg-[#F7F8FA] shrink-0" loading="lazy" />
            <div v-else class="w-9 h-11 rounded bg-[#F2F4F3] shrink-0"></div>
            <div class="flex-1 min-w-0">
              <p class="text-sm text-[#171C1A] truncate">{{ p.name }}</p>
              <p class="text-xs text-[#69736E] truncate">{{ p.category?.name || '—' }}</p>
            </div>
            <span :class="['px-2 py-0.5 rounded-full text-xs font-semibold tabular-nums', p.stock <= 0 ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800']">
              {{ p.stock <= 0 ? 'শেষ' : `${bnNumber(p.stock)} টি` }}
            </span>
          </router-link>
        </div>
        <p v-else class="px-5 py-10 text-center text-sm text-[#69736E]">সব পণ্যে যথেষ্ট স্টক আছে ✓</p>
      </section>
    </div>

    <!-- Recent activity -->
    <section v-if="activities.length" class="bg-white rounded-xl border border-[#ECEFED]">
      <div class="px-4 py-3 border-b border-[#F0F2F1] flex items-center justify-between">
        <h3 class="text-sm font-semibold text-[#171C1A] flex items-center gap-2"><Clock class="w-4 h-4 text-[#69736E]" /> সাম্প্রতিক কার্যক্রম</h3>
        <router-link v-if="authStore.hasPermission('view_settings')" to="/admin/audit-logs" class="text-xs font-semibold text-[#16A36A] hover:underline">সব দেখুন →</router-link>
      </div>
      <ul class="divide-y divide-[#F0F2F1]">
        <li v-for="a in activities" :key="a.id" class="px-4 py-2 flex items-center gap-3 text-[13px]">
          <span class="w-7 h-7 rounded-full bg-[#F2F4F3] text-[#4B5450] text-xs font-bold flex items-center justify-center shrink-0">
            {{ (a.user?.name || '?').charAt(0).toUpperCase() }}
          </span>
          <span class="flex-1 min-w-0 truncate text-[#171C1A]">{{ a.description || a.action }}</span>
          <span class="text-xs text-[#9AA39F] whitespace-nowrap">{{ timeAgo(a.created_at) }}</span>
        </li>
      </ul>
    </section>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import {
  Plus, ShoppingBag, Truck, LayoutTemplate, Banknote, TrendingUp,
  Wallet, UserPlus, Shirt, ChartColumn, TriangleAlert, Clock, ListChecks, Rocket, CircleCheck, Circle,
} from 'lucide-vue-next';
import { useToastStore } from '../../stores/toast';
import {
  Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, BarElement, Tooltip, Filler,
} from 'chart.js';
import { Line, Bar } from 'vue-chartjs';
import api from '../../api';
import MetricCard from '../../components/admin/MetricCard.vue';
import ChartCard from '../../components/admin/ChartCard.vue';
import StatusBadge from '../../components/admin/StatusBadge.vue';
import { useAuthStore } from '../../stores/auth';
import { useAdminUiStore } from '../../stores/adminUi';
import { money, bnNumber } from '../../admin-nav';
import { adminLang } from '../../admin-i18n/state';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, BarElement, Tooltip, Filler);

const authStore = useAuthStore();
const ui = useAdminUiStore();

const data = ref(null);
const loading = ref(true);

const stats = computed(() => data.value?.stats || {});
const salesChart = computed(() => data.value?.sales_chart || []);
const recentOrders = computed(() => data.value?.recent_orders || []);
const lowStock = computed(() => data.value?.low_stock_products || []);
const activities = computed(() => data.value?.recent_activities || []);
const hasSales = computed(() => salesChart.value.some((d) => d.sales > 0));

const toast = useToastStore();
const TONE_BADGE = { warn: 'bg-amber-50 text-amber-700', danger: 'bg-rose-50 text-rose-700', info: 'bg-sky-50 text-sky-700', ok: 'bg-emerald-50 text-emerald-700' };

// --- today's work
const today = computed(() => data.value?.today || {});
const working = ref(false);
const badge = (key) => ui.alerts.find((a) => a.key === key)?.count || 0;

const confirmAll = async () => {
  const ids = today.value.to_confirm_ids || [];
  if (!ids.length || !window.confirm(`${bnNumber(ids.length)}টি নতুন অর্ডার একসাথে কনফার্ম করবেন? গ্রাহকদের “অর্ডার কনফার্ম হয়েছে” ইমেইল যাবে।`)) return;
  working.value = true;
  try {
    const res = await api.post('/admin/orders/bulk-status', { ids, order_status: 'confirmed', notify_customer: true });
    toast.success(`${bnNumber(res.data.updated || 0)}টি অর্ডার কনফার্ম হয়েছে`);
    await load();
    ui.fetchBadges({ force: true });
  } catch (e) {
    toast.error(e.response?.data?.message || 'কনফার্ম হয়নি');
  } finally {
    working.value = false;
  }
};

const tasks = computed(() => {
  const t = today.value;
  const can = (p) => authStore.hasPermission(p);
  return [
    can('view_orders') && t.to_confirm && { key: 'confirm', count: t.to_confirm, tone: 'warn', label: 'নতুন অর্ডার কনফার্ম করা বাকি', help: 'ফোন করে নিশ্চিত হয়ে কনফার্ম করুন', to: '/admin/orders?status=pending', linkLabel: 'এক এক করে দেখুন', action: can('update_orders') ? confirmAll : null, actionLabel: 'সব কনফার্ম' },
    can('view_orders') && t.to_book && { key: 'book', count: t.to_book, tone: 'warn', label: 'কনফার্মড অর্ডার কুরিয়ারে বুক করা বাকি', help: 'অর্ডার পেজে টিক দিয়ে একসাথে Steadfast-এ বুক করা যায়', to: '/admin/orders?status=confirmed', linkLabel: 'বুক করুন' },
    can('view_orders') && t.in_transit && { key: 'transit', count: t.in_transit, tone: 'info', label: 'পার্সেল পথে আছে', to: '/admin/logistics', linkLabel: 'অবস্থা দেখুন' },
    t.out_of_stock && { key: 'oos', count: t.out_of_stock, tone: 'danger', label: 'পণ্যের স্টক শেষ', help: 'স্টক না থাকলে গ্রাহক কিনতে পারবে না', to: '/admin/inventory', linkLabel: 'স্টক যোগ করুন' },
    badge('pending_returns') && { key: 'returns', count: badge('pending_returns'), tone: 'danger', label: 'রিটার্ন অনুরোধ অপেক্ষমাণ', to: '/admin/returns' },
    badge('new_inquiries') && { key: 'msg', count: badge('new_inquiries'), tone: 'info', label: 'নতুন মেসেজ পড়া হয়নি', to: '/admin/messages' },
    badge('unapproved_reviews') && { key: 'reviews', count: badge('unapproved_reviews'), tone: 'info', label: 'রিভিউ অনুমোদনের অপেক্ষায়', to: '/admin/reviews' },
  ].filter(Boolean);
});

// --- one-time setup checklist (owners only)
const setup = computed(() => data.value?.setup || []);
const setupDone = computed(() => setup.value.filter((s) => s.done).length);
const showSetup = computed(() => authStore.hasPermission('view_settings') && setup.value.length > 0 && setupDone.value < setup.value.length);
const SETUP = {
  courier: { label: 'Steadfast কুরিয়ার যুক্ত করুন', help: 'API Key ও Secret Key দিলে অর্ডার থেকেই পার্সেল বুক হবে' },
  email: { label: 'ইমেইল (SMTP) চালু করুন', help: 'না হলে গ্রাহক অর্ডার কনফার্মের ইমেইল পাবে না' },
  contact: { label: 'দোকানের আসল ফোন ও ইমেইল দিন', help: 'ফুটার ও যোগাযোগ পেজে এখনো নমুনা তথ্য আছে' },
  invoice: { label: 'ইনভয়েসে দোকানের ঠিকানা ও ফোন দিন', help: 'প্রিন্ট করা ইনভয়েসে এগুলো ছাপা হয়' },
  pages: { label: 'পেজ ও পলিসির লেখা নিজের মতো করুন', help: 'About, Shipping, Size guide — নমুনা লেখা বদলানো হয়নি' },
};
const ORDER_STATUS = {
  pending: 'অপেক্ষমাণ', confirmed: 'কনফার্ম', processing: 'প্রস্তুত হচ্ছে', ready_to_ship: 'শিপিং রেডি',
  shipped: 'পাঠানো হয়েছে', delivered: 'ডেলিভারড', cancelled: 'বাতিল',
};

const firstName = computed(() => (authStore.adminUser?.name || 'অ্যাডমিন').split(' ')[0]);
const greeting = computed(() => {
  const h = new Date().getHours();
  if (h < 12) return 'শুভ সকাল';
  if (h < 17) return 'শুভ দুপুর';
  if (h < 20) return 'শুভ সন্ধ্যা';
  return 'শুভ রাত্রি';
});
const todayLabel = new Date().toLocaleDateString('bn-BD', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

const quickActions = computed(() => [
  { label: 'নতুন পণ্য', to: '/admin/products?new=1', icon: Plus, primary: true, permission: 'create_products' },
  { label: 'অর্ডার দেখুন', to: '/admin/orders', icon: ShoppingBag, permission: 'view_orders' },
  { label: 'কুরিয়ারে পাঠান', to: '/admin/logistics', icon: Truck, permission: 'view_orders' },
  { label: 'হোমপেজ সাজান', to: '/admin/homepage-builder', icon: LayoutTemplate, permission: 'view_cms' },
].filter((a) => authStore.hasPermission(a.permission)));

const timeAgo = (value) => {
  if (!value) return '';
  const diff = (Date.now() - new Date(value).getTime()) / 1000;
  if (diff < 60) return 'এইমাত্র';
  if (diff < 3600) return `${bnNumber(Math.floor(diff / 60))} মিনিট আগে`;
  if (diff < 86400) return `${bnNumber(Math.floor(diff / 3600))} ঘণ্টা আগে`;
  if (diff < 86400 * 7) return `${bnNumber(Math.floor(diff / 86400))} দিন আগে`;
  return new Date(value).toLocaleDateString('bn-BD', { day: 'numeric', month: 'short' });
};

// --- charts
const revenueChartData = computed(() => ({
  labels: salesChart.value.map((d) => d.date),
  datasets: [{
    data: salesChart.value.map((d) => d.sales),
    borderColor: '#16A36A',
    backgroundColor: 'rgba(22, 163, 106, 0.10)',
    pointBackgroundColor: '#14382A',
    pointBorderColor: '#fff',
    pointRadius: 4,
    pointHoverRadius: 6,
    fill: true,
    tension: 0.35,
  }],
}));
const orderVolumeChartData = computed(() => ({
  labels: salesChart.value.map((d) => d.date),
  datasets: [{ data: salesChart.value.map((d) => d.orders), backgroundColor: '#14382A', hoverBackgroundColor: '#16A36A', borderRadius: 4 }],
}));
const baseOptions = (fmt) => ({
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { display: false },
    tooltip: { backgroundColor: '#14382A', padding: 10, cornerRadius: 6, callbacks: { label: (c) => ' ' + fmt(c.parsed.y) } },
  },
  scales: {
    x: { grid: { display: false }, ticks: { color: '#69736E', font: { size: 11 } } },
    y: { beginAtZero: true, grid: { color: '#EEF1EF' }, ticks: { color: '#69736E', font: { size: 11 }, precision: 0, callback: (v) => fmt(v) } },
  },
});
// Charts draw on a canvas the admin language switch cannot reach, so their labels follow it here.
const latinDigits = (s) => String(s).replace(/[০-৯]/g, (d) => '০১২৩৪৫৬৭৮৯'.indexOf(d));
const lineOptions = computed(() => baseOptions((v) => (adminLang.value === 'en' ? latinDigits(money(v)) : money(v))));
const barOptions = computed(() => baseOptions((v) => (adminLang.value === 'en' ? `${v}` : `${bnNumber(v)} টি`)));

const load = async () => {
  try {
    const res = await api.get('/admin/dashboard');
    data.value = res.data.data;
  } catch (err) {
    console.error('Failed to load dashboard', err);
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  ui.fetchBadges({ force: true });
  load();
});
</script>
