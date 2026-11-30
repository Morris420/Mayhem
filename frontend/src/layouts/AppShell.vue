<script setup>
import { RouterLink, RouterView, useRouter } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
import ToastStack from '@/components/ToastStack.vue'
import { useAuthStore } from '@/stores/auth'
import { useGameStore } from '@/stores/game'
import { useGymStore } from '@/stores/gym'
import { useNutritionStore } from '@/stores/nutrition'
import { useCoachStore } from '@/stores/coach'
import { useGoogleStore } from '@/stores/google'
import { isNative } from '@/lib/native'

// The frame around every logged-in page: top navigation + logout.
const auth = useAuthStore()
const game = useGameStore()
const router = useRouter()

const links = [
  { name: 'dashboard', label: 'Dashboard', icon: 'dashboard' },
  { name: 'calendar', label: 'Calendar', icon: 'calendar' },
  { name: 'quests', label: 'Quests', icon: 'scroll' },
  { name: 'gym', label: 'Gym', icon: 'dumbbell' },
  { name: 'nutrition', label: 'Nutrition', icon: 'utensils' },
  { name: 'briefcase', label: 'Briefcase', icon: 'briefcase' },
  { name: 'coach', label: 'Coach', icon: 'sparkles' },
  { name: 'account', label: 'Account', icon: 'key-round' },
]

// Phone app: five tabs at the bottom (thumb reach), Coach + Account as icons at the top.
const tabs = [
  { name: 'dashboard', label: 'Home', icon: 'dashboard' },
  { name: 'calendar', label: 'Calendar', icon: 'calendar' },
  { name: 'gym', label: 'Gym', icon: 'dumbbell' },
  { name: 'nutrition', label: 'Food', icon: 'utensils' },
  { name: 'quests', label: 'Quests', icon: 'scroll' },
]

async function logout() {
  await auth.logout()
  game.reset()
  useGymStore().reset()
  useNutritionStore().reset()
  useCoachStore().reset()
  useGoogleStore().reset()
  router.push({ name: 'login' })
}
</script>

<template>
  <!-- Phone app -->
  <div v-if="isNative" class="min-h-screen bg-[#0b0e14] text-slate-100">
    <header class="safe-top sticky top-0 z-20 border-b border-slate-800 bg-[#0b0e14]/95 backdrop-blur">
      <div class="flex items-center justify-between px-4 py-3">
        <div class="min-w-0">
          <span class="text-base font-bold tracking-wide text-white">Mayhem</span>
          <span class="ml-2 truncate text-xs text-slate-500">{{ auth.user?.username }}</span>
        </div>
        <div class="flex items-center gap-1">
          <RouterLink :to="{ name: 'coach' }" aria-label="Coach" class="rounded-lg p-2 text-slate-400" active-class="!bg-slate-800 !text-white"><AppIcon name="sparkles" class="h-5 w-5" /></RouterLink>
          <RouterLink :to="{ name: 'account' }" aria-label="Account" class="rounded-lg p-2 text-slate-400" active-class="!bg-slate-800 !text-white"><AppIcon name="key-round" class="h-5 w-5" /></RouterLink>
        </div>
      </div>
    </header>

    <main class="space-y-5 px-3 pt-4 pb-28">
      <RouterView />
    </main>

    <nav class="safe-bottom fixed inset-x-0 bottom-0 z-30 border-t border-slate-800 bg-[#0b0e14]/95 backdrop-blur">
      <div class="grid grid-cols-5">
        <RouterLink
          v-for="t in tabs"
          :key="t.name"
          :to="{ name: t.name }"
          class="flex flex-col items-center gap-1 py-2.5 text-[11px] font-medium text-slate-500"
          active-class="!text-cyan-300"
        >
          <AppIcon :name="t.icon" class="h-5 w-5" />
          {{ t.label }}
        </RouterLink>
      </div>
    </nav>

    <ToastStack />
  </div>

  <!-- Browser -->
  <div v-else class="min-h-screen bg-[#0b0e14] text-slate-100">
    <header class="sticky top-0 z-20 border-b border-slate-800 bg-[#0b0e14]/90 backdrop-blur">
      <nav class="mx-auto flex max-w-6xl items-center justify-between gap-2 px-3 py-3 sm:gap-3 sm:px-6">
        <div class="flex min-w-0 items-center gap-0.5 sm:gap-1">
          <span class="mr-1 text-base font-bold tracking-wide text-white sm:mr-4">Mayhem</span>
          <RouterLink
            v-for="l in links"
            :key="l.name"
            :to="{ name: l.name }"
            :aria-label="l.label"
            :title="l.label"
            class="flex items-center gap-2 rounded-lg px-1.5 py-1.5 text-sm font-medium text-slate-400 sm:px-2.5 transition-colors hover:bg-slate-800 hover:text-slate-100"
            active-class="!bg-slate-800 !text-white"
          >
            <AppIcon :name="l.icon" class="h-4 w-4" />
            <span class="hidden xl:inline">{{ l.label }}</span>
          </RouterLink>
        </div>

        <div class="flex items-center gap-3 text-sm">
          <span class="hidden text-slate-400 lg:inline">{{ auth.user?.username }}</span>
          <button type="button" class="flex items-center gap-2 whitespace-nowrap rounded-lg border border-slate-700 px-2 py-1.5 text-slate-300 transition-colors sm:px-3 hover:border-slate-500 hover:text-white" @click="logout">
            <AppIcon name="log-out" class="h-4 w-4" /> <span class="hidden sm:inline">Log out</span>
          </button>
        </div>
      </nav>
    </header>

    <main class="mx-auto max-w-6xl space-y-5 px-4 py-6 sm:px-6">
      <RouterView />
    </main>

    <ToastStack />
  </div>
</template>
