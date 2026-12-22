<template>
  <Teleport to="body">
    <div v-if="open" class="fixed inset-0 z-50 flex flex-col bg-admin-bg" role="dialog" aria-modal="true">
      <!-- Top bar -->
      <header class="flex items-center gap-3 h-14 px-4 border-b border-admin-border bg-white shrink-0">
        <button type="button" class="adm-btn adm-btn-ghost px-2" title="ফিরে যান (Esc)" @click="close"><ArrowLeft :size="18" /></button>
        <div class="min-w-0">
          <p class="text-[11.5px] text-admin-muted leading-tight">{{ kind }}</p>
          <p class="text-[14px] font-semibold text-admin-text truncate leading-tight">{{ title || 'শিরোনাম ছাড়া' }}</p>
        </div>
        <span v-if="dirty" class="adm-chip bg-amber-50 text-amber-800">সেভ হয়নি</span>
        <div class="ml-auto flex items-center gap-2">
          <div class="hidden sm:flex rounded-lg border border-admin-border p-0.5 text-[12.5px] font-semibold">
            <button type="button" :class="['px-3 py-1 rounded-md', mode === 'edit' ? 'bg-admin-sidebar text-white' : 'text-admin-muted']" @click="mode = 'edit'">এডিট</button>
            <button type="button" :class="['px-3 py-1 rounded-md', mode === 'split' ? 'bg-admin-sidebar text-white' : 'text-admin-muted']" @click="mode = 'split'">এডিট + প্রিভিউ</button>
            <button type="button" :class="['px-3 py-1 rounded-md', mode === 'preview' ? 'bg-admin-sidebar text-white' : 'text-admin-muted']" @click="mode = 'preview'">প্রিভিউ</button>
          </div>
          <button v-if="revisionKey" type="button" class="adm-btn" title="আগের ভার্সন দেখুন ও ফেরান" @click="historyOpen = true"><History :size="15" /> <span class="hidden md:inline">ভার্সন</span></button>
          <a v-if="viewUrl" :href="viewUrl" target="_blank" rel="noopener" class="adm-btn"><ExternalLink :size="15" /> সাইটে দেখুন</a>
          <button type="button" class="adm-btn adm-btn-primary" :disabled="saving" @click="$emit('save')">{{ saving ? 'সেভ হচ্ছে…' : 'সেভ করুন' }}</button>
        </div>
      </header>

      <div class="flex-1 min-h-0 flex">
        <!-- Editor -->
        <main v-show="mode !== 'preview'" :class="['min-h-0 overflow-y-auto', mode === 'split' ? 'w-1/2 border-r border-admin-border' : 'flex-1']">
          <div :class="['mx-auto px-4 py-6 space-y-4', mode === 'split' ? 'max-w-2xl' : 'max-w-3xl']">
            <slot name="top" />
            <BlockEditor :model-value="blocks" @update:model-value="$emit('update:blocks', $event)" />
          </div>
        </main>

        <!-- Preview: the storefront renderer, so it looks exactly like the site -->
        <section v-show="mode !== 'edit'" :class="['min-h-0 overflow-y-auto bg-[#F7F5F0]', mode === 'split' ? 'w-1/2' : 'flex-1']" aria-label="প্রিভিউ">
          <div class="max-w-3xl mx-auto px-6 py-10">
            <slot name="preview-head" />
            <ContentBlocks :blocks="previewBlocks" />
            <p v-if="!previewBlocks.length" class="text-center text-sm text-[#A89B8A] py-16">ব্লক যোগ করলে এখানে সাইটের মতো দেখাবে।</p>
          </div>
        </section>

        <!-- Settings -->
        <aside v-if="$slots.sidebar && mode !== 'preview'" class="hidden lg:block w-80 shrink-0 min-h-0 overflow-y-auto border-l border-admin-border bg-white">
          <div class="p-4 space-y-5"><slot name="sidebar" /></div>
        </aside>
      </div>
    </div>
  </Teleport>
  <RevisionsPanel v-if="revisionKey" :open="historyOpen" :revision-key="revisionKey" :title="`${kind}: ${title || ''}`" @close="historyOpen = false" @restored="$emit('restored')" />
</template>

<script setup>
/** Full-screen editor used by CMS pages and blog posts: blocks on the left, live preview, settings on the right. */
import { ref, computed, watch, onBeforeUnmount } from 'vue';
import { ArrowLeft, ExternalLink, History } from 'lucide-vue-next';
import BlockEditor from './BlockEditor.vue';
import RevisionsPanel from './ui/RevisionsPanel.vue';
import ContentBlocks from '../content/ContentBlocks.vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  kind: { type: String, default: '' },
  title: { type: String, default: '' },
  blocks: { type: Array, default: () => [] },
  dirty: { type: Boolean, default: false },
  saving: { type: Boolean, default: false },
  viewUrl: { type: String, default: '' },
  revisionKey: { type: String, default: '' }, // page:{id} / blog:{id}; empty for a new, unsaved item
});
const emit = defineEmits(['update:blocks', 'save', 'close', 'restored']);
const historyOpen = ref(false);

const mode = ref(window.innerWidth >= 1280 ? 'split' : 'edit');

// The preview shows what the server will store: YouTube links reduced to the id, list items trimmed.
const ytId = (v = '') => (/^[A-Za-z0-9_-]{11}$/.test(v) ? v : (String(v).match(/(?:v=|youtu\.be\/|embed\/|shorts\/)([A-Za-z0-9_-]{11})/) || [])[1]);
const previewBlocks = computed(() => props.blocks.map((b) => {
  if (b.type === 'video') return { ...b, youtube: ytId(b.youtube) };
  if (b.type === 'list') return { ...b, items: (b.items || []).filter((x) => x.trim()) };
  return b;
}));

function close() {
  if (props.dirty && !confirm('সেভ না করা পরিবর্তন আছে। সেভ না করেই বের হবেন?')) return;
  emit('close');
}

const onKey = (e) => {
  if (!props.open) return;
  if (e.key === 'Escape' && !document.querySelector('[role="dialog"] [role="dialog"]')) close();
  if ((e.ctrlKey || e.metaKey) && e.key === 's') {
    e.preventDefault();
    emit('save');
  }
};
const onBeforeUnload = (e) => {
  if (props.open && props.dirty) {
    e.preventDefault();
    e.returnValue = '';
  }
};
watch(() => props.open, (o) => {
  document.body.style.overflow = o ? 'hidden' : '';
  if (o) {
    window.addEventListener('keydown', onKey);
    window.addEventListener('beforeunload', onBeforeUnload);
  } else {
    window.removeEventListener('keydown', onKey);
    window.removeEventListener('beforeunload', onBeforeUnload);
  }
}, { immediate: true });
onBeforeUnmount(() => {
  document.body.style.overflow = '';
  window.removeEventListener('keydown', onKey);
  window.removeEventListener('beforeunload', onBeforeUnload);
});
</script>
