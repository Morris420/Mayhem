<script setup>
import { computed, ref, watch } from 'vue'
import { assetUrl } from '@/lib/api'

// Round profile picture, or your initials when there is none (or it fails to load).
// Size and font size come from the class you pass, e.g. class="h-8 w-8 text-xs".
const props = defineProps({ user: { type: Object, default: null } })

const failed = ref(false)
const src = computed(() => (failed.value ? null : assetUrl(props.user?.avatar_url)))
watch(() => props.user?.avatar_url, () => (failed.value = false))

const initials = computed(() => {
  const name = props.user?.username ?? '?'
  const parts = name.split(/[-_.\s]+/).filter(Boolean)
  return ((parts[0]?.[0] ?? '?') + (parts[1]?.[0] ?? '')).toUpperCase()
})
</script>

<template>
  <span class="relative inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full border border-cyan-500/40 bg-cyan-500/10 font-bold text-cyan-200">
    <img v-if="src" :src="src" alt="" class="h-full w-full object-cover" @error="failed = true" />
    <span v-else aria-hidden="true">{{ initials }}</span>
  </span>
</template>
