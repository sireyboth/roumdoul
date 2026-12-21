// The single source of truth for the editor's step progress.
//
// Pure function: no DOM, no translations. invitationEditor.js calls it once per change and paints the laptop /
// tablet stepper, the phone bar, the «All steps» sheet and the aria summary from the one result — progress is
// never computed anywhere else.
//
// status of a step:
//   "done"       every required field is filled (a step with no required field is done once the customer has
//                passed it with «Next» — `doneIds` — and Share once the invitation is published)
//   "incomplete" started (a required field was filled or edited, or the customer visited and left it) but a
//                required field is empty
//   "current"    the step on screen, nothing typed in it yet
//   "todo"       not started
// `current` is also a separate flag, so the step on screen keeps its ring / aria-current whatever its status.

/** True when a stored value counts as «filled in». */
export const hasValue = (v) => (Array.isArray(v) ? v.length > 0 : typeof v === 'string' ? v.trim().length > 0 : !!v)

/** The required fields of a step that apply right now (not locked by the plan, not hidden by a switch). */
export function requiredFields(step, fields, isVisible = () => true) {
  return step.fields.map((k) => fields[k]).filter((f) => f && f.required && !f.locked && isVisible(f))
}

/**
 * @param {object}   o
 * @param {Array}    o.steps      cfg.steps
 * @param {object}   o.fields     cfg.fields (key → definition)
 * @param {object}   o.values     current values
 * @param {Set}      o.doneIds    steps passed with «Next» (only matters for steps with nothing required)
 * @param {Set}      o.startedIds steps the customer visited and left, or typed in
 * @param {*}        o.currentId  id of the step on screen
 * @param {Function} [o.isVisible] (field) → bool, for fields shown only when a switch is on
 */
export function computeProgress({ steps, fields, values, doneIds, startedIds, currentId, isVisible }) {
  const filledField = (f) => (f.keys || [f.key]).some((k) => hasValue(values[k]))

  const list = steps.map((s, i) => {
    const required = requiredFields(s, fields, isVisible)
    const requiredFilled = required.filter(filledField).length
    const complete = required.length ? requiredFilled === required.length : doneIds.has(s.id)
    const current = s.id === currentId
    const started = startedIds.has(s.id) || requiredFilled > 0

    let status = 'todo'
    if (complete) status = 'done'
    else if (required.length && started) status = 'incomplete'
    else if (current) status = 'current'

    return { id: s.id, index: i, status, current, required: required.length, requiredFilled }
  })

  const total = list.length
  const doneCount = list.filter((s) => s.status === 'done').length
  const percent = total ? Math.round((doneCount / total) * 100) : 0
  const currentIndex = Math.max(0, list.findIndex((s) => s.current))

  return { steps: list, total, doneCount, percent, currentIndex }
}

/** The first step before `targetIndex` that still lacks a required field, or null when the way is clear. */
export function firstBlocking(progress, targetIndex) {
  return progress.steps.slice(0, targetIndex).find((s) => s.required > 0 && s.requiredFilled < s.required) || null
}
