// Habits: colours, suggestions and small helpers shared by the page, the dashboard and the calendar.

// Tailwind needs whole class names in the source, so every colour is spelled out.
export const HABIT_COLORS = {
  cyan: {
    hex: '#22d3ee',
    text: 'text-cyan-300',
    soft: 'bg-cyan-400/15',
    ring: 'border-cyan-400/60',
    solid: 'bg-cyan-400',
  },
  violet: {
    hex: '#a78bfa',
    text: 'text-violet-300',
    soft: 'bg-violet-400/15',
    ring: 'border-violet-400/60',
    solid: 'bg-violet-400',
  },
  emerald: {
    hex: '#34d399',
    text: 'text-emerald-300',
    soft: 'bg-emerald-400/15',
    ring: 'border-emerald-400/60',
    solid: 'bg-emerald-400',
  },
  amber: {
    hex: '#fbbf24',
    text: 'text-amber-300',
    soft: 'bg-amber-400/15',
    ring: 'border-amber-400/60',
    solid: 'bg-amber-400',
  },
  rose: {
    hex: '#fb7185',
    text: 'text-rose-300',
    soft: 'bg-rose-400/15',
    ring: 'border-rose-400/60',
    solid: 'bg-rose-400',
  },
  sky: {
    hex: '#38bdf8',
    text: 'text-sky-300',
    soft: 'bg-sky-400/15',
    ring: 'border-sky-400/60',
    solid: 'bg-sky-400',
  },
  lime: {
    hex: '#a3e635',
    text: 'text-lime-300',
    soft: 'bg-lime-400/15',
    ring: 'border-lime-400/60',
    solid: 'bg-lime-400',
  },
  orange: {
    hex: '#fb923c',
    text: 'text-orange-300',
    soft: 'bg-orange-400/15',
    ring: 'border-orange-400/60',
    solid: 'bg-orange-400',
  },
}

export const habitColor = (name) => HABIT_COLORS[name] ?? HABIT_COLORS.cyan

// One tap to a sensible habit. Skill slugs match the server's skills.
export const HABIT_SUGGESTIONS = [
  {
    name: 'Drink water',
    icon: 'droplet',
    color: 'sky',
    target: 8,
    unit: 'glasses',
    skill: 'stamina',
  },
  { name: 'Read 20 min', icon: 'book', color: 'violet', target: 1, unit: null, skill: 'literacy' },
  {
    name: 'In bed by 23:30',
    icon: 'moon',
    color: 'violet',
    target: 1,
    unit: null,
    skill: 'discipline',
  },
  {
    name: 'Walk 10k steps',
    icon: 'footprints',
    color: 'emerald',
    target: 1,
    unit: null,
    skill: 'stamina',
  },
  { name: 'Take vitamins', icon: 'pill', color: 'amber', target: 1, unit: null, skill: 'stamina' },
  { name: 'Stretch 10 min', icon: 'leaf', color: 'lime', target: 1, unit: null, skill: 'strength' },
  { name: 'Meditate', icon: 'brain', color: 'cyan', target: 10, unit: 'min', skill: 'faith' },
  {
    name: 'No phone in bed',
    icon: 'phone-off',
    color: 'rose',
    target: 1,
    unit: null,
    skill: 'discipline',
  },
  { name: 'Journal', icon: 'pen', color: 'orange', target: 1, unit: null, skill: 'intellect' },
]

/** "8 glasses", "10 min", or nothing for a simple yes/no habit. */
export function targetText(h) {
  if (h.target <= 1) return ''
  return `${h.target}${h.unit ? ' ' + h.unit : '×'}`
}

/** Local YYYY-MM-DD for a Date. */
export function isoDate(d) {
  const z = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${z(d.getMonth() + 1)}-${z(d.getDate())}`
}
