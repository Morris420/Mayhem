<script setup>
import { computed, ref } from 'vue'

// Weigh-ins as dots, the smoothed trend as a line, the goal as a dashed line.
const props = defineProps({
  points: { type: Array, required: true }, // [{ date, weight, trend }], oldest first
  goal: { type: Number, default: null },
  days: { type: Number, default: 90 },
})

const W = 600
const H = 200
const PAD = { l: 34, r: 8, t: 10, b: 20 }
const hover = ref(null)

const shown = computed(() => {
  if (!props.points.length) return []
  const last = new Date(props.points.at(-1).date + 'T00:00:00')
  const from = new Date(last)
  from.setDate(from.getDate() - props.days)
  return props.points.filter((p) => new Date(p.date + 'T00:00:00') >= from)
})

const scale = computed(() => {
  const list = shown.value
  if (!list.length) return null
  const t0 = new Date(list[0].date + 'T00:00:00').getTime()
  const t1 = Math.max(t0 + 86400000, new Date(list.at(-1).date + 'T00:00:00').getTime())
  const vals = list.flatMap((p) => [p.weight, p.trend])
  if (props.goal) vals.push(props.goal)
  let lo = Math.min(...vals)
  let hi = Math.max(...vals)
  const pad = Math.max(0.5, (hi - lo) * 0.12)
  lo = Math.floor(lo - pad)
  hi = Math.ceil(hi + pad)
  const x = (d) =>
    PAD.l + ((new Date(d + 'T00:00:00').getTime() - t0) / (t1 - t0)) * (W - PAD.l - PAD.r)
  const y = (v) => PAD.t + (1 - (v - lo) / (hi - lo)) * (H - PAD.t - PAD.b)
  const step = Math.max(1, Math.ceil((hi - lo) / 4))
  const ticks = []
  for (let v = lo; v <= hi; v += step) ticks.push(v)
  return { x, y, lo, hi, ticks }
})

const trendPath = computed(() => {
  const s = scale.value
  if (!s) return ''
  return shown.value
    .map((p, i) => `${i ? 'L' : 'M'}${s.x(p.date).toFixed(1)},${s.y(p.trend).toFixed(1)}`)
    .join(' ')
})
const fmt = (d) =>
  new Date(d + 'T00:00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short' })
</script>

<template>
  <div class="relative">
    <svg
      v-if="scale"
      :viewBox="`0 0 ${W} ${H}`"
      class="h-auto w-full"
      role="img"
      :aria-label="`Weight over the last ${days} days`"
      @mouseleave="hover = null"
    >
      <g class="text-slate-700">
        <line
          v-for="t in scale.ticks"
          :key="t"
          :x1="PAD.l"
          :x2="W - PAD.r"
          :y1="scale.y(t)"
          :y2="scale.y(t)"
          stroke="currentColor"
          stroke-width="0.5"
        />
      </g>
      <text
        v-for="t in scale.ticks"
        :key="'l' + t"
        :x="PAD.l - 6"
        :y="scale.y(t) + 3"
        text-anchor="end"
        class="fill-slate-500 text-[10px]"
      >
        {{ t }}
      </text>
      <text :x="PAD.l" :y="H - 4" class="fill-slate-500 text-[10px]">{{ fmt(shown[0].date) }}</text>
      <text :x="W - PAD.r" :y="H - 4" text-anchor="end" class="fill-slate-500 text-[10px]">
        {{ fmt(shown.at(-1).date) }}
      </text>
      <template v-if="goal && goal >= scale.lo && goal <= scale.hi">
        <line
          :x1="PAD.l"
          :x2="W - PAD.r"
          :y1="scale.y(goal)"
          :y2="scale.y(goal)"
          stroke="#34d399"
          stroke-width="1"
          stroke-dasharray="5 4"
        />
        <text
          :x="W - PAD.r"
          :y="scale.y(goal) - 4"
          text-anchor="end"
          class="fill-emerald-300 text-[10px]"
        >
          goal {{ goal }}
        </text>
      </template>
      <path
        :d="trendPath"
        fill="none"
        stroke="#22d3ee"
        stroke-width="2.5"
        stroke-linejoin="round"
        stroke-linecap="round"
      />
      <circle
        v-for="p in shown"
        :key="p.date"
        :cx="scale.x(p.date)"
        :cy="scale.y(p.weight)"
        :r="hover?.date === p.date ? 4.5 : 3"
        class="cursor-pointer fill-slate-950"
        stroke="#a78bfa"
        stroke-width="1.5"
        @mouseenter="hover = p"
        @click="hover = p"
      />
    </svg>
    <div
      v-if="hover"
      class="pointer-events-none absolute top-1 right-2 rounded-md border border-slate-700 bg-slate-900/95 px-2 py-1 text-xs text-slate-200"
    >
      {{ fmt(hover.date) }} · <strong>{{ hover.weight }} kg</strong>
      <span class="text-cyan-300">(trend {{ hover.trend }})</span>
    </div>
  </div>
</template>
