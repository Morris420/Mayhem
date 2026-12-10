import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { isNative } from '@/lib/native'

// The Android app has no login/register pages: it is set up once on the Setup page
// (link with your account key, or create a new account) and stays signed in.
const signIn = isNative ? 'setup' : 'login'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    isNative
      ? { path: '/login', redirect: { name: 'setup' } }
      : { path: '/login', name: 'login', component: () => import('@/views/LoginView.vue'), meta: { guestOnly: true } },
    isNative
      ? { path: '/register', redirect: { name: 'setup' } }
      : { path: '/register', name: 'register', component: () => import('@/views/RegisterView.vue'), meta: { guestOnly: true } },
    { path: '/setup', name: 'setup', component: () => import('@/views/SetupView.vue'), meta: { guestOnly: true } },
    {
      // Everything behind the login lives inside the shared shell (header + nav).
      path: '/',
      component: () => import('@/layouts/AppShell.vue'),
      meta: { requiresAuth: true },
      children: [
        { path: '', redirect: { name: 'dashboard' } },
        { path: 'dashboard', name: 'dashboard', component: () => import('@/views/DashboardView.vue') },
        { path: 'calendar', name: 'calendar', component: () => import('@/views/CalendarView.vue') },
        { path: 'nutrition', name: 'nutrition', component: () => import('@/views/NutritionView.vue') },
        { path: 'gym', name: 'gym', component: () => import('@/views/GymView.vue') },
        // Briefcase (Excel files) is a desktop thing: not in the phone app.
        isNative
          ? { path: 'briefcase', redirect: { name: 'dashboard' } }
          : { path: 'briefcase', name: 'briefcase', component: () => import('@/views/BriefcaseView.vue') },
        { path: 'coach', name: 'coach', component: () => import('@/views/CoachView.vue') },
        { path: 'habits', name: 'habits', component: () => import('@/views/HabitsView.vue') },
        { path: 'quests', name: 'quests', component: () => import('@/views/QuestBuilderView.vue') },
        { path: 'account', name: 'account', component: () => import('@/views/AccountView.vue') },
      ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
})

// Navigation guard: runs before every page change.
router.beforeEach(async (to) => {
  const auth = useAuthStore()
  if (!auth.loaded) await auth.fetchUser()

  // Phone app with a token, but the server did not answer: not signed out, just offline.
  // Stay on the page; App.vue shows the "can't connect" screen and reloads when it is back.
  if (to.meta.requiresAuth && !auth.user && auth.unreachable) {
    window.dispatchEvent(new Event('mayhem:resume'))
    return true
  }
  if (to.meta.requiresAuth && !auth.user) {
    return isNative ? { name: signIn } : { name: signIn, query: { redirect: to.fullPath } }
  }
  if (to.meta.guestOnly && auth.user) {
    return { name: 'dashboard' }
  }
  // The setup page is only for the app.
  if (to.name === 'setup' && !isNative) return { name: 'login' }
})

export default router
