<template>
  <header class="flex flex-col gap-4 pb-5 border-b border-admin-border sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
      <h2 class="text-xl font-bold tracking-tight text-admin-text">{{ title }}</h2>
      <p v-if="subtitle" class="mt-1 text-[13px] leading-relaxed text-admin-muted max-w-3xl">{{ subtitle }}</p>
    </div>
    <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2 shrink-0">
      <slot name="actions" />
    </div>
  </header>
</template>

<script setup>
/** Same title / help text / action buttons layout on every admin page. */
defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
});
</script>
