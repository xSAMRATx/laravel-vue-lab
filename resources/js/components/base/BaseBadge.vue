<!--
  components/base/BaseBadge.vue — a small coloured pill (level 36).
    <BaseBadge tone="sky">pkg</BaseBadge>
  The colours live in app.css (.badge-brand, .badge-sky…), each with its own dark: version.
-->
<script setup>
const { tone = 'slate' } = defineProps({
    tone: { type: String, validator: (v) => ['brand', 'sky', 'amber', 'red', 'slate'].includes(v) },
});
</script>

<template>
    <span class="badge" :class="`badge-${tone}`"><slot /></span>
</template>
