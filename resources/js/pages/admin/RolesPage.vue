<template>
  <div class="space-y-5">
    <PageHeader title="রোল ও অনুমতি" subtitle="ম্যানেজার বা অন্য স্টাফ অ্যাডমিনের কোন অংশ দেখতে ও বদলাতে পারবে, তা রোল দিয়ে ঠিক করুন। অ্যাডমিন সবসময় সব কিছু করতে পারে।">
      <template #actions>
        <router-link to="/admin/users" class="adm-btn"><Users :size="16" /> স্টাফ</router-link>
        <button type="button" class="adm-btn adm-btn-primary" @click="openCreate"><Plus :size="16" /> নতুন রোল</button>
      </template>
    </PageHeader>

    <div v-if="loading" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      <div v-for="n in 3" :key="n" class="h-44 rounded-2xl bg-white border border-admin-border animate-pulse"></div>
    </div>

    <div v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      <article v-for="r in roles" :key="r.id" class="adm-card flex flex-col">
        <div class="adm-card-body flex-1 space-y-3">
          <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
              <span :class="['w-10 h-10 rounded-xl flex items-center justify-center shrink-0', r.slug === 'admin' ? 'bg-admin-sidebar text-white' : 'bg-emerald-50 text-admin-sidebar']">
                <ShieldCheck :size="20" :stroke-width="1.75" />
              </span>
              <div class="min-w-0">
                <p class="font-semibold text-admin-text truncate">{{ roleName(r) }}</p>
                <p v-if="r.users_count != null" class="text-[12px] text-admin-muted">{{ r.users_count }} জন</p>
              </div>
            </div>
            <span v-if="r.slug === 'admin'" class="adm-chip bg-admin-sidebar text-white">সব অনুমতি</span>
          </div>
          <p class="text-[13px] text-admin-muted leading-relaxed">{{ roleHint(r) }}</p>

          <ul v-if="!['admin', 'customer'].includes(r.slug)" class="flex flex-wrap gap-1.5">
            <li v-for="m in summary(r)" :key="m.module" class="adm-chip bg-admin-bg text-admin-text font-medium">
              {{ m.label }}: <span class="text-admin-muted">{{ m.actions }}</span>
            </li>
            <li v-if="!summary(r).length" class="text-[12.5px] text-admin-muted">কোনো অনুমতি নেই</li>
          </ul>
        </div>
        <div class="flex items-center justify-end gap-1 px-4 py-3 border-t border-admin-border">
          <button v-if="!['admin', 'customer'].includes(r.slug)" type="button" class="adm-btn adm-btn-ghost" @click="openEdit(r)"><Pencil :size="15" /> অনুমতি বদলান</button>
          <button v-if="!PROTECTED.includes(r.slug)" type="button" class="adm-btn adm-btn-ghost adm-btn-danger px-2" title="মুছুন" @click="remove(r)"><Trash2 :size="15" /></button>
        </div>
      </article>
    </div>

    <BaseModal :is-open="modalOpen" :title="editing ? `রোল এডিট: ${roleName(editing)}` : 'নতুন রোল'" size="xl" @close="modalOpen = false">
      <form id="role-form" class="space-y-5" @submit.prevent="save">
        <p v-if="errorMsg" class="rounded-lg bg-rose-50 px-3 py-2 text-[13px] text-rose-700">{{ errorMsg }}</p>
        <div class="grid sm:grid-cols-2 gap-3">
          <div>
            <label class="adm-label" for="r-name">রোলের নাম</label>
            <input id="r-name" v-model.trim="form.name" required maxlength="255" class="adm-input" placeholder="যেমন: স্টক দেখাশোনাকারী" />
          </div>
          <div>
            <label class="adm-label" for="r-desc">কী কাজ করবে (ঐচ্ছিক)</label>
            <input id="r-desc" v-model.trim="form.description" class="adm-input" placeholder="যেমন: শুধু স্টক আর অর্ডার দেখবে" />
          </div>
        </div>

        <div class="rounded-xl border border-admin-border overflow-hidden">
          <div class="flex items-center justify-between gap-3 px-4 py-2.5 bg-admin-bg border-b border-admin-border">
            <span class="text-[13px] font-semibold text-admin-text">কী কী করতে পারবে</span>
            <span class="text-[12px] text-admin-muted">{{ form.permission_ids.length }}টি বাছাই করা</span>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-[13px]">
              <thead>
                <tr class="text-[11.5px] text-admin-muted border-b border-admin-border">
                  <th class="py-2.5 px-4 text-left font-semibold">অংশ</th>
                  <th v-for="a in ACTIONS" :key="a.key" class="py-2.5 px-3 text-center font-semibold">{{ a.label }}</th>
                  <th class="py-2.5 px-3 text-center font-semibold">সব</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-admin-border">
                <tr v-for="row in matrix" :key="row.module" class="hover:bg-admin-bg/60">
                  <td class="py-2.5 px-4">
                    <p class="font-semibold text-admin-text">{{ row.label }}</p>
                    <p class="text-[11.5px] text-admin-muted">{{ row.hint }}</p>
                  </td>
                  <td v-for="a in ACTIONS" :key="a.key" class="py-2.5 px-3 text-center">
                    <input
                      v-if="row.perms[a.key]"
                      v-model="form.permission_ids"
                      type="checkbox"
                      :value="row.perms[a.key].id"
                      :aria-label="`${row.label}: ${a.label}`"
                      class="w-4 h-4 accent-admin-sidebar"
                    />
                  </td>
                  <td class="py-2.5 px-3 text-center">
                    <input type="checkbox" :checked="rowAll(row)" :aria-label="`${row.label}: সব`" class="w-4 h-4 accent-admin-sidebar" @change="toggleRow(row, $event.target.checked)" />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        <p class="adm-help">“দেখা” না দিলে ওই অংশটা মেনুতেই আসবে না। স্টাফ যোগ করা, রোল আর ইমেইল সেটিং শুধু অ্যাডমিন বদলাতে পারে।</p>
      </form>
      <template #footer>
        <button type="button" class="adm-btn" @click="modalOpen = false">বাতিল</button>
        <button type="submit" form="role-form" class="adm-btn adm-btn-primary" :disabled="saving">{{ saving ? 'সেভ হচ্ছে…' : 'সেভ করুন' }}</button>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { Plus, Pencil, Trash2, ShieldCheck, Users } from 'lucide-vue-next';
import PageHeader from '../../components/admin/ui/PageHeader.vue';
import BaseModal from '../../components/admin/BaseModal.vue';
import { useToastStore } from '../../stores/toast';
import { useAdminDeepLink } from '../../composables/useAdminDeepLink';
import api from '../../api';

const toast = useToastStore();

const PROTECTED = ['admin', 'manager', 'customer'];
const ACTIONS = [
  { key: 'view', label: 'দেখা' },
  { key: 'create', label: 'যোগ' },
  { key: 'update', label: 'বদল' },
  { key: 'delete', label: 'মুছা' },
];
const MODULES = {
  products: { label: 'পণ্য', hint: 'পণ্যের তালিকা, দাম, ছবি' },
  categories: { label: 'ক্যাটাগরি', hint: 'ক্যাটাগরি ও সাব-ক্যাটাগরি' },
  inventory: { label: 'স্টক', hint: 'স্টক বাড়ানো-কমানো' },
  orders: { label: 'অর্ডার', hint: 'অর্ডার, রিটার্ন, কুরিয়ার' },
  customers: { label: 'গ্রাহক', hint: 'গ্রাহকের তথ্য ও অর্ডার ইতিহাস' },
  cms: { label: 'ওয়েবসাইট', hint: 'হোমপেজ, পেজ, ব্লগ, কুপন' },
  media: { label: 'মিডিয়া', hint: 'ছবি আপলোড ও লাইব্রেরি' },
  settings: { label: 'সেটিংস', hint: 'দোকানের সেটিং' },
  users: { label: 'স্টাফ', hint: 'স্টাফের তালিকা দেখা' },
};
const ROLE_NAMES = {
  admin: ['অ্যাডমিন', 'সব কিছু করতে পারে — স্টাফ, রোল আর সব সেটিং সহ।'],
  manager: ['ম্যানেজার', 'দোকান চালানোর রোজকার কাজ: পণ্য, অর্ডার, স্টক আর ওয়েবসাইটের লেখা।'],
  customer: ['গ্রাহক', 'শুধু ওয়েবসাইটে কেনাকাটা করে, অ্যাডমিনে ঢুকতে পারে না।'],
};

const roles = ref([]);
const available = ref({});
const loading = ref(true);

const modalOpen = ref(false);
const editing = ref(null);
const saving = ref(false);
const errorMsg = ref('');
const form = ref({ name: '', description: '', permission_ids: [] });

const roleName = (r) => ROLE_NAMES[r.slug]?.[0] || r.name;
const roleHint = (r) => ROLE_NAMES[r.slug]?.[1] || r.description || '';

// Module rows with their view / create / update / delete permission, in a fixed friendly order.
const matrix = computed(() => {
  const order = Object.keys(MODULES);
  return Object.entries(available.value)
    .sort(([a], [b]) => (order.indexOf(a) + 1 || 99) - (order.indexOf(b) + 1 || 99))
    .map(([module, perms]) => {
      const byAction = {};
      for (const p of perms) {
        const action = (p.slug || '').split('_')[0];
        if (ACTIONS.some((a) => a.key === action)) byAction[action] = p;
      }
      return { module, label: MODULES[module]?.label || module, hint: MODULES[module]?.hint || '', perms: byAction };
    });
});

const summary = (r) => {
  const ids = new Set((r.permissions || []).map((p) => p.id));
  return matrix.value
    .map((row) => ({ module: row.module, label: row.label, actions: ACTIONS.filter((a) => row.perms[a.key] && ids.has(row.perms[a.key].id)).map((a) => a.label).join(', ') }))
    .filter((m) => m.actions);
};

const rowIds = (row) => Object.values(row.perms).map((p) => p.id);
const rowAll = (row) => rowIds(row).every((id) => form.value.permission_ids.includes(id));
function toggleRow(row, on) {
  const ids = rowIds(row);
  const rest = form.value.permission_ids.filter((id) => !ids.includes(id));
  form.value.permission_ids = on ? [...rest, ...ids] : rest;
}

async function load() {
  loading.value = true;
  try {
    const res = await api.get('/admin/roles');
    roles.value = res.data.data || [];
    available.value = res.data.available_permissions || {};
  } catch (err) {
    toast.error(err.response?.data?.message || 'রোল লোড হয়নি');
  } finally {
    loading.value = false;
  }
}

function openCreate() {
  editing.value = null;
  errorMsg.value = '';
  // Sensible start: every section viewable.
  form.value = { name: '', description: '', permission_ids: matrix.value.map((row) => row.perms.view?.id).filter(Boolean) };
  modalOpen.value = true;
}

function openEdit(r) {
  editing.value = r;
  errorMsg.value = '';
  form.value = { name: r.name, description: r.description || '', permission_ids: (r.permissions || []).map((p) => p.id) };
  modalOpen.value = true;
}

async function save() {
  saving.value = true;
  errorMsg.value = '';
  try {
    if (editing.value) await api.put(`/admin/roles/${editing.value.id}`, form.value);
    else await api.post('/admin/roles', form.value);
    toast.success(editing.value ? 'রোল আপডেট হয়েছে' : 'রোল তৈরি হয়েছে');
    modalOpen.value = false;
    load();
  } catch (err) {
    const e = err.response?.data?.errors;
    errorMsg.value = e?.slug ? 'এই নামে আগে থেকেই একটা রোল আছে।' : (e ? Object.values(e).flat()[0] : (err.response?.data?.message || 'সেভ করা যায়নি'));
  } finally {
    saving.value = false;
  }
}

async function remove(r) {
  if (!confirm(`“${r.name}” রোলটি মুছে ফেলবেন? যাদের এই রোল আছে তাদের থেকে সরে যাবে।`)) return;
  try {
    await api.delete(`/admin/roles/${r.id}`);
    toast.success('রোল মুছে ফেলা হয়েছে');
    load();
  } catch (err) {
    toast.error(err.response?.data?.message || 'মুছে ফেলা যায়নি');
  }
}

onMounted(load);
useAdminDeepLink({ onNew: openCreate });
</script>
