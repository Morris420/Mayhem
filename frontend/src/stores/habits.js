import { ref } from 'vue'
import { defineStore } from 'pinia'
import { api } from '@/lib/api'
import { useToastStore } from './toasts'

// Habits: the list with streaks and heatmaps (GET /api/habits), check-ins, editing.
export const useHabitsStore = defineStore('habits', () => {
  const data = ref(null) // { habits, today: { due, done }, options }

  async function load() {
    data.value = await api.get('/habits')
    return data.value
  }

  async function save(payload, id = null) {
    data.value = id ? await api.put(`/habits/${id}`, payload) : await api.post('/habits', payload)
  }

  async function remove(id) {
    data.value = await api.delete(`/habits/${id}`)
  }

  async function reorder(ids) {
    data.value = await api.put('/habits/order', { ids })
  }

  /**
   * Check in. Without `count`: one more (a tap). The screen updates at once and the server's
   * answer (streaks, heatmap) replaces it; on failure the old state comes back.
   */
  async function check(habit, { count = null, date = null } = {}) {
    const toasts = useToastStore()
    const before = JSON.parse(JSON.stringify(data.value))
    const h = data.value?.habits.find((x) => x.id === habit.id)
    if (h && !date) {
      const next = count ?? h.today.count + 1
      h.today.count = next
      h.today.done = next >= h.target
    }
    try {
      const res = await api.post(`/habits/${habit.id}/check`, {
        ...(count !== null && { count }),
        ...(date && { date }),
      })
      const wasDone = before?.habits.find((x) => x.id === habit.id)?.today.done
      data.value = res
      const now = res.habits.find((x) => x.id === habit.id)
      if (!date && now?.today.done && !wasDone) {
        const streak = now.streak > 1 ? ` · ${now.streak} day streak` : ''
        toasts.push({
          title: 'Habit done',
          message: `${now.name}${streak}`,
          kind: 'success',
          icon: now.icon,
        })
      }
      toasts.announceUnlocked(res.unlocked)
      toasts.announceSkills(res.skill_level_ups)
      return res
    } catch (e) {
      data.value = before
      throw e
    }
  }

  function reset() {
    data.value = null
  }

  return { data, load, save, remove, reorder, check, reset }
})
