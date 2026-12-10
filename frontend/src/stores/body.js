import { ref } from 'vue'
import { defineStore } from 'pinia'
import { api } from '@/lib/api'

// Body tracking: weigh-ins with a smoothed trend, a goal weight and tape measurements.
export const useBodyStore = defineStore('body', () => {
  const data = ref(null) // { goal_weight, latest, trend, weights, logs }

  async function load() {
    data.value = await api.get('/body')
    return data.value
  }
  /** Save some measures for a day; a null clears that measure. */
  async function log(date, values) {
    data.value = await api.put(`/body/${date}`, values)
  }
  async function remove(date) {
    data.value = await api.delete(`/body/${date}`)
  }
  async function setGoal(goal_weight) {
    data.value = await api.put('/body/goal', { goal_weight })
  }
  function reset() {
    data.value = null
  }

  return { data, load, log, remove, setGoal, reset }
})
