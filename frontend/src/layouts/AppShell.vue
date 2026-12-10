<script setup>
import { onMounted, ref, watch } from 'vue'
import { checkForUpdate, openUpdate } from '@/lib/appUpdate'
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
import UserAvatar from '@/components/UserAvatar.vue'
import ToastStack from '@/components/ToastStack.vue'
import { useAuthStore } from '@/stores/auth'
import { useGameStore } from '@/stores/game'
import { useHabitsStore } from '@/stores/habits'
import { useBodyStore } from '@/stores/body'
import { useGymStore } from '@/stores/gym'
import { useNutritionStore } from '@/stores/nutrition'
import { useCoachStore } from '@/stores/coach'
import { useGoogleStore } from '@/stores/google'
import { isNative } from '@/lib/native'

// The frame around every logged-in page: top navigation + logout.
const auth = useAuthStore()
const game = useGameStore()
const router = useRouter()
const route = useRoute()

// Phone app: <main> is the scroller, so start each page at the top (the browser does this by itself).
const scroller = ref(null)
watch(() => route.name, () => scroller.value?.scrollTo(0, 0))

// Phone app: tell me when GitHub has a newer APK (checked once per launch).
const update = ref(null)
onMounted(async () => {
  if (isNative) update.value = await checkForUpdate()
})

const links = [
  { name: 'dashboard', label: 'Dashboard', icon: 'dashboard' },
  { name: 'calendar', label: 'Calendar', icon: 'calendar' },
  { name: 'habits', label: 'Habits', icon: 'flame' },
  { name: 'quests', label: 'Quests', icon: 'scroll' },
  { name: 'gym', label: 'Gym', icon: 'dumbbell' },
  { name: 'nutrition', label: 'Nutrition', icon: 'utensils' },
  { name: 'briefcase', label: 'Briefcase', icon: 'briefcase' },
  { name: 'coach', label: 'Coach', icon: 'sparkles' },
  { name: 'account', label: 'Profile', icon: 'user' },
]

// Phone app: five tabs at the bottom (thumb reach), Coach + Account as icons at the top.
const tabs = [
  { name: 'dashboard', label: 'Home', icon: 'dashboard' },
  { name: 'calendar', label: 'Calendar', icon: 'calendar' },
  { name: 'gym', label: 'Gym', icon: 'dumbbell' },
  { name: 'nutrition', label: 'Food', icon: 'utensils' },
  { name: 'habits', label: 'Habits', icon: 'flame' },
]

async function logout() {
  await auth.logout()
  game.reset()
  useGymStore().reset()
  useHabitsStore().reset()
  useBodyStore().reset()
  useNutritionStore().reset()
  useCoachStore().reset()
  useGoogleStore().reset()
  router.push({ name: 'login' })
}
</script>

<template>
  <!-- Phone app: header and tab bar are fixed parts of a full-height column; only <main> scrolls,
       so the tab bar is always on screen (it can't be scrolled or zoomed away). -->
  <div v-if="isNative" class="flex h-dvh flex-col overflow-hidden bg-[#0b0e14] text-slate-100">
    <header class="safe-top shrink-0 border-b border-slate-800 bg-[#0b0e14]">
      <div class="flex items-center justify-between gap-3 px-4 py-2.5">
        <RouterLink :to="{ name: 'account' }" class="flex min-w-0 items-center gap-2.5" aria-label="Your profile">
          <UserAvatar :user="auth.user" class="h-8 w-8 text-xs" />
          <span class="min-w-0">
            <span class="block text-sm leading-tight font-bold tracking-wide text-white">Mayhem</span>
            <span class="block truncate text-[11px] leading-tight text-slate-500">{{ auth.user?.username }}</span>
          </span>
        </RouterLink>
        <div class="flex items-center gap-1">
          <RouterLink :to="{ name: 'quests' }" aria-label="Quests" class="rounded-lg p-2 text-slate-400" active-class="!bg-slate-800 !text-white"><AppIcon name="scroll" class="h-5 w-5" /></RouterLink>
          <RouterLink :to="{ name: 'coach' }" aria-label="Coach" class="rounded-lg p-2 text-slate-400" active-class="!bg-slate-800 !text-white"><AppIcon name="sparkles" class="h-5 w-5" /></RouterLink>
          <RouterLink :to="{ name: 'account' }" aria-label="Profile" class="rounded-lg p-2 text-slate-400" active-class="!bg-slate-800 !text-white"><AppIcon name="user" class="h-5 w-5" /></RouterLink>
        </div>
      </div>
    </header>

    <div v-if="update" class="flex shrink-0 items-center gap-3 border-b border-amber-400/30 bg-amber-400/10 px-4 py-2 text-sm text-amber-100">
      <AppIcon name="download" class="h-4 w-4 shrink-0" />
      <span class="min-w-0 flex-1">Update {{ update.version }} is available</span>
      <button type="button" class="shrink-0 rounded-md bg-amber-400 px-3 py-1 text-xs font-semibold text-slate-950" @click="openUpdate">Install</button>
      <button type="button" class="shrink-0 text-amber-200/70" aria-label="Later" @click="update = null"><AppIcon name="x" class="h-4 w-4" /></button>
    </div>

    <main ref="scroller" class="min-h-0 flex-1 space-y-5 overflow-x-hidden overflow-y-auto overscroll-contain px-3 pt-4 pb-6">
      <RouterView />
    </main>

    <nav class="safe-bottom shrink-0 border-t border-slate-800 bg-[#0b0e14]">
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
          <span class="mr-1 hidden text-base font-bold tracking-wide text-white sm:inline sm:mr-4">Mayhem</span>
          <RouterLink
            v-for="l in links"
            :key="l.name"
            :to="{ name: l.name }"
            :aria-label="l.label"
            :title="l.label"
            class="flex items-center gap-2 rounded-lg px-1.5 py-1.5 text-sm font-medium text-slate-400 sm:px-2.5 transition-colors hover:bg-slate-800 hover:text-slate-100"
            :class="l.name === 'account' && 'lg:hidden'"
            active-class="!bg-slate-800 !text-white"
          >
            <AppIcon :name="l.icon" class="h-4 w-4" />
            <span class="hidden xl:inline">{{ l.label }}</span>
          </RouterLink>
        </div>

        <div class="flex items-center gap-3 text-sm">
          <RouterLink :to="{ name: 'account' }" aria-label="Profile" :title="auth.user?.username" class="hidden items-center gap-2 text-slate-400 hover:text-white lg:flex">
            <UserAvatar :user="auth.user" class="h-7 w-7 text-[11px]" />
          </RouterLink>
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
