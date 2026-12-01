import { ref } from 'vue'
import { defineStore } from 'pinia'
import { api } from '@/lib/api'
import { toISO } from '@/lib/tiers'
import { useToastStore } from './toasts'

// Calories + protein for one day at a time (today by default).
export const useNutritionStore = defineStore('nutrition', () => {
  const data = ref(null)
  const date = ref(toISO(new Date()))

  async function load(d = date.value) {
    date.value = d
    data.value = await api.get(`/nutrition?date=${d}`)
  }

  async function setGoals(goals) {
    data.value = await api.put('/nutrition/goals', { ...goals, date: date.value })
  }

  async function addEntry(payload) {
    data.value = await api.post('/nutrition/entries', { ...payload, date: date.value })
    useToastStore().announceUnlocked(data.value.unlocked)
    useToastStore().announceSkills(data.value.skill_level_ups)
  }

  async function updateEntry(id, grams) {
    data.value = await api.put(`/nutrition/entries/${id}`, { grams })
    useToastStore().announceUnlocked(data.value.unlocked)
    useToastStore().announceSkills(data.value.skill_level_ups)
  }

  // My meals: meals you eat often, with their totals worked out once.
  async function saveMeal(payload, id = null) {
    const body = { ...payload, date: date.value }
    data.value = id ? await api.put(`/nutrition/meals/${id}`, body) : await api.post('/nutrition/meals', body)
  }

  async function deleteMeal(id) {
    data.value = await api.delete(`/nutrition/meals/${id}?date=${date.value}`)
  }

  async function logMeal(meal, portions = 1) {
    data.value = await api.post(`/nutrition/meals/${meal.id}/log`, { portions, date: date.value })
    useToastStore().push({ title: 'Added', message: `${meal.name} · ${Math.round(meal.kcal * portions)} kcal`, kind: 'success', icon: 'utensils' })
    useToastStore().announceUnlocked(data.value.unlocked)
    useToastStore().announceSkills(data.value.skill_level_ups)
  }

  // Daily checklist: vitamins, fruit, vegetables... (extras, they don't change "goal hit")
  async function check(id, done) {
    data.value = await api.put(`/nutrition/checklist/${id}`, { done, date: date.value })
  }

  async function addChecklistItem(name) {
    data.value = await api.post('/nutrition/checklist', { name, date: date.value })
  }

  async function removeChecklistItem(id) {
    data.value = await api.delete(`/nutrition/checklist/${id}?date=${date.value}`)
  }

  async function deleteEntry(id) {
    data.value = await api.delete(`/nutrition/entries/${id}`)
  }

  function reset() {
    data.value = null
    date.value = toISO(new Date())
  }

  return { data, date, load, setGoals, addEntry, updateEntry, deleteEntry, saveMeal, deleteMeal, logMeal, check, addChecklistItem, removeChecklistItem, reset }
})
