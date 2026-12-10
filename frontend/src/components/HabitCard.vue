<script setup>
import { computed, ref } from 'vue'
import AppIcon from './AppIcon.vue'
import HabitHeatmap from './HabitHeatmap.vue'
import { habitColor, targetText } from '@/lib/habits'
import { WEEKDAYS } from '@/lib/tiers'

// One habit: tap to check in (or + / − for counted habits), the last week to catch up on, and on
// open the half-year heatmap, streaks and the edit / archive buttons.
const props = defineProps({
  habit: { type: Object, required: true },
  busy: Boolean,
  backfillDays: { type: Number, default: 7 },
})
const emit = defineEmits(['check', 'edit', 'archive', 'delete'])
const open = ref(false)

const c = computed(() => habitColor(props.habit.color))
const counted = computed(() => props.habit.target > 1)
const pct = computed(() =>
  Math.min(100, Math.round((100 * props.habit.today.count) / props.habit.target)),
)
const notToday = computed(() => !props.habit.today.scheduled)

// The last 7 days (oldest first, today last), for catching up.
const week = computed(() =>
  props.habit.heatmap.slice(-props.backfillDays).map((d) => ({
    ...d,
    done: d.count >= props.habit.target,
    letter: WEEKDAYS[(new Date(d.date + 'T00:00:00').getDay() + 6) % 7].short[0],
    created: !props.habit.created || d.date >= props.habit.created,
  })),
)

function tap() {
  if (counted.value) emit('check', { count: props.habit.today.count + 1 })
  else emit('check', { count: props.habit.today.done ? 0 : 1 })
}
function toggleDay(d) {
  if (!d.created) return
  emit('check', { date: d.date, count: d.done ? 0 : props.habit.target })
}
const days = computed(() =>
  props.habit.weekdays?.length
    ? props.habit.weekdays.map((n) => WEEKDAYS[n - 1].short).join(' · ')
    : 'Every day',
)
</script>

<template>
  <article
    class="rounded-xl border bg-slate-900/50 transition-colors"
    :class="habit.today.done ? c.ring : 'border-slate-800'"
    :data-testid="`habit-${habit.id}`"
  >
    <div class="flex items-center gap-3 p-3.5">
      <button
        v-if="!counted"
        type="button"
        :disabled="busy"
        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border-2 transition-all disabled:opacity-60"
        :class="
          habit.today.done
            ? [c.solid, 'border-transparent text-slate-950']
            : [c.ring, c.text, 'hover:scale-105']
        "
        :aria-label="habit.today.done ? `Undo ${habit.name}` : `Done: ${habit.name}`"
        :aria-pressed="habit.today.done"
        data-testid="habit-tap"
        @click="tap"
      >
        <AppIcon :name="habit.today.done ? 'check' : habit.icon" class="h-5 w-5" />
      </button>
      <div
        v-else
        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full"
        :class="[c.soft, c.text]"
      >
        <AppIcon :name="habit.icon" class="h-5 w-5" />
      </div>

      <button
        type="button"
        class="min-w-0 flex-1 text-left"
        :aria-expanded="open"
        @click="open = !open"
      >
        <div class="flex items-center gap-2">
          <span
            class="truncate text-sm font-semibold"
            :class="habit.today.done ? 'text-white' : 'text-slate-100'"
            >{{ habit.name }}</span
          >
          <span
            v-if="notToday"
            class="shrink-0 rounded bg-slate-800 px-1.5 text-[10px] text-slate-400"
            >rest day</span
          >
        </div>
        <div class="mt-0.5 flex items-center gap-3 text-xs text-slate-400">
          <span class="flex items-center gap-1" :class="habit.streak ? 'text-orange-300' : ''">
            <AppIcon name="flame" class="h-3.5 w-3.5" />{{ habit.streak }} day{{
              habit.streak === 1 ? '' : 's'
            }}
          </span>
          <span v-if="targetText(habit)">{{ habit.today.count }} / {{ targetText(habit) }}</span>
          <span v-if="habit.rate_30 !== null" class="hidden sm:inline"
            >{{ habit.rate_30 }}% last 30 days</span
          >
        </div>
        <div v-if="counted" class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-800">
          <div
            class="h-full rounded-full transition-all duration-300"
            :class="c.solid"
            :style="{ width: pct + '%' }"
          ></div>
        </div>
      </button>

      <div v-if="counted" class="flex shrink-0 items-center gap-1">
        <button
          type="button"
          :disabled="busy || habit.today.count === 0"
          class="rounded-lg border border-slate-700 p-2 text-slate-300 hover:border-slate-500 disabled:opacity-40"
          :aria-label="`One less: ${habit.name}`"
          @click="emit('check', { count: habit.today.count - 1 })"
        >
          <AppIcon name="minus" class="h-4 w-4" />
        </button>
        <button
          type="button"
          :disabled="busy"
          class="rounded-lg border p-2 disabled:opacity-40"
          :class="[c.ring, c.text]"
          :aria-label="`One more: ${habit.name}`"
          data-testid="habit-plus"
          @click="tap"
        >
          <AppIcon name="plus" class="h-4 w-4" />
        </button>
      </div>
    </div>

    <div v-if="open" class="space-y-4 border-t border-slate-800 px-3.5 pt-3 pb-4">
      <div>
        <p class="mb-1.5 text-[11px] tracking-wide text-slate-500 uppercase">
          Last {{ backfillDays }} days · tap to fix a day
        </p>
        <div class="flex gap-1.5">
          <button
            v-for="d in week"
            :key="d.date"
            type="button"
            :disabled="busy || !d.created"
            class="flex h-9 flex-1 flex-col items-center justify-center rounded-md border text-[10px] font-medium transition-colors disabled:opacity-30"
            :class="
              d.done
                ? [c.solid, 'border-transparent text-slate-950']
                : d.count
                  ? [c.soft, c.ring, c.text]
                  : d.scheduled
                    ? 'border-slate-700 text-slate-400'
                    : 'border-slate-800 text-slate-600'
            "
            :aria-label="`${d.date}: ${d.done ? 'done' : 'not done'}`"
            @click="toggleDay(d)"
          >
            <span>{{ d.letter }}</span>
            <span v-if="counted && d.count" class="tabular-nums">{{ d.count }}</span>
          </button>
        </div>
      </div>

      <div>
        <p class="mb-1.5 text-[11px] tracking-wide text-slate-500 uppercase">Half a year</p>
        <HabitHeatmap :days="habit.heatmap" :target="habit.target" :color="c.hex" />
      </div>

      <dl class="grid grid-cols-3 gap-2 text-center">
        <div class="rounded-lg bg-slate-800/60 py-2">
          <dt class="text-[10px] text-slate-500 uppercase">Best streak</dt>
          <dd class="text-sm font-semibold text-slate-100">{{ habit.best_streak }}</dd>
        </div>
        <div class="rounded-lg bg-slate-800/60 py-2">
          <dt class="text-[10px] text-slate-500 uppercase">Last 30 days</dt>
          <dd class="text-sm font-semibold text-slate-100">
            {{ habit.rate_30 ?? '–' }}{{ habit.rate_30 !== null ? '%' : '' }}
          </dd>
        </div>
        <div class="rounded-lg bg-slate-800/60 py-2">
          <dt class="text-[10px] text-slate-500 uppercase">Total</dt>
          <dd class="text-sm font-semibold text-slate-100">{{ habit.total }}</dd>
        </div>
      </dl>

      <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
        <span
          >{{ days }}<template v-if="habit.skill"> · trains {{ habit.skill.name }}</template></span
        >
        <span class="flex gap-1">
          <button
            type="button"
            class="rounded-md px-2 py-1 hover:bg-slate-800 hover:text-white"
            @click="emit('edit')"
          >
            <AppIcon name="pencil" class="mr-1 inline h-3.5 w-3.5" />Edit
          </button>
          <button
            type="button"
            class="rounded-md px-2 py-1 hover:bg-slate-800 hover:text-white"
            @click="emit('archive')"
          >
            <AppIcon name="archive" class="mr-1 inline h-3.5 w-3.5" />{{
              habit.archived ? 'Restore' : 'Archive'
            }}
          </button>
          <button
            type="button"
            class="rounded-md px-2 py-1 text-red-300/80 hover:bg-red-500/10 hover:text-red-200"
            @click="emit('delete')"
          >
            <AppIcon name="trash" class="mr-1 inline h-3.5 w-3.5" />Delete
          </button>
        </span>
      </div>
    </div>
  </article>
</template>
