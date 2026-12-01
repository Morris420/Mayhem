<script setup>
import { computed, reactive, ref } from 'vue'
import AppIcon from './AppIcon.vue'
import { ApiError, describeError } from '@/lib/api'
import { useNutritionStore } from '@/stores/nutrition'

// "My meals": meals you eat often (e.g. your standard yoghurt breakfast) with the calories and
// protein worked out once. One tap logs a portion. Lives in the "My meals" tab of Add food.
const props = defineProps({
  meals: { type: Array, default: () => [] },
  entries: { type: Array, default: () => [] }, // what is on the day's list, for "fill in from today"
})

const nutrition = useNutritionStore()
const editing = ref(null) // null = closed, 'new', or a meal id
const form = reactive({ name: '', description: '', kcal: '', protein: '' })
const errors = ref({})
const error = ref('')
const saving = ref(false)
const busyId = ref(null)
const confirmId = ref(null)

const canSave = computed(() => form.name.trim() && form.kcal !== '' && form.protein !== '' && !saving.value)

function open(meal = null) {
  editing.value = meal ? meal.id : 'new'
  Object.assign(form, meal ? { name: meal.name, description: meal.description ?? '', kcal: meal.kcal, protein: meal.protein } : { name: '', description: '', kcal: '', protein: '' })
  errors.value = {}
  error.value = ''
}

/** Add up what is on today's list: log the ingredients once, then save them as a meal. */
function fillFromList() {
  const items = props.entries.filter((e) => !e.is_meal)
  if (!items.length) return
  form.kcal = Math.round(items.reduce((s, e) => s + e.kcal, 0))
  form.protein = Math.round(items.reduce((s, e) => s + e.protein, 0) * 10) / 10
  if (!form.description.trim()) form.description = items.map((e) => `${e.name} ${Math.round(e.grams)} g`).join(', ').slice(0, 255)
}

async function save() {
  errors.value = {}
  error.value = ''
  saving.value = true
  try {
    await nutrition.saveMeal(
      { name: form.name.trim(), description: form.description.trim() || null, kcal: Math.round(Number(form.kcal)), protein: Number(form.protein) },
      editing.value === 'new' ? null : editing.value,
    )
    editing.value = null
  } catch (e) {
    if (e instanceof ApiError && e.status === 422) errors.value = e.errors
    else error.value = describeError(e)
  } finally {
    saving.value = false
  }
}

async function log(meal) {
  busyId.value = meal.id
  error.value = ''
  try {
    await nutrition.logMeal(meal)
  } catch (e) {
    error.value = describeError(e)
  } finally {
    busyId.value = null
  }
}

async function remove(meal) {
  if (confirmId.value !== meal.id) {
    confirmId.value = meal.id
    setTimeout(() => confirmId.value === meal.id && (confirmId.value = null), 3000)
    return
  }
  confirmId.value = null
  try {
    await nutrition.deleteMeal(meal.id)
    if (editing.value === meal.id) editing.value = null
  } catch (e) {
    error.value = describeError(e)
  }
}

const input =
  'w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none'
</script>

<template>
  <div class="space-y-3">
    <p v-if="!meals.length && !editing" class="text-sm text-slate-400">
      Save the meals you eat often, like your standard breakfast, with their calories and protein worked out once. Then one tap adds them to your day.
    </p>

    <ul v-if="meals.length" class="space-y-2">
      <li v-for="m in meals" :key="m.id" class="rounded-lg border border-slate-800 bg-slate-900 p-3">
        <div class="flex items-start gap-3">
          <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold text-slate-100">{{ m.name }}</p>
            <p v-if="m.description" class="mt-0.5 line-clamp-2 text-xs text-slate-500">{{ m.description }}</p>
            <p class="mt-1 text-xs text-slate-300"><strong>{{ m.kcal }}</strong> kcal · <strong>{{ m.protein }}</strong> g protein</p>
          </div>
          <button type="button" :disabled="busyId === m.id" class="flex shrink-0 items-center gap-1.5 rounded-lg bg-cyan-500 px-3 py-2 text-sm font-semibold text-slate-950 hover:bg-cyan-400 disabled:opacity-50" :aria-label="`Add ${m.name} to today`" @click="log(m)">
            <AppIcon name="plus" class="h-4 w-4" /> {{ busyId === m.id ? '…' : 'Add' }}
          </button>
        </div>
        <div class="mt-2 flex justify-end gap-1 border-t border-slate-800 pt-2">
          <button type="button" class="flex items-center gap-1 rounded-md px-2 py-1 text-xs text-slate-400 hover:text-white" @click="open(m)"><AppIcon name="pencil" class="h-3.5 w-3.5" /> Edit</button>
          <button type="button" class="flex items-center gap-1 rounded-md px-2 py-1 text-xs" :class="confirmId === m.id ? 'bg-red-500/20 text-red-200' : 'text-slate-500 hover:text-red-300'" @click="remove(m)">
            <AppIcon name="trash" class="h-3.5 w-3.5" /> {{ confirmId === m.id ? 'Sure?' : 'Delete' }}
          </button>
        </div>
      </li>
    </ul>

    <button v-if="!editing" type="button" class="flex w-full items-center justify-center gap-2 rounded-lg border border-dashed border-cyan-500/40 py-2.5 text-sm font-medium text-cyan-300 hover:border-cyan-300" @click="open()">
      <AppIcon name="plus" class="h-4 w-4" /> New meal
    </button>

    <form v-else class="space-y-3 rounded-xl border border-cyan-500/40 bg-cyan-500/5 p-3" @submit.prevent="save">
      <p class="text-sm font-semibold text-white">{{ editing === 'new' ? 'New meal' : 'Edit meal' }}</p>
      <label class="block"><span class="mb-1 block text-xs text-slate-400">Name</span>
        <input v-model="form.name" type="text" maxlength="80" placeholder="e.g. Standard yoghurt breakfast" :class="input" />
        <span v-if="errors.name" class="mt-1 block text-xs text-red-300">{{ errors.name[0] }}</span>
      </label>
      <label class="block"><span class="mb-1 block text-xs text-slate-400">What's in it <span class="text-slate-600">(optional)</span></span>
        <textarea v-model="form.description" rows="2" maxlength="255" placeholder="Skyr 250 g, whey 30 g, oats 60 g, banana" :class="[input, 'resize-none']"></textarea>
      </label>
      <div class="grid grid-cols-2 gap-3">
        <label><span class="mb-1 block text-xs text-slate-400">Calories (kcal)</span>
          <input v-model="form.kcal" type="number" inputmode="numeric" min="0" max="5000" :class="input" />
          <span v-if="errors.kcal" class="mt-1 block text-xs text-red-300">{{ errors.kcal[0] }}</span>
        </label>
        <label><span class="mb-1 block text-xs text-slate-400">Protein (g)</span>
          <input v-model="form.protein" type="number" inputmode="decimal" min="0" max="500" step="0.1" :class="input" />
          <span v-if="errors.protein" class="mt-1 block text-xs text-red-300">{{ errors.protein[0] }}</span>
        </label>
      </div>
      <button v-if="entries.some((e) => !e.is_meal)" type="button" class="text-xs text-cyan-300 underline" @click="fillFromList">
        Fill in from this day's list ({{ entries.filter((e) => !e.is_meal).length }} foods)
      </button>
      <div class="flex gap-2">
        <button type="submit" :disabled="!canSave" class="rounded-lg bg-cyan-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-cyan-400 disabled:opacity-40">{{ saving ? 'Saving…' : 'Save meal' }}</button>
        <button type="button" class="px-3 py-2 text-sm text-slate-400 hover:text-white" @click="editing = null">Cancel</button>
      </div>
    </form>

    <p v-if="error" role="alert" class="text-sm text-red-300">{{ error }}</p>
  </div>
</template>
