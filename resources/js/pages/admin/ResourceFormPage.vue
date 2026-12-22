<template>
  <div></div>
</template>

<script setup>
/** Old create/edit URLs: editing happens in the list page's side panel now. */
import { useRoute, useRouter } from 'vue-router';

const route = useRoute();
const router = useRouter();
const id = route.params.id;
router.replace({ path: `/admin/resources/${route.params.resource}`, query: id ? { edit: id } : { new: 1 } });
</script>
