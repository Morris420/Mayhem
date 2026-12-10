<script setup>
import { computed, reactive, watch } from 'vue'
import AppIcon from './AppIcon.vue'
import { HABIT_COLORS, HABIT_SUGGESTIONS, habitColor } from '@/lib/habits'
import { WEEKDAYS } from '@/lib/tiers'

// New / edit habit. Suggestions fill the form in one tap.
const props = defineProps({
  habit: { type: Object, default: null }, // editing when set
  options: { type: Object, required: true }, // { icons, colors, skills }
  busy: Boolean,
  error: { type: String, default: '' },
})
const emit = defineEmits(['save', 'cancel'])

const blank = () => ({
  name: '',
  icon: 'check',
  color: 'cyan',
  target: 1,
  unit: '',
  everyDay: true,
  weekdays: [1, 2, 3, 4, 5],
  skill_id: null,
})
const form = reactive(blank())

watch(
  () => props.habit,
  (h) => {
    Object.assign(form, blank())
    if (h) {
      Object.assign(form, {
        name: h.name,
        icon: h.icon,
        color: h.color,
        target: h.target,
        unit: h.unit ?? '',
        everyDay: !h.weekdays?.length,
        weekdays: h.weekdays?.length ? [...h.weekdays] : [1, 2, 3, 4, 5],
        skill_id: h.skill?.id ?? null,
      })
    }
  },
  { immediate: true },
)

const skillBySlug = computed(() => Object.fromEntries(props.options.skills.map((s) => [s.slug, s])))
function suggest(s) {
  Object.assign(form, {
    name: s.name,
    icon: s.icon,
    color: s.color,
    target: s.target,
    unit: s.unit ?? '',
    skill_id: skillBySlug.value[s.skill]?.id ?? null,
  })
}
function toggleDay(n) {
  form.weekdays = form.weekdays.includes(n)
    ? form.weekdays.filter((d) => d !== n)
    : [...form.weekdays, n].sort()
}
const valid = computed(
  () => form.name.trim() && form.target >= 1 && (form.everyDay || form.weekdays.length),
)

function submit() {
  if (!valid.value) return
  emit('save', {
    name: form.name.trim(),
    icon: form.icon,
    color: form.color,
    target: Number(form.target),
    unit: form.target > 1 && form.unit.trim() ? form.unit.trim() : null,
    weekdays: form.everyDay ? null : form.weekdays,
    skill_id: form.skill_id,
  })
}
</script>

<template>
  <form class="space-y-4" @submit.prevent="submit">
    <div v-if="!habit">
      <p class="mb-2 text-xs text-slate-400">Quick start</p>
      <div class="flex flex-wrap gap-1.5">
        <button
          v-for="s in HABIT_SUGGESTIONS"
          :key="s.name"
          type="button"
          class="flex items-center gap-1.5 rounded-full border border-slate-700 px-2.5 py-1 text-xs text-slate-300 hover:border-slate-500 hover:text-white"
          @click="suggest(s)"
        >
          <AppIcon :name="s.icon" class="h-3.5 w-3.5" :class="habitColor(s.color).text" />{{
            s.name
          }}
        </button>
      </div>
    </div>

    <label class="block">
      <span class="mb-1 block text-xs text-slate-400">Name</span>
      <input
        v-model="form.name"
        maxlength="60"
        required
        placeholder="e.g. Read 20 min"
        class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-cyan-500 focus:outline-none"
        data-testid="habit-name"
      />
    </label>

    <div>
      <span class="mb-1 block text-xs text-slate-400">Icon &amp; colour</span>
      <div class="flex flex-wrap gap-1.5">
        <button
          v-for="i in options.icons"
          :key="i"
          type="button"
          class="rounded-lg border p-2"
          :class="
            form.icon === i
              ? [
                  habitColor(form.color).ring,
                  habitColor(form.color).text,
                  habitColor(form.color).soft,
                ]
              : 'border-slate-800 text-slate-400 hover:text-white'
          "
          :aria-label="`Icon ${i}`"
          :aria-pressed="form.icon === i"
          @click="form.icon = i"
        >
          <AppIcon :name="i" class="h-4 w-4" />
        </button>
      </div>
      <div class="mt-2 flex gap-2">
        <button
          v-for="name in options.colors"
          :key="name"
          type="button"
          class="h-6 w-6 rounded-full ring-offset-2 ring-offset-slate-950"
          :class="[HABIT_COLORS[name].solid, form.color === name ? 'ring-2 ring-white' : '']"
          :aria-label="`Colour ${name}`"
          :aria-pressed="form.color === name"
          @click="form.color = name"
        ></button>
      </div>
    </div>

    <div class="grid grid-cols-2 gap-3">
      <label class="block">
        <span class="mb-1 block text-xs text-slate-400">Times per day</span>
        <input
          v-model.number="form.target"
          type="number"
          min="1"
          max="999"
          class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100 focus:border-cyan-500 focus:outline-none"
        />
      </label>
      <label class="block">
        <span class="mb-1 block text-xs text-slate-400"
          >Unit <span class="text-slate-600">(optional)</span></span
        >
        <input
          v-model="form.unit"
          :disabled="form.target <= 1"
          maxlength="16"
          placeholder="glasses, min…"
          class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-cyan-500 focus:outline-none disabled:opacity-40"
        />
      </label>
    </div>

    <div>
      <span class="mb-1 block text-xs text-slate-400">Days</span>
      <div class="mb-2 inline-flex rounded-lg border border-slate-800 bg-slate-900 p-0.5 text-xs">
        <button
          type="button"
          class="rounded-md px-3 py-1.5"
          :class="form.everyDay ? 'bg-slate-700 text-white' : 'text-slate-400'"
          @click="form.everyDay = true"
        >
          Every day
        </button>
        <button
          type="button"
          class="rounded-md px-3 py-1.5"
          :class="!form.everyDay ? 'bg-slate-700 text-white' : 'text-slate-400'"
          @click="form.everyDay = false"
        >
          Some days
        </button>
      </div>
      <div v-if="!form.everyDay" class="flex gap-1">
        <button
          v-for="d in WEEKDAYS"
          :key="d.n"
          type="button"
          class="flex-1 rounded-md border py-1.5 text-xs"
          :class="
            form.weekdays.includes(d.n)
              ? 'border-cyan-500/60 bg-cyan-500/10 text-cyan-200'
              : 'border-slate-800 text-slate-500'
          "
          @click="toggleDay(d.n)"
        >
          {{ d.short }}
        </button>
      </div>
    </div>

    <label class="block">
      <span class="mb-1 block text-xs text-slate-400">Trains skill</span>
      <select
        v-model="form.skill_id"
        class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100 focus:border-cyan-500 focus:outline-none"
      >
        <option :value="null">Discipline (default)</option>
        <option v-for="s in options.skills" :key="s.id" :value="s.id">{{ s.name }}</option>
      </select>
      <span class="mt-1 block text-xs text-slate-500"
        >Every day you complete it adds {{ options.xp_per_day }} XP to this skill.</span
      >
    </label>

    <p v-if="error" class="text-sm text-red-300">{{ error }}</p>
    <div class="flex gap-2">
      <button
        type="submit"
        :disabled="busy || !valid"
        class="flex-1 rounded-lg bg-cyan-500 py-2 text-sm font-semibold text-slate-950 hover:bg-cyan-400 disabled:opacity-50"
        data-testid="habit-save"
      >
        {{ habit ? 'Save' : 'Add habit' }}
      </button>
      <button
        type="button"
        class="rounded-lg border border-slate-700 px-4 text-sm text-slate-300 hover:border-slate-500"
        @click="emit('cancel')"
      >
        Cancel
      </button>
    </div>
  </form>
</template>
