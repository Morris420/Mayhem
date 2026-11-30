// Body parts must match the backend's Exercise::BODY_PARTS - and this is also the order
// exercises are listed in (push muscles, pull muscles, legs, the rest).
// 'arms' is the old catch-all from before biceps/triceps; it shows on push and pull days.
export const BODY_PARTS = ['chest', 'shoulders', 'triceps', 'back', 'biceps', 'arms', 'legs', 'core', 'cardio']

export const BODY_PART_LABEL = {
  chest: 'Chest',
  shoulders: 'Shoulders',
  triceps: 'Triceps',
  back: 'Back',
  biceps: 'Biceps',
  arms: 'Arms',
  legs: 'Legs',
  core: 'Core',
  cardio: 'Cardio',
}

/** [{ part, items }] in BODY_PARTS order, empty groups left out. */
export function groupByPart(exercises) {
  return BODY_PARTS.map((part) => ({ part, items: exercises.filter((e) => e.body_part === part) })).filter((g) => g.items.length)
}

/** "62.5" / "60" - no trailing zeros. */
export function fmtWeight(n) {
  if (n === null || n === undefined) return '—'
  return Number.isInteger(n) ? String(n) : String(+n.toFixed(2))
}
