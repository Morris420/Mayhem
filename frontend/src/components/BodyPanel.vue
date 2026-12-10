<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import AppIcon from './AppIcon.vue'
import WeightChart from './WeightChart.vue'
import { useBodyStore } from '@/stores/body'
import { useToastStore } from '@/stores/toasts'
import { describeError } from '@/lib/api'
import { isoDate } from '@/lib/habits'

// Body tab of the Gym page: log weight and measurements, see the trend and the way to the goal.
const body = useBodyStore()
const toasts = useToastStore()
const loadError = ref('')
const saving = ref(false)
const showMore = ref(false)
const range = ref(90)
const editingGoal = ref(false)
const goalInput = ref('')

const MEASURES = [
  { key: 'body_fat', label: 'Body fat', unit: '%' },
  { key: 'waist', label: 'Waist', unit: 'cm' },
  { key: 'chest', label: 'Chest', unit: 'cm' },
  { key: 'arms', label: 'Arms', unit: 'cm' },
  { key: 'hips', label: 'Hips', unit: 'cm' },
]
const today = isoDate(new Date())
const form = reactive({
  date: today,
  weight: '',
  body_fat: '',
  waist: '',
  chest: '',
  arms: '',
  hips: '',
})

async function load() {
  loadError.value = ''
  try {
    await body.load()
  } catch (e) {
    loadError.value = describeError(e)
  }
}
onMounted(load)

const d = computed(() => body.data)
const goal = computed(() => d.value?.goal_weight ?? null)
const toGoal = computed(() =>
  goal.value && d.value?.trend.now != null ? +(d.value.trend.now - goal.value).toFixed(1) : null,
)
const signed = (v) => (v == null ? '–' : `${v > 0 ? '+' : ''}${v.toFixed(1)}`)
// Moving towards the goal is good; without a goal no colour judgement.
function tone(change) {
  if (change == null || !goal.value || d.value.trend.now == null || Math.abs(change) < 0.05)
    return 'text-slate-200'
  const wantDown = d.value.trend.now > goal.value
  return change < 0 === wantDown ? 'text-emerald-300' : 'text-amber-300'
}

async function submit() {
  const values = {}
  for (const k of ['weight', ...MEASURES.map((m) => m.key)])
    if (form[k] !== '' && form[k] != null) values[k] = Number(form[k])
  if (!Object.keys(values).length) return
  saving.value = true
  try {
    await body.log(form.date, values)
    for (const k of Object.keys(values)) form[k] = ''
    toasts.push({
      title: 'Logged',
      message: values.weight
        ? `${values.weight} kg on ${form.date === today ? 'today' : form.date}`
        : 'Measurements saved',
      kind: 'success',
      icon: 'scale',
    })
  } catch (e) {
    toasts.push({ title: 'Could not save', message: describeError(e), kind: 'info', icon: 'alert' })
  } finally {
    saving.value = false
  }
}
async function saveGoal() {
  try {
    await body.setGoal(goalInput.value === '' ? null : Number(goalInput.value))
    editingGoal.value = false
  } catch (e) {
    toasts.push({
      title: 'Could not save goal',
      message: describeError(e),
      kind: 'info',
      icon: 'alert',
    })
  }
}
async function remove(date) {
  if (!window.confirm(`Delete the entry for ${date}?`)) return
  try {
    await body.remove(date)
  } catch (e) {
    toasts.push({
      title: 'Could not delete',
      message: describeError(e),
      kind: 'info',
      icon: 'alert',
    })
  }
}
const fmt = (date) =>
  new Date(date + 'T00:00:00').toLocaleDateString(undefined, {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
  })
const extra = (l) =>
  MEASURES.filter((m) => l[m.key] != null)
    .map((m) => `${m.label} ${l[m.key]}${m.unit}`)
    .join(' · ')
</script>

<template>
  <div
    v-if="loadError"
    class="rounded-xl border border-red-500/40 bg-red-500/10 p-6 text-center text-sm text-red-300"
  >
    {{ loadError }} <button type="button" class="ml-3 underline" @click="load">Retry</button>
  </div>
  <div
    v-else-if="!d"
    class="animate-pulse rounded-xl border border-slate-800 bg-slate-900/50 p-10 text-center text-sm text-slate-500"
  >
    Loading…
  </div>

  <div v-else class="grid grid-cols-1 gap-5 lg:grid-cols-12">
    <div class="space-y-5 lg:col-span-8">
      <!-- stats -->
      <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-xl border border-slate-800 bg-slate-900/50 p-3">
          <dt class="text-[11px] text-slate-500 uppercase">Trend weight</dt>
          <dd class="mt-0.5 text-xl font-bold text-white">
            {{ d.trend.now ?? '–'
            }}<span class="ml-0.5 text-xs font-normal text-slate-400">kg</span>
          </dd>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900/50 p-3">
          <dt class="text-[11px] text-slate-500 uppercase">7 days</dt>
          <dd class="mt-0.5 text-xl font-bold" :class="tone(d.trend.week)">
            {{ signed(d.trend.week) }}
          </dd>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900/50 p-3">
          <dt class="text-[11px] text-slate-500 uppercase">30 days</dt>
          <dd class="mt-0.5 text-xl font-bold" :class="tone(d.trend.month)">
            {{ signed(d.trend.month) }}
          </dd>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900/50 p-3">
          <dt class="flex items-center justify-between text-[11px] text-slate-500 uppercase">
            Goal
            <button
              type="button"
              class="text-slate-400 hover:text-white"
              aria-label="Edit goal weight"
              @click="((editingGoal = !editingGoal), (goalInput = goal ?? ''))"
            >
              <AppIcon name="pencil" class="h-3.5 w-3.5" />
            </button>
          </dt>
          <dd v-if="editingGoal" class="mt-1 flex gap-1">
            <input
              v-model="goalInput"
              type="number"
              step="0.1"
              min="20"
              max="400"
              placeholder="kg"
              class="w-full min-w-0 rounded-md border border-slate-700 bg-slate-900 px-2 py-1 text-sm text-slate-100"
              aria-label="Goal weight"
              @keyup.enter="saveGoal"
            />
            <button
              type="button"
              class="rounded-md bg-emerald-500 px-2 text-xs font-semibold text-slate-950"
              @click="saveGoal"
            >
              Set
            </button>
          </dd>
          <dd v-else class="mt-0.5 text-xl font-bold text-emerald-300">
            <template v-if="goal"
              >{{ goal }}<span class="ml-0.5 text-xs font-normal text-slate-400">kg</span></template
            >
            <button
              v-else
              type="button"
              class="text-sm font-medium text-slate-400 underline hover:text-white"
              @click="editingGoal = true"
            >
              Set a goal
            </button>
            <span v-if="toGoal !== null" class="block text-[11px] font-normal text-slate-400">{{
              toGoal === 0 ? 'reached' : `${Math.abs(toGoal)} kg to go`
            }}</span>
          </dd>
        </div>
      </dl>

      <!-- chart -->
      <section
        class="rounded-xl border border-slate-800 bg-slate-900/50 p-4"
        aria-label="Weight chart"
      >
        <div class="mb-2 flex items-center justify-between">
          <h2 class="text-sm font-semibold text-slate-100">Weight</h2>
          <div class="inline-flex rounded-lg border border-slate-800 p-0.5 text-xs">
            <button
              v-for="r in [30, 90, 365]"
              :key="r"
              type="button"
              class="rounded-md px-2.5 py-1"
              :class="range === r ? 'bg-slate-700 text-white' : 'text-slate-400'"
              @click="range = r"
            >
              {{ r === 365 ? '1y' : r + 'd' }}
            </button>
          </div>
        </div>
        <WeightChart v-if="d.weights.length > 1" :points="d.weights" :goal="goal" :days="range" />
        <p v-else class="py-10 text-center text-sm text-slate-500">
          Log your weight on two different days to see the chart. Daily weigh-ins bounce around; the
          cyan line smooths that out.
        </p>
        <p v-if="d.weights.length > 1" class="mt-2 text-xs text-slate-500">
          <span class="text-violet-300">●</span> weigh-ins ·
          <span class="text-cyan-300">━</span> trend (smoothed)
          <template v-if="goal">· <span class="text-emerald-300">┅</span> goal</template>
        </p>
      </section>

      <!-- history -->
      <section
        v-if="d.logs.length"
        class="rounded-xl border border-slate-800 bg-slate-900/50 p-4"
        aria-label="Entries"
      >
        <h2 class="mb-2 text-sm font-semibold text-slate-100">Entries</h2>
        <ul class="divide-y divide-slate-800">
          <li
            v-for="l in d.logs.slice(0, 20)"
            :key="l.date"
            class="flex items-center gap-3 py-2 text-sm"
          >
            <span class="w-28 shrink-0 text-slate-400">{{ fmt(l.date) }}</span>
            <span class="w-20 shrink-0 font-semibold text-slate-100">{{
              l.weight != null ? l.weight + ' kg' : '–'
            }}</span>
            <span class="min-w-0 flex-1 truncate text-xs text-slate-400">{{ extra(l) }}</span>
            <button
              type="button"
              class="rounded p-1 text-slate-500 hover:bg-red-500/10 hover:text-red-300"
              :aria-label="`Delete ${l.date}`"
              @click="remove(l.date)"
            >
              <AppIcon name="trash" class="h-4 w-4" />
            </button>
          </li>
        </ul>
      </section>
    </div>

    <aside class="order-first space-y-5 lg:order-none lg:col-span-4">
      <form
        class="space-y-3 rounded-xl border border-cyan-500/30 bg-slate-900/70 p-4"
        aria-label="Log body"
        @submit.prevent="submit"
      >
        <h2 class="flex items-center gap-2 text-sm font-semibold text-white">
          <AppIcon name="scale" class="h-4 w-4 text-cyan-300" /> Log
        </h2>
        <div class="grid grid-cols-2 gap-2">
          <label class="block">
            <span class="mb-1 block text-xs text-slate-400">Date</span>
            <input
              v-model="form.date"
              type="date"
              :max="today"
              class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2 py-2 text-sm text-slate-100"
            />
          </label>
          <label class="block">
            <span class="mb-1 block text-xs text-slate-400">Weight (kg)</span>
            <input
              v-model="form.weight"
              type="number"
              step="0.1"
              min="20"
              max="400"
              inputmode="decimal"
              placeholder="e.g. 78.4"
              class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2 py-2 text-sm text-slate-100 placeholder:text-slate-600"
              data-testid="body-weight"
            />
          </label>
        </div>
        <button
          type="button"
          class="text-xs text-cyan-300 hover:text-cyan-200"
          @click="showMore = !showMore"
        >
          {{ showMore ? '− Hide' : '+ Add' }} measurements
        </button>
        <div v-if="showMore" class="grid grid-cols-2 gap-2">
          <label v-for="m in MEASURES" :key="m.key" class="block">
            <span class="mb-1 block text-xs text-slate-400">{{ m.label }} ({{ m.unit }})</span>
            <input
              v-model="form[m.key]"
              type="number"
              step="0.1"
              inputmode="decimal"
              class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2 py-2 text-sm text-slate-100"
            />
          </label>
        </div>
        <button
          type="submit"
          :disabled="saving"
          class="w-full rounded-lg bg-cyan-500 py-2 text-sm font-semibold text-slate-950 hover:bg-cyan-400 disabled:opacity-50"
          data-testid="body-save"
        >
          Save
        </button>
        <p class="text-[11px] text-slate-500">
          Tip: weigh in each morning before breakfast. Logging the same day again updates it.
        </p>
      </form>

      <section
        class="rounded-xl border border-slate-800 bg-slate-900/50 p-4"
        aria-label="Measurements"
      >
        <h2 class="mb-2 flex items-center gap-2 text-sm font-semibold text-slate-100">
          <AppIcon name="ruler" class="h-4 w-4 text-violet-300" /> Latest measurements
        </h2>
        <dl class="grid grid-cols-2 gap-2">
          <div v-for="m in MEASURES" :key="m.key" class="rounded-lg bg-slate-800/50 px-3 py-2">
            <dt class="text-[11px] text-slate-500">{{ m.label }}</dt>
            <dd class="text-sm font-semibold text-slate-100">
              <template v-if="d.latest[m.key]">{{ d.latest[m.key].value }}{{ m.unit }}</template>
              <span v-else class="text-slate-600">–</span>
            </dd>
          </div>
        </dl>
      </section>
    </aside>
  </div>
</template>
