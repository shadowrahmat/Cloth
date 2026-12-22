<template>
  <Teleport to="body">
    <div v-if="open" class="fixed inset-0 z-[60] flex justify-end">
      <div class="sp-backdrop absolute inset-0 bg-black/30" aria-hidden="true" @click="$emit('close')"></div>
      <section class="sp-panel relative h-full w-full sm:w-[min(560px,94vw)] bg-white shadow-2xl flex flex-col" :class="widthClass" role="dialog" aria-modal="true" :aria-label="title">
        <header class="flex items-center gap-3 h-14 px-4 border-b border-admin-border shrink-0">
          <button type="button" class="adm-btn adm-btn-ghost px-2 -ml-1" title="বন্ধ করুন (Esc)" @click="$emit('close')"><X :size="18" /></button>
          <div class="min-w-0 flex-1">
            <p v-if="kicker" class="text-[11px] text-admin-muted leading-none">{{ kicker }}</p>
            <h3 class="text-[15px] font-semibold text-admin-text truncate" :class="kicker ? 'mt-1' : ''">{{ title }}</h3>
          </div>
          <slot name="head-actions" />
        </header>
        <div class="flex-1 min-h-0 overflow-y-auto p-5"><slot /></div>
        <footer v-if="$slots.footer" class="flex items-center justify-end gap-2 px-5 py-3 border-t border-admin-border bg-admin-bg shrink-0">
          <slot name="footer" />
        </footer>
      </section>
    </div>
  </Teleport>
</template>

<script setup>
/** Right-hand slide-in panel for editing a record without leaving the list. */
import { computed, watch, onBeforeUnmount } from 'vue';
import { X } from 'lucide-vue-next';

const props = defineProps({
  open: { type: Boolean, default: false },
  title: { type: String, default: '' },
  kicker: { type: String, default: '' },
  wide: { type: Boolean, default: false },
});
const emit = defineEmits(['close']);

const widthClass = computed(() => (props.wide ? 'sm:w-[min(760px,94vw)]' : ''));
const onKey = (e) => {
  // a modal opened from inside the panel (media library) handles its own Escape
  if (e.key === 'Escape' && !document.querySelector('.fixed.inset-0.z-\\[70\\], .fixed.inset-0.z-50')) emit('close');
};
watch(() => props.open, (o) => {
  if (o) window.addEventListener('keydown', onKey);
  else window.removeEventListener('keydown', onKey);
}, { immediate: true });
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>

<style scoped>
.sp-panel { animation: sp-in 0.28s cubic-bezier(0.22, 1, 0.36, 1); }
.sp-backdrop { animation: sp-fade 0.2s ease; }
@keyframes sp-in { from { transform: translateX(40px); opacity: 0; } to { transform: none; opacity: 1; } }
@keyframes sp-fade { from { opacity: 0; } to { opacity: 1; } }
@media (prefers-reduced-motion: reduce) { .sp-panel, .sp-backdrop { animation: none; } }
</style>
