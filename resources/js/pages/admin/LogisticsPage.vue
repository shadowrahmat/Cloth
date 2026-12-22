<template>
  <div class="space-y-5">
    <PageHeader title="কুরিয়ার ও ডেলিভারি" subtitle="কনফার্ম করা অর্ডার এক ক্লিকে Steadfast-এ বুক করুন। পার্সেলের অবস্থা Steadfast থেকে আপডেট হয়, ডেলিভারি হলে অর্ডারও নিজে থেকে “ডেলিভারড” ও “পরিশোধিত” হয়।">
      <template #actions>
        <button v-if="isAdmin" type="button" class="adm-btn" @click="openSettings"><Settings :size="16" /> Steadfast সেটিং</button>
        <button type="button" class="adm-btn" :disabled="!configured || refreshing" @click="refreshAll"><RefreshCw :size="16" :class="refreshing ? 'animate-spin' : ''" /> সব আপডেট করুন</button>
        <button type="button" class="adm-btn adm-btn-primary" :disabled="!configured" @click="openBook"><PackagePlus :size="16" /> পার্সেল বুক করুন</button>
      </template>
    </PageHeader>

    <!-- Not connected yet -->
    <div v-if="loaded && !configured" class="adm-card border-amber-200 bg-amber-50/50">
      <div class="adm-card-body flex flex-col gap-3 sm:flex-row sm:items-center">
        <span class="w-11 h-11 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0"><PlugZap :size="22" /></span>
        <div class="flex-1">
          <p class="font-semibold text-admin-text">Steadfast এখনো যুক্ত হয়নি</p>
          <p class="text-[13px] text-admin-muted">Steadfast পোর্টাল (steadfast.com.bd) → Settings → API থেকে API Key আর Secret Key নিয়ে এখানে দিন। তারপর এখান থেকেই পার্সেল বুক হবে।</p>
        </div>
        <button v-if="isAdmin" type="button" class="adm-btn adm-btn-primary" @click="openSettings">Key দিন</button>
        <p v-else class="text-[12.5px] text-amber-800">অ্যাডমিনকে Key দিতে বলুন।</p>
      </div>
    </div>

    <div class="adm-card">
      <div class="flex flex-col gap-3 p-4 border-b border-admin-border lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap gap-1.5">
          <button v-for="t in TABS" :key="t.key" type="button" @click="setStatus(t.key)" :class="['adm-chip px-3 py-1.5 text-[12px] transition-colors', status === t.key ? 'bg-admin-sidebar text-white' : 'bg-admin-bg text-admin-muted hover:text-admin-text']">
            {{ t.label }}<span v-if="tabCount(t.key)" class="ml-1 tabular-nums opacity-80">{{ tabCount(t.key) }}</span>
          </button>
        </div>
        <label class="relative w-full lg:w-80">
          <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-admin-muted" />
          <input v-model="search" type="search" class="adm-input pl-9" placeholder="অর্ডার/কনসাইনমেন্ট নম্বর, নাম বা ফোন…" @input="debouncedLoad" />
        </label>
      </div>

      <div v-if="loading" class="p-4 space-y-3">
        <div v-for="n in 4" :key="n" class="h-14 rounded-lg bg-admin-bg animate-pulse"></div>
      </div>
      <EmptyState v-else-if="!shipments.length" :icon="Truck" :title="status === 'active' ? 'এখন কোনো পার্সেল পথে নেই' : 'কোনো পার্সেল পাওয়া যায়নি'" text="অর্ডার কনফার্ম করার পর “পার্সেল বুক করুন” চাপুন।" />
      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-[13px]">
          <thead>
            <tr class="text-[11.5px] text-admin-muted border-b border-admin-border">
              <th class="py-3 px-4 font-semibold">অর্ডার</th>
              <th class="py-3 px-4 font-semibold">প্রাপক</th>
              <th class="py-3 px-4 font-semibold">কনসাইনমেন্ট / ট্র্যাকিং</th>
              <th class="py-3 px-4 font-semibold text-right">কুরিয়ারে নেবে</th>
              <th class="py-3 px-4 font-semibold">অবস্থা</th>
              <th class="py-3 px-4"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-admin-border">
            <tr v-for="s in shipments" :key="s.id" class="hover:bg-admin-bg/60">
              <td class="py-3 px-4">
                <router-link :to="`/admin/orders?search=${s.order?.order_number}`" class="font-mono text-[12.5px] font-semibold text-admin-sidebar hover:underline">{{ s.order?.order_number }}</router-link>
                <p class="text-[12px] text-admin-muted">{{ dateText(s.dispatched_at || s.created_at) }}</p>
              </td>
              <td class="py-3 px-4">
                <p class="font-medium text-admin-text">{{ s.recipient_name }}</p>
                <a :href="`tel:${s.recipient_phone}`" class="text-[12px] text-admin-muted hover:underline">{{ s.recipient_phone }}</a>
              </td>
              <td class="py-3 px-4">
                <p class="font-mono text-[12.5px] text-admin-text">{{ s.consignment_id }}</p>
                <button v-if="s.tracking_code" type="button" class="font-mono text-[12px] text-admin-muted hover:text-admin-text" :title="'ট্র্যাকিং কোড কপি করুন'" @click="copy(s.tracking_code)">{{ s.tracking_code }} <Copy :size="11" class="inline" /></button>
              </td>
              <td class="py-3 px-4 text-right font-semibold tabular-nums">৳{{ money(s.cod_amount) }}</td>
              <td class="py-3 px-4">
                <StatusBadge :status="s.status" :label="SHIP[s.status]" :variant="SHIP_TONE[s.status]" />
                <p v-if="lastChecked(s)" class="text-[11px] text-admin-muted mt-0.5">আপডেট: {{ lastChecked(s) }}</p>
              </td>
              <td class="py-3 px-4 text-right">
                <button v-if="!FINAL.includes(s.status)" type="button" class="adm-btn adm-btn-ghost px-2" :disabled="busy[s.id]" title="Steadfast থেকে অবস্থা আনুন" @click="refreshOne(s)">
                  <RefreshCw :size="15" :class="busy[s.id] ? 'animate-spin' : ''" />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-if="meta.last_page > 1" class="flex items-center justify-end gap-1.5 px-4 py-3 border-t border-admin-border">
        <button type="button" class="adm-btn" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">আগের</button>
        <button type="button" class="adm-btn" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">পরের</button>
      </div>
    </div>

    <!-- Book a parcel -->
    <BaseModal :is-open="bookOpen" title="Steadfast-এ পার্সেল বুক করুন" size="lg" @close="bookOpen = false">
      <div v-if="eligibleLoading" class="space-y-2"><div v-for="n in 3" :key="n" class="h-12 rounded-lg bg-admin-bg animate-pulse"></div></div>
      <EmptyState v-else-if="!eligible.length" :icon="PackageCheck" title="বুক করার মতো কোনো অর্ডার নেই" text="অর্ডার পেজে অর্ডার “কনফার্ম” করলে এখানে দেখাবে।" />
      <form v-else id="book-form" class="space-y-4" @submit.prevent="book">
        <div>
          <label class="adm-label" for="bk-order">কোন অর্ডার</label>
          <select id="bk-order" v-model="form.order_id" required class="adm-input" @change="fillFromOrder">
            <option :value="null" disabled>— অর্ডার বাছুন —</option>
            <option v-for="o in eligible" :key="o.id" :value="o.id">{{ o.order_number }} · {{ o.customer_name }} · ৳{{ money(o.total) }}</option>
          </select>
          <p v-if="selectedOrder" class="adm-help">{{ itemsText(selectedOrder.items) }}</p>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label class="adm-label" for="bk-name">প্রাপকের নাম</label>
            <input id="bk-name" v-model.trim="form.recipient_name" required maxlength="100" class="adm-input" />
          </div>
          <div>
            <label class="adm-label" for="bk-phone">মোবাইল নম্বর</label>
            <input id="bk-phone" v-model.trim="form.recipient_phone" required class="adm-input" placeholder="01XXXXXXXXX" />
            <p v-if="errors.recipient_phone" class="adm-error">{{ errors.recipient_phone }}</p>
          </div>
        </div>
        <div>
          <label class="adm-label" for="bk-addr">পুরো ঠিকানা</label>
          <textarea id="bk-addr" v-model.trim="form.recipient_address" required maxlength="250" rows="2" class="adm-input"></textarea>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label class="adm-label" for="bk-cod">কুরিয়ার কত টাকা তুলবে (৳)</label>
            <input id="bk-cod" v-model.number="form.cod_amount" type="number" min="0" step="1" required class="adm-input text-lg font-semibold" />
            <p class="adm-help">{{ selectedOrder?.payment_status === 'paid' ? 'অর্ডারের টাকা আগেই পাওয়া গেছে — ০ রাখুন।' : 'ক্যাশ অন ডেলিভারি — অর্ডারের মোট টাকা।' }}</p>
          </div>
          <div>
            <label class="adm-label" for="bk-note">কুরিয়ারের জন্য নোট (ঐচ্ছিক)</label>
            <input id="bk-note" v-model.trim="form.note" maxlength="500" class="adm-input" placeholder="যেমন: ডেলিভারির আগে ফোন দিন" />
          </div>
        </div>
      </form>
      <template #footer>
        <button type="button" class="adm-btn" @click="bookOpen = false">বাতিল</button>
        <button type="submit" form="book-form" class="adm-btn adm-btn-primary" :disabled="booking || !form.order_id">{{ booking ? 'বুক হচ্ছে…' : 'Steadfast-এ বুক করুন' }}</button>
      </template>
    </BaseModal>

    <!-- Settings (admins) -->
    <BaseModal :is-open="settingsOpen" title="Steadfast সেটিং" size="md" @close="settingsOpen = false">
      <form id="sf-settings" class="space-y-4" @submit.prevent="saveSettings">
        <p class="rounded-lg bg-admin-bg px-3 py-2.5 text-[12.5px] text-admin-muted leading-relaxed">Steadfast পোর্টালে লগইন করে <strong>Settings → API</strong> থেকে Key দুটো কপি করুন। Secret Key সেভ করার পর আর দেখানো হয় না।</p>
        <div>
          <label class="adm-label" for="sf-key">API Key</label>
          <input id="sf-key" v-model.trim="settings.api_key" class="adm-input font-mono text-[12.5px]" autocomplete="off" />
        </div>
        <div>
          <label class="adm-label" for="sf-secret">Secret Key</label>
          <input id="sf-secret" v-model.trim="settings.secret_key" type="password" class="adm-input font-mono text-[12.5px]" autocomplete="new-password" :placeholder="settings.has_secret ? 'সেভ করা আছে — বদলাতে নতুনটা দিন' : ''" />
        </div>
        <label class="flex items-start gap-2 text-[13px] text-admin-text cursor-pointer select-none">
          <input v-model="settings.auto_status" type="checkbox" class="mt-0.5 w-4 h-4 accent-admin-sidebar" />
          <span>Steadfast-এর অবস্থা অনুযায়ী অর্ডারের অবস্থা নিজে থেকে বদলাবে <span class="block text-[12px] text-admin-muted">পিকআপ হলে “শিপড”, ডেলিভারি হলে “ডেলিভারড” + “পরিশোধিত”, আর গ্রাহক ইমেইল পাবে।</span></span>
        </label>
        <p v-if="settingsResult" :class="['rounded-lg px-3 py-2 text-[13px]', settingsResult.ok ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-700']">{{ settingsResult.text }}</p>

        <details class="rounded-lg border border-admin-border">
          <summary class="px-3 py-2 text-[12.5px] font-semibold text-admin-text cursor-pointer select-none">স্বয়ংক্রিয় আপডেট (Webhook) — ঐচ্ছিক</summary>
          <div class="px-3 pb-3 space-y-2 text-[12.5px]">
            <p class="text-admin-muted">Steadfast পোর্টালে এই লিংক আর টোকেন দিলে পার্সেলের অবস্থা বদলালেই এখানে আপডেট হবে, “সব আপডেট করুন” চাপতে হবে না।</p>
            <div class="flex gap-1.5">
              <input :value="settings.webhook_url" readonly class="adm-input font-mono text-[12px]" />
              <button type="button" class="adm-btn px-2" title="কপি" @click="copy(settings.webhook_url)"><Copy :size="14" /></button>
            </div>
            <div v-if="newToken" class="flex gap-1.5">
              <input :value="newToken" readonly class="adm-input font-mono text-[12px]" />
              <button type="button" class="adm-btn px-2" title="কপি" @click="copy(newToken)"><Copy :size="14" /></button>
            </div>
            <p v-if="newToken" class="text-amber-700">টোকেনটা এখনই কপি করে Steadfast-এ দিন — পরে আর দেখানো হবে না।</p>
            <button type="button" class="adm-btn" @click="rotateToken">{{ settings.has_webhook_token ? 'নতুন টোকেন বানান' : 'টোকেন বানান' }}</button>
          </div>
        </details>
      </form>
      <template #footer>
        <button type="button" class="adm-btn" @click="settingsOpen = false">বন্ধ করুন</button>
        <button type="submit" form="sf-settings" class="adm-btn adm-btn-primary" :disabled="savingSettings">{{ savingSettings ? 'যাচাই হচ্ছে…' : 'সেভ ও যাচাই করুন' }}</button>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { Search, Truck, RefreshCw, PackagePlus, PackageCheck, Settings, PlugZap, Copy } from 'lucide-vue-next';
import PageHeader from '../../components/admin/ui/PageHeader.vue';
import EmptyState from '../../components/admin/ui/EmptyState.vue';
import BaseModal from '../../components/admin/BaseModal.vue';
import StatusBadge from '../../components/admin/StatusBadge.vue';
import { useToastStore } from '../../stores/toast';
import { useAuthStore } from '../../stores/auth';
import { useAdminDeepLink } from '../../composables/useAdminDeepLink';
import api from '../../api';

const toast = useToastStore();
const isAdmin = computed(() => useAuthStore().adminUser?.role === 'admin');

const FINAL = ['delivered', 'partial_delivered', 'returned', 'cancelled'];
const TABS = [{ key: 'active', label: 'পথে আছে' }, { key: 'delivered', label: 'ডেলিভারড' }, { key: 'returned', label: 'ফেরত' }, { key: '', label: 'সব' }];
const SHIP = {
  consignment_created: 'বুক হয়েছে (পিকআপ বাকি)', in_transit: 'পথে আছে', hold: 'হোল্ডে আছে', delivered: 'ডেলিভারড',
  partial_delivered: 'আংশিক ডেলিভারড', returned: 'ফেরত / বাতিল', cancelled: 'বাতিল', unknown: 'অজানা',
};
const SHIP_TONE = { consignment_created: 'info', in_transit: 'info', hold: 'warning', delivered: 'success', partial_delivered: 'success', returned: 'danger', cancelled: 'danger', unknown: 'neutral' };

const shipments = ref([]);
const counts = ref({});
const meta = ref({ current_page: 1, last_page: 1 });
const loading = ref(true);
const loaded = ref(false);
const configured = ref(false);
const search = ref('');
const status = ref('active');
const busy = reactive({});
const refreshing = ref(false);

const bookOpen = ref(false);
const eligible = ref([]);
const eligibleLoading = ref(false);
const booking = ref(false);
const errors = ref({});
const form = ref({ order_id: null, recipient_name: '', recipient_phone: '', recipient_address: '', cod_amount: 0, note: '' });
const selectedOrder = computed(() => eligible.value.find((o) => o.id === form.value.order_id));

const settingsOpen = ref(false);
const settings = ref({ api_key: '', secret_key: '', has_secret: false, has_webhook_token: false, auto_status: true, webhook_url: '' });
const savingSettings = ref(false);
const settingsResult = ref(null);
const newToken = ref('');

const money = (n) => Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });
const dateText = (d) => (d ? new Date(d).toLocaleDateString('bn-BD', { day: 'numeric', month: 'short' }) : '');
const itemsText = (items = []) => items.map((i) => `${i.product_name}${i.size ? ` (${i.size})` : ''} ×${i.quantity}`).join(', ');
const lastChecked = (s) => {
  const at = s.courier_response?.last_status?.at;
  return at ? new Date(at).toLocaleString('bn-BD', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' }) : '';
};
const tabCount = (key) => {
  const c = counts.value;
  if (key === 'active') return Object.entries(c).filter(([k]) => !FINAL.includes(k)).reduce((s, [, v]) => s + v, 0);
  if (key === 'delivered') return (c.delivered || 0) + (c.partial_delivered || 0);
  if (key === 'returned') return (c.returned || 0) + (c.cancelled || 0);
  return 0;
};

async function load(page = 1) {
  loading.value = true;
  try {
    const res = await api.get('/admin/logistics', { params: { page, status: status.value || undefined, search: search.value || undefined } });
    const p = res.data.data || {};
    shipments.value = p.data || [];
    meta.value = { current_page: p.current_page || 1, last_page: p.last_page || 1 };
    counts.value = res.data.counts || {};
    configured.value = !!res.data.configured;
  } catch (err) {
    toast.error(err.response?.data?.message || 'পার্সেল লোড হয়নি');
  } finally {
    loading.value = false;
    loaded.value = true;
  }
}

let timer = null;
const debouncedLoad = () => { clearTimeout(timer); timer = setTimeout(() => load(1), 300); };
const setStatus = (key) => { status.value = key; load(1); };

async function openBook() {
  bookOpen.value = true;
  errors.value = {};
  form.value = { order_id: null, recipient_name: '', recipient_phone: '', recipient_address: '', cod_amount: 0, note: '' };
  eligibleLoading.value = true;
  try {
    eligible.value = (await api.get('/admin/logistics/eligible')).data.data || [];
  } catch (err) {
    toast.error(err.response?.data?.message || 'অর্ডার লোড হয়নি');
  } finally {
    eligibleLoading.value = false;
  }
}

function fillFromOrder() {
  const o = selectedOrder.value;
  if (!o) return;
  const a = o.shipping_address || {};
  form.value.recipient_name = o.customer_name || '';
  form.value.recipient_phone = o.customer_phone || a.phone || '';
  form.value.recipient_address = [a.address_line_1, a.address_line_2, a.city, a.state].filter(Boolean).join(', ');
  form.value.cod_amount = o.payment_status === 'paid' ? 0 : Math.round(Number(o.total || 0));
  form.value.note = o.order_notes ? String(o.order_notes).slice(0, 500) : '';
}

async function book() {
  booking.value = true;
  errors.value = {};
  try {
    const res = await api.post('/admin/logistics/consignment', form.value);
    toast.success(`বুক হয়েছে — কনসাইনমেন্ট ${res.data.data.consignment_id}`);
    bookOpen.value = false;
    status.value = 'active';
    load(1);
  } catch (err) {
    const e = err.response?.data?.errors || {};
    if (e.recipient_phone) errors.value.recipient_phone = err.response.data.message;
    toast.error(err.response?.data?.message || 'বুক করা যায়নি');
  } finally {
    booking.value = false;
  }
}

async function refreshOne(s) {
  busy[s.id] = true;
  try {
    const updated = (await api.get(`/admin/logistics/${s.id}/track`)).data.data;
    Object.assign(s, updated);
    toast.success(`${s.order?.order_number}: ${SHIP[s.status] || s.status}`);
  } catch (err) {
    toast.error(err.response?.data?.message || 'অবস্থা আনা যায়নি');
  } finally {
    delete busy[s.id];
  }
}

async function refreshAll() {
  refreshing.value = true;
  try {
    const res = await api.post('/admin/logistics/refresh');
    if (res.data.message) toast.error(res.data.message);
    else toast.success(`${res.data.updated}টি পার্সেল আপডেট হয়েছে`);
    load(meta.value.current_page);
  } catch (err) {
    toast.error(err.response?.data?.message || 'আপডেট করা যায়নি');
  } finally {
    refreshing.value = false;
  }
}

async function openSettings() {
  settingsOpen.value = true;
  settingsResult.value = null;
  newToken.value = '';
  try {
    settings.value = { ...(await api.get('/admin/courier-settings')).data.data, secret_key: '' };
  } catch (err) {
    toast.error(err.response?.data?.message || 'সেটিং লোড হয়নি');
  }
}

async function saveSettings() {
  savingSettings.value = true;
  settingsResult.value = null;
  try {
    const res = await api.put('/admin/courier-settings', { api_key: settings.value.api_key, secret_key: settings.value.secret_key || null, auto_status: settings.value.auto_status });
    const d = res.data.data;
    settings.value = { ...d, secret_key: '' };
    if (d.balance !== null && d.balance !== undefined) settingsResult.value = { ok: true, text: `যুক্ত হয়েছে ✓ Steadfast ব্যালান্স ৳${money(d.balance)}` };
    else if (d.check_error) settingsResult.value = { ok: false, text: d.check_error };
    else settingsResult.value = { ok: false, text: 'API Key আর Secret Key দুটোই দিন।' };
    load(1);
  } catch (err) {
    toast.error(err.response?.data?.message || 'সেভ করা যায়নি');
  } finally {
    savingSettings.value = false;
  }
}

async function rotateToken() {
  if (settings.value.has_webhook_token && !confirm('নতুন টোকেন বানালে পুরনোটা আর কাজ করবে না — Steadfast-এও নতুনটা দিতে হবে। এগোবেন?')) return;
  try {
    newToken.value = (await api.post('/admin/courier-settings/webhook-token')).data.token;
    settings.value.has_webhook_token = true;
  } catch (err) {
    toast.error(err.response?.data?.message || 'টোকেন বানানো যায়নি');
  }
}

async function copy(text) {
  try {
    await navigator.clipboard.writeText(text);
    toast.success('কপি হয়েছে');
  } catch {
    toast.error('কপি করা যায়নি');
  }
}

onMounted(() => load());
useAdminDeepLink({ search, onNew: () => configured.value && openBook(), reload: () => load(1) });
</script>
