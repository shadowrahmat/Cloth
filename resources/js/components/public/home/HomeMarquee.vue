<template>
  <div v-if="items.length" class="hmq" aria-hidden="true">
    <div class="hmq-track">
      <div v-for="copy in 2" :key="copy" class="hmq-set">
        <template v-for="(t, i) in loop" :key="`${copy}-${i}`">
          <span class="hmq-item">{{ t }}</span>
          <svg class="hmq-star" viewBox="0 0 24 24" width="14" height="14"><path d="M12 0c.6 6.2 5.8 11.4 12 12-6.2.6-11.4 5.8-12 12-.6-6.2-5.8-11.4-12-12C6.2 11.4 11.4 6.2 12 0Z" fill="currentColor" /></svg>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({ content: { type: Object, default: () => ({}) } });
const items = computed(() => (props.content.items || []).map((t) => String(t || '').trim()).filter(Boolean));
// repeat short lists so one set is always wider than the screen
const loop = computed(() => {
  const out = [];
  while (items.value.length && out.length < 8) out.push(...items.value);
  return out;
});
</script>

<style scoped>
.hmq { margin-top: 40px; height: 68px; background: var(--hm-dark); color: var(--hm-cream); overflow: hidden; display: flex; align-items: center; }
.hmq-track { display: flex; width: max-content; animation: hmq-move 40s linear infinite; }
.hmq:hover .hmq-track { animation-play-state: paused; }
.hmq-set { display: flex; align-items: center; flex-shrink: 0; }
.hmq-item { font-size: 20px; font-weight: 500; white-space: nowrap; padding: 0 28px; }
.hmq-star { flex-shrink: 0; opacity: .7; }
@keyframes hmq-move { to { transform: translate3d(-50%, 0, 0); } }
@media (max-width: 640px) {
  .hmq { margin-top: 32px; height: 52px; }
  .hmq-item { font-size: 16px; padding: 0 20px; }
  .hmq-track { animation-duration: 32s; }
}
</style>
