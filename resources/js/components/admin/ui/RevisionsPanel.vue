<template>
  <SidePanel :open="open" :title="title" kicker="ভার্সন হিস্টরি" @close="$emit('close')">
    <p class="text-[12.5px] text-admin-muted mb-4">{{ help }}</p>
    <div v-if="loading" class="space-y-2"><div v-for="n in 5" :key="n" class="h-14 rounded-lg bg-admin-bg animate-pulse"></div></div>
    <p v-else-if="!items.length" class="text-[13px] text-admin-muted py-8 text-center">এখনো কোনো আগের ভার্সন নেই। প্রথমবার {{ draftFlow ? 'প্রকাশ' : 'সেভ' }} করলে এখানে জমা হবে।</p>
    <ol v-else class="relative border-l border-admin-border ml-2 space-y-1">
      <li v-for="(r, i) in items" :key="r.id" class="pl-5 relative">
        <span :class="['absolute -left-[5px] top-4 w-2.5 h-2.5 rounded-full', i === 0 ? 'bg-admin-accent' : 'bg-admin-border']"></span>
        <div class="flex items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-admin-bg">
          <div class="min-w-0 flex-1">
            <p class="text-[13px] font-semibold text-admin-text">{{ when(r.created_at) }} <span v-if="i === 0" class="adm-chip bg-emerald-50 text-emerald-700 ml-1">এখনকার</span></p>
            <p class="text-[12px] text-admin-muted truncate">{{ r.label || 'সেভ' }}{{ r.user ? ` · ${r.user.name}` : '' }}</p>
          </div>
          <button v-if="i > 0" type="button" class="adm-btn !py-1.5 shrink-0" :disabled="restoring === r.id" @click="restore(r)">
            <RotateCcw :size="14" /> {{ restoring === r.id ? 'ফেরানো হচ্ছে…' : 'এটায় ফেরান' }}
          </button>
        </div>
      </li>
    </ol>
  </SidePanel>
</template>

<script setup>
/**
 * Earlier versions of one piece of content (homepage, site customize, a page,
 * a blog post) with one-click restore.
 */
import { ref, watch } from 'vue';
import { RotateCcw } from 'lucide-vue-next';
import SidePanel from './SidePanel.vue';
import api from '../../../api';
import { useToastStore } from '../../../stores/toast';

const props = defineProps({
  open: { type: Boolean, default: false },
  revisionKey: { type: String, required: true }, // homepage | appearance | page:{id} | blog:{id}
  title: { type: String, default: 'আগের ভার্সন' },
  draftFlow: { type: Boolean, default: false },   // restore lands in the draft (homepage, site customize)
});
const emit = defineEmits(['close', 'restored']);
const toast = useToastStore();

const items = ref([]);
const loading = ref(false);
const restoring = ref(null);
const help = props.draftFlow
  ? 'প্রতিবার “প্রকাশ করুন” চাপলে একটা ভার্সন জমা থাকে (শেষ ৩০টা)। ফেরালে সেটা আগে ড্রাফটে আসে — প্রিভিউ দেখে তারপর প্রকাশ করুন।'
  : 'প্রতিবার সেভ করলে একটা ভার্সন জমা থাকে (শেষ ৩০টা)। ফেরালে সাথে সাথে সেই লেখাটা ফিরে আসে, আর এখনকারটাও তালিকায় থেকে যায়।';

const when = (iso) => new Date(iso).toLocaleString('bn-BD', { day: 'numeric', month: 'short', year: 'numeric', hour: 'numeric', minute: '2-digit' });

const load = async () => {
  loading.value = true;
  try {
    const res = await api.get('/admin/revisions', { params: { key: props.revisionKey } });
    items.value = res.data.data || [];
  } catch {
    toast.error('ভার্সন লোড হয়নি');
  } finally {
    loading.value = false;
  }
};

const restore = async (r) => {
  if (!confirm(`${when(r.created_at)}-এর ভার্সনে ফেরাবেন?`)) return;
  restoring.value = r.id;
  try {
    const res = await api.post(`/admin/revisions/${r.id}/restore`);
    toast.success(res.data.message || 'ফেরানো হয়েছে');
    emit('restored');
    emit('close');
  } catch (e) {
    toast.error(e.response?.data?.message || 'ফেরানো যায়নি');
  } finally {
    restoring.value = null;
  }
};

watch(() => props.open, (o) => { if (o) load(); });
</script>
