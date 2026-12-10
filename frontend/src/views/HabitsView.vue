<script setup>
import { computed, onMounted, ref } from 'vue'
import AppIcon from '@/components/AppIcon.vue'
import CompletionRing from '@/components/CompletionRing.vue'
import HabitCard from '@/components/HabitCard.vue'
import HabitForm from '@/components/HabitForm.vue'
import { useHabitsStore } from '@/stores/habits'
import { useToastStore } from '@/stores/toasts'
import { describeError } from '@/lib/api'

// Daily habits: check in, keep streaks, see the history.
const habits = useHabitsStore()
const toasts = useToastStore()
const loadError = ref('')
const busyId = ref(null)
const formOpen = ref(false)
const editing = ref(null)
const saving = ref(false)
const formError = ref('')
const showArchived = ref(false)

async function load() {
  loadError.value = ''
  try {
    await habits.load()
  } catch (e) {
    loadError.value = describeError(e)
  }
}
onMounted(load)

const list = computed(() => habits.data?.habits ?? [])
const active = computed(() => list.value.filter((h) => !h.archived))
const today = computed(() => active.value.filter((h) => h.today.scheduled))
const restDay = computed(() => active.value.filter((h) => !h.today.scheduled))
const archived = computed(() => list.value.filter((h) => h.archived))
const bestStreak = computed(() => Math.max(0, ...active.value.map((h) => h.streak)))

function fail(e, title = 'Something went wrong') {
  toasts.push({ title, message: describeError(e), kind: 'info', icon: 'alert' })
}

async function check(h, opts) {
  busyId.value = h.id
  try {
    await habits.check(h, opts)
  } catch (e) {
    fail(e, 'Could not check in')
  } finally {
    busyId.value = null
  }
}

function openForm(h = null) {
  editing.value = h
  formError.value = ''
  formOpen.value = true
}
async function save(payload) {
  saving.value = true
  formError.value = ''
  try {
    await habits.save(payload, editing.value?.id ?? null)
    formOpen.value = false
  } catch (e) {
    formError.value = describeError(e)
  } finally {
    saving.value = false
  }
}
async function archive(h) {
  try {
    await habits.save({ archived: !h.archived }, h.id)
  } catch (e) {
    fail(e)
  }
}
async function remove(h) {
  if (
    !window.confirm(
      `Delete "${h.name}" and all its history? Archive it instead to keep the history.`,
    )
  )
    return
  try {
    await habits.remove(h.id)
  } catch (e) {
    fail(e)
  }
}
</script>

<template>
  <div class="space-y-5">
    <header class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-xl font-bold text-white">Habits</h1>
        <p v-if="habits.data" class="text-sm text-slate-400">
          <span class="font-semibold text-cyan-300">{{ habits.data.today.done }}</span> of
          {{ habits.data.today.due }} done today
          <template v-if="bestStreak">
            · best running streak
            <span class="font-semibold text-orange-300">{{ bestStreak }}</span></template
          >
        </p>
      </div>
      <button
        type="button"
        class="flex items-center gap-1.5 rounded-lg bg-cyan-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-cyan-400"
        data-testid="habit-new"
        @click="openForm()"
      >
        <AppIcon name="plus" class="h-4 w-4" /> New habit
      </button>
    </header>

    <div
      v-if="loadError"
      class="rounded-xl border border-red-500/40 bg-red-500/10 p-6 text-center text-sm text-red-300"
    >
      {{ loadError }} <button type="button" class="ml-2 underline" @click="load">Retry</button>
    </div>
    <div
      v-else-if="!habits.data"
      class="animate-pulse rounded-xl border border-slate-800 bg-slate-900/50 p-10 text-center text-sm text-slate-500"
    >
      Loading…
    </div>

    <template v-else>
      <div
        v-if="!active.length && !formOpen"
        class="rounded-xl border border-dashed border-cyan-500/30 bg-cyan-500/[0.03] p-8 text-center"
      >
        <p class="text-base font-semibold text-white">Build your daily routine</p>
        <p class="mx-auto mt-1 max-w-md text-sm text-slate-400">
          Small things done every day: water, reading, sleep, stretching. Each day you keep one
          going grows its streak and trains a skill.
        </p>
        <button
          type="button"
          class="mt-4 rounded-lg bg-cyan-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-cyan-400"
          @click="openForm()"
        >
          Add your first habit
        </button>
      </div>

      <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <section class="space-y-3 lg:col-span-8" aria-label="Today">
          <div
            v-if="today.length"
            class="flex items-center gap-4 rounded-xl border border-slate-800 bg-slate-900/50 p-4"
          >
            <CompletionRing :done="habits.data.today.done" :total="habits.data.today.due" />
            <div class="text-sm text-slate-300">
              <p class="font-semibold text-white">
                {{
                  habits.data.today.done === habits.data.today.due
                    ? 'All done today. Well kept.'
                    : 'Today'
                }}
              </p>
              <p class="text-slate-400">
                Tap a habit to check it off. Missed one yesterday? Open it and fix the day.
              </p>
            </div>
          </div>
          <HabitCard
            v-for="h in today"
            :key="h.id"
            :habit="h"
            :busy="busyId === h.id"
            :backfill-days="habits.data.options.backfill_days"
            @check="(o) => check(h, o)"
            @edit="openForm(h)"
            @archive="archive(h)"
            @delete="remove(h)"
          />
          <template v-if="restDay.length">
            <h2 class="pt-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">
              Not scheduled today
            </h2>
            <HabitCard
              v-for="h in restDay"
              :key="h.id"
              :habit="h"
              :busy="busyId === h.id"
              :backfill-days="habits.data.options.backfill_days"
              @check="(o) => check(h, o)"
              @edit="openForm(h)"
              @archive="archive(h)"
              @delete="remove(h)"
            />
          </template>
          <template v-if="archived.length">
            <button
              type="button"
              class="pt-2 text-xs font-semibold tracking-wide text-slate-500 uppercase hover:text-slate-300"
              @click="showArchived = !showArchived"
            >
              Archived ({{ archived.length }}) {{ showArchived ? '▾' : '▸' }}
            </button>
            <template v-if="showArchived">
              <HabitCard
                v-for="h in archived"
                :key="h.id"
                :habit="h"
                class="opacity-60"
                :backfill-days="habits.data.options.backfill_days"
                @check="(o) => check(h, o)"
                @edit="openForm(h)"
                @archive="archive(h)"
                @delete="remove(h)"
              />
            </template>
          </template>
        </section>

        <aside class="lg:col-span-4">
          <section
            v-if="formOpen"
            class="rounded-xl border border-cyan-500/40 bg-slate-900/70 p-5 lg:sticky lg:top-20"
            aria-label="Habit form"
          >
            <h2 class="mb-4 text-sm font-semibold text-white">
              {{ editing ? 'Edit habit' : 'New habit' }}
            </h2>
            <HabitForm
              :habit="editing"
              :options="habits.data.options"
              :busy="saving"
              :error="formError"
              @save="save"
              @cancel="formOpen = false"
            />
          </section>
          <section
            v-else-if="active.length"
            class="rounded-xl border border-slate-800 bg-slate-900/50 p-5 text-sm text-slate-400"
          >
            <h2 class="mb-2 flex items-center gap-2 text-sm font-semibold text-slate-100">
              <AppIcon name="flame" class="h-4 w-4 text-orange-300" />How streaks work
            </h2>
            <ul class="list-disc space-y-1 pl-4">
              <li>A day counts when you reach the habit's target.</li>
              <li>Days a habit isn't scheduled never break its streak.</li>
              <li>Today only counts against you once it's over.</li>
              <li>
                You can fix the last {{ habits.data.options.backfill_days }} days from a habit's
                card.
              </li>
              <li>
                Each completed day adds {{ habits.data.options.xp_per_day }} XP to the habit's
                skill; long streaks unlock achievements.
              </li>
            </ul>
          </section>
        </aside>
      </div>
    </template>
  </div>
</template>
