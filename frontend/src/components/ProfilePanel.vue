<script setup>
import { computed, reactive, ref } from 'vue'
import AppIcon from './AppIcon.vue'
import SystemPanel from './SystemPanel.vue'
import UserAvatar from './UserAvatar.vue'
import { api, ApiError, describeError } from '@/lib/api'
import { useAuthStore } from '@/stores/auth'
import { useGameStore } from '@/stores/game'
import { useToastStore } from '@/stores/toasts'

// Edit your name, guild/title, a one-line bio and your profile picture.
const auth = useAuthStore()
const game = useGameStore()
const toasts = useToastStore()

const form = reactive({ username: auth.user?.username ?? '', guild: auth.user?.guild ?? '', bio: auth.user?.bio ?? '' })
const errors = ref({})
const error = ref('')
const saving = ref(false)
const uploading = ref(false)
const fileInput = ref(null)

const dirty = computed(
  () => form.username.trim() !== auth.user?.username || form.guild.trim() !== (auth.user?.guild ?? '') || form.bio.trim() !== (auth.user?.bio ?? ''),
)

/** Everywhere that shows you (header, dashboard banner) gets the new version. */
function apply(user) {
  auth.user = user
  if (game.dashboard?.user) game.dashboard.user = { ...game.dashboard.user, ...user }
}

async function save() {
  errors.value = {}
  error.value = ''
  saving.value = true
  try {
    const res = await api.put('/profile', { username: form.username.trim(), guild: form.guild.trim(), bio: form.bio.trim() })
    apply(res.data)
    Object.assign(form, { username: res.data.username, guild: res.data.guild, bio: res.data.bio ?? '' })
    toasts.push({ title: 'Profile saved', kind: 'success', icon: 'check' })
  } catch (e) {
    if (e instanceof ApiError && e.status === 422) errors.value = e.errors
    else error.value = describeError(e)
  } finally {
    saving.value = false
  }
}

/**
 * Phone photos are several MB: cut a centred square and shrink it to 512 px JPEG first.
 * Falls back to the original file if the browser cannot decode it.
 */
async function shrink(file, size = 512) {
  try {
    const img = await createImageBitmap(file)
    const side = Math.min(img.width, img.height)
    const canvas = document.createElement('canvas')
    canvas.width = canvas.height = Math.min(size, side)
    canvas.getContext('2d').drawImage(img, (img.width - side) / 2, (img.height - side) / 2, side, side, 0, 0, canvas.width, canvas.height)
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.86))
    return blob ? new File([blob], 'avatar.jpg', { type: 'image/jpeg' }) : file
  } catch {
    return file
  }
}

async function upload(event) {
  const file = event.target.files?.[0]
  event.target.value = '' // picking the same file again should still trigger
  if (!file) return
  error.value = ''
  uploading.value = true
  try {
    const body = new FormData()
    body.append('avatar', await shrink(file))
    apply((await api.post('/profile/avatar', body)).data)
  } catch (e) {
    error.value = e instanceof ApiError && e.errors.avatar ? e.errors.avatar[0] : describeError(e)
  } finally {
    uploading.value = false
  }
}

async function removeAvatar() {
  try {
    apply((await api.delete('/profile/avatar')).data)
  } catch (e) {
    error.value = describeError(e)
  }
}

const input =
  'w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400 focus:outline-none'
const label = 'mb-1 block text-xs font-medium text-slate-400'
</script>

<template>
  <SystemPanel title="Profile" icon="user">
    <div class="space-y-4">
      <!-- picture -->
      <div class="flex items-center gap-4">
        <UserAvatar :user="auth.user" class="h-20 w-20 text-2xl" />
        <div class="flex flex-wrap gap-2">
          <button type="button" :disabled="uploading" class="flex items-center gap-1.5 rounded-lg border border-slate-700 px-3 py-1.5 text-sm text-slate-200 hover:border-slate-500 disabled:opacity-50" @click="fileInput.click()">
            <AppIcon name="image" class="h-4 w-4" /> {{ uploading ? 'Uploading…' : auth.user?.avatar_url ? 'Change photo' : 'Add photo' }}
          </button>
          <button v-if="auth.user?.avatar_url" type="button" class="rounded-lg px-3 py-1.5 text-sm text-slate-500 hover:text-red-300" @click="removeAvatar">Remove</button>
          <input ref="fileInput" type="file" accept="image/*" class="hidden" @change="upload" />
        </div>
      </div>

      <form class="space-y-3" @submit.prevent="save">
        <div>
          <label for="pf-name" :class="label">Name</label>
          <input id="pf-name" v-model="form.username" type="text" maxlength="20" autocapitalize="none" autocomplete="off" spellcheck="false" :class="input" />
          <p v-if="errors.username" class="mt-1 text-xs text-red-300">{{ errors.username[0] }}</p>
          <p v-else class="mt-1 text-xs text-slate-500">3-20 characters: letters, numbers, - and _. Also what you log in with on the web.</p>
        </div>
        <div>
          <label for="pf-guild" :class="label">Guild / title</label>
          <input id="pf-guild" v-model="form.guild" type="text" maxlength="40" placeholder="Solo Hunter" :class="input" />
          <p v-if="errors.guild" class="mt-1 text-xs text-red-300">{{ errors.guild[0] }}</p>
        </div>
        <div>
          <label for="pf-bio" :class="label">About you <span class="text-slate-600">(one line, optional)</span></label>
          <input id="pf-bio" v-model="form.bio" type="text" maxlength="160" placeholder="e.g. Training for my first 100 kg bench" :class="input" />
          <p v-if="errors.bio" class="mt-1 text-xs text-red-300">{{ errors.bio[0] }}</p>
        </div>

        <p v-if="error" role="alert" class="rounded-lg border border-red-500/40 bg-red-950/40 px-3 py-2 text-sm text-red-300">{{ error }}</p>

        <button type="submit" :disabled="!dirty || saving || form.username.trim().length < 3" class="rounded-lg bg-cyan-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-cyan-400 disabled:opacity-40">
          {{ saving ? 'Saving…' : 'Save profile' }}
        </button>
      </form>
    </div>
  </SystemPanel>
</template>
