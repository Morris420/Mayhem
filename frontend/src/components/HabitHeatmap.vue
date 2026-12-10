<script setup>
import { computed } from 'vue'

// A GitHub-style grid of days: columns are weeks (Monday on top), brighter = closer to the target.
const props = defineProps({
  days: { type: Array, required: true }, // [{ date, count, scheduled }], oldest first
  target: { type: Number, default: 1 },
  color: { type: String, default: '#22d3ee' },
  weeks: { type: Number, default: 26 },
})

const cells = computed(() => {
  const list = props.days.slice(-props.weeks * 7)
  if (!list.length) return []
  // Pad the front so the first column starts on a Monday.
  const first = new Date(list[0].date + 'T00:00:00')
  const pad = (first.getDay() + 6) % 7
  return [...Array(pad).fill(null), ...list]
})
const columns = computed(() => {
  const out = []
  for (let i = 0; i < cells.value.length; i += 7) out.push(cells.value.slice(i, i + 7))
  return out
})

function style(c) {
  if (!c) return { background: 'transparent' }
  if (c.count <= 0) return { background: c.scheduled ? 'rgb(30 41 59)' : 'rgb(15 23 42)' }
  const k = Math.min(1, c.count / props.target)
  return { background: props.color, opacity: 0.3 + 0.7 * k }
}
const label = (c) =>
  c
    ? `${c.date}: ${c.count}${props.target > 1 ? ' / ' + props.target : c.count ? ' done' : ''}`
    : ''
</script>

<template>
  <div
    class="flex justify-end gap-[3px] overflow-hidden"
    role="img"
    :aria-label="`Last ${weeks} weeks`"
  >
    <div v-for="(col, i) in columns" :key="i" class="flex flex-col gap-[3px]">
      <div
        v-for="(c, j) in col"
        :key="j"
        class="h-2.5 w-2.5 rounded-[2px]"
        :style="style(c)"
        :title="label(c)"
      ></div>
    </div>
  </div>
</template>
