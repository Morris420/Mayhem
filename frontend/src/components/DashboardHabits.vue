<script setup>
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AppIcon from './AppIcon.vue'
import { habitColor } from '@/lib/habits'
import { useHabitsStore } from '@/stores/habits'
import { useToastStore } from '@/stores/toasts'
import { describeError } from '@/lib/api'

// Today's habits on the dashboard: tap one to check it off without leaving the page.
const props = defineProps({ habits: { type: Array, required: true } }) // dashboard.habits (mutated in place after a tap)
const store = useHabitsStore()
const toasts = useToastStore()
const busy = ref(null)
const done = computed(() => props.habits.filter((h) => h.done).length)

async function tap(h) {
  busy.value = h.id
  try {
    const counted = h.target > 1
    const count = counted ? h.count + 1 : h.done ? 0 : 1
    const res = await store.check(h, { count: counted && h.done ? 0 : count })
    const now = res.habits.find((x) => x.id === h.id)
    if (now) Object.assign(h, { count: now.today.count, done: now.today.done, streak: now.streak })
  } catch (e) {
    toasts.push({
      title: 'Could not check in',
      message: describeError(e),
      kind: 'info',
      icon: 'alert',
    })
  } finally {
    busy.value = null
  }
}
</script>

<template>
  <div>
    <div v-if="!habits.length" class="text-sm text-slate-400">
      No habits for today.
      <RouterLink :to="{ name: 'habits' }" class="text-cyan-300 hover:text-cyan-200"
        >Add a habit →</RouterLink
      >
    </div>
    <template v-else>
      <div class="mb-3 h-1.5 overflow-hidden rounded-full bg-slate-800">
        <div
          class="h-full rounded-full bg-gradient-to-r from-cyan-400 to-emerald-400 transition-all duration-500"
          :style="{ width: (100 * done) / habits.length + '%' }"
        ></div>
      </div>
      <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2">
        <li v-for="h in habits" :key="h.id">
          <button
            type="button"
            :disabled="busy === h.id"
            class="flex w-full items-center gap-2.5 rounded-lg border px-3 py-2 text-left transition-colors disabled:opacity-60"
            :class="
              h.done
                ? [habitColor(h.color).ring, habitColor(h.color).soft]
                : 'border-slate-800 hover:border-slate-600'
            "
            :aria-pressed="h.done"
            :data-testid="`dash-habit-${h.id}`"
            @click="tap(h)"
          >
            <span
              class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full"
              :class="
                h.done
                  ? [habitColor(h.color).solid, 'text-slate-950']
                  : [habitColor(h.color).soft, habitColor(h.color).text]
              "
            >
              <AppIcon :name="h.done ? 'check' : h.icon" class="h-4 w-4" />
            </span>
            <span class="min-w-0 flex-1">
              <span
                class="block truncate text-sm"
                :class="h.done ? 'text-white' : 'text-slate-200'"
                >{{ h.name }}</span
              >
              <span v-if="h.target > 1" class="text-[11px] text-slate-400"
                >{{ h.count }} / {{ h.target }} {{ h.unit ?? '' }}</span
              >
            </span>
            <span v-if="h.streak" class="flex shrink-0 items-center gap-0.5 text-xs text-orange-300"
              ><AppIcon name="flame" class="h-3.5 w-3.5" />{{ h.streak }}</span
            >
          </button>
        </li>
      </ul>
    </template>
  </div>
</template>
