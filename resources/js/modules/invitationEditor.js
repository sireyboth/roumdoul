// The step-by-step invitation editor (page: resources/views/dashboard/invitation-editor.blade.php).
//
// Everything on screen is drawn from #ed-config, built on the server by App\Support\Invitations\EditorSchema:
// the steps, every field of this template (type, labels, limits, ★ lock, required…) and the stored values.
// Values are saved to `invitations.field_values` exactly as the dashboard's tabs do, by autosave
// (PATCH …/edit/values, see InvitationEditorController::values) — this file only changes the layout.
//
// Sections: helpers · state · saving · uploads · field renderers · steps · share step · live preview · events.

import { computeProgress, firstBlocking } from '../editor/progress.js'
import { fillSlots, showPhotoUrl, clearPhoto, applySwitch, setAccent, showDressColors, highlight, start } from './livePreview.js'

const cfg = JSON.parse(document.getElementById('ed-config').textContent)
const $ = (id) => document.getElementById(id)
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]))
const csrf = document.querySelector('meta[name="csrf-token"]').content

/** A UI string through the translation system (the server put the translated strings in cfg.i18n). */
const t = (s, vars = {}) => String(cfg.i18n[s] ?? s).replace(/:(\w+)/g, (m, k) => (k in vars ? vars[k] : m))

// ---------------------------------------------------------------------------------------------
// State
// ---------------------------------------------------------------------------------------------

const F = cfg.fields // key → field definition
const STEPS = cfg.steps
const V = cfg.values // current values, edited in place
const media = cfg.media // stored path → public URL
const smallPhotos = new Set() // paths of photos narrower than the recommended width (this session)
let version = cfg.version
let cur = STEPS[0].id
let E = {} // errors by field key
const pending = new Set() // field keys changed and not yet saved
let inFlight = false
let saveTimer = null
let lastSavedAt = 0
let conflict = false
let undo = null // { index, path, caption } — the last removed gallery photo, for 5 seconds
let undoTimer = null
let musicMode = V.music_file || !F.music?.keys?.includes('music_url') ? 'file' : V.music_url ? 'link' : 'file'
const moreOpen = {}
const doneKey = 'roumdoul:editor-done:' + cfg.invitation
let done = new Set() // steps passed with «Next» (only steps with nothing required rely on it, see editor/progress.js)
const started = new Set() // steps the customer typed in or visited and left, this session
let P = null // the progress, from computeProgress() — recalculated by updateProgress(), the only place it is computed
try { done = new Set(JSON.parse(localStorage.getItem(doneKey) || '[]')) } catch (e) { /* storage unavailable */ }

const filled = (v) => (Array.isArray(v) ? v.length > 0 : typeof v === 'string' ? v.trim().length > 0 : !!v)
const isToggleOn = (v) => v === true || v === 1 || v === '1'

/** Is this field shown right now? (`show_if` points at a switch, or at a field that must be filled in.) */
const visible = (f) => !f.show_if || (F[f.show_if]?.type === 'toggle' ? isToggleOn(V[f.show_if]) : filled(V[f.show_if]))

const stepFields = (stepId) => STEPS.find((s) => s.id === stepId).fields.map((k) => F[k])
const SHARE = STEPS[STEPS.length - 1].id

const km = ['០', '១', '២', '៣', '៤', '៥', '៦', '៧', '៨', '៩']
const kn = (s) => String(s).replace(/\d/g, (d) => km[d])
const months = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ']
const days = ['អាទិត្យ', 'ច័ន្ទ', 'អង្គារ', 'ពុធ', 'ព្រហស្បតិ៍', 'សុក្រ', 'សៅរ៍']
/** «ថ្ងៃសៅរ៍ ទី១៦ ខែមករា ឆ្នាំ២០២៧» */
function khDate(v) {
  if (!v) return ''
  const d = new Date(String(v).slice(0, 10) + 'T00:00')
  return isNaN(d) ? '' : 'ថ្ងៃ' + days[d.getDay()] + ' ទី' + kn(d.getDate()) + ' ខែ' + months[d.getMonth()] + ' ឆ្នាំ' + kn(d.getFullYear())
}
/** A stored `2030-01-01 17:00:00` or `…T17:00` as the value a datetime-local input takes. */
const dtLocal = (v) => (v ? String(v).replace(' ', 'T').slice(0, 16) : '')
const label = (f) => (cfg.locale === 'km' ? f.label_km || f.label_en : f.label_en)
const help = (f) => (cfg.locale === 'km' ? f.help_km || f.help_en : f.help_en) || ''

// ---------------------------------------------------------------------------------------------
// Saving (autosave)
// ---------------------------------------------------------------------------------------------

function setStatus(kind, text, retry = false) {
  const el = $('saved')
  el.className = kind === 'saving' ? 'is-saving' : kind === 'error' ? 'is-error' : ''
  const icon = kind === 'saving' ? 'ti-loader-2' : kind === 'error' ? 'ti-alert-triangle' : 'ti-cloud-check'
  el.innerHTML = '<i class="ti ' + icon + '"></i> <span class="saved-t">' + esc(text) + '</span>' + (retry ? ' <button type="button" id="retry">' + esc(t('Retry')) + '</button>' : '')
}

/** A field changed: remember it, and save ~1.5 s after the last keystroke. */
function changed(...keys) {
  keys.forEach((k) => { pending.add(k); syncPreview(k); if (F[k]) started.add(F[k].step) })
  updateProgress()
  setStatus('saving', t('Saving…'))
  clearTimeout(saveTimer)
  saveTimer = setTimeout(save, 1500)
}

function payload() {
  const values = {}
  pending.forEach((k) => {
    values[k] = V[k] === undefined ? null : V[k]
  })
  // the captions are stored with the gallery: whenever one changes, send both
  if (pending.has('photo_gallery') || pending.has('photo_captions')) {
    values.photo_gallery = V.photo_gallery || []
    values.photo_captions = V.photo_captions || []
  }
  return values
}

async function save() {
  if (inFlight || conflict) return
  if (pending.size === 0) return
  clearTimeout(saveTimer)
  inFlight = true
  const sent = [...pending]
  const values = payload()
  sent.forEach((k) => pending.delete(k))

  try {
    const res = await fetch(cfg.urls.values, {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify({ values, version }),
    })
    if (res.status === 409) {
      conflict = true
      const body = await res.json().catch(() => ({}))
      version = body.version || version
      showConflict()
      return
    }
    if (res.status === 419) throw new Error(t('Your session has expired. Please reload the page (unsaved changes may be lost).'))
    if (!res.ok) throw new Error(t('Something went wrong. Please try again in a moment.'))
    const body = await res.json()
    version = body.version
    sent.forEach((k) => delete E[k])
    Object.entries(body.errors || {}).forEach(([k, msg]) => {
      E[k] = msg
    })
    lastSavedAt = Date.now()
    if (Object.keys(body.errors || {}).length) {
      setStatus('error', t('Some fields need fixing — they were not saved.'))
      showErrors(Object.keys(body.errors))
    } else {
      setStatus('ok', t('Saved just now'))
    }
  } catch (err) {
    sent.forEach((k) => pending.add(k)) // keep them for Retry
    setStatus('error', navigator.onLine === false ? t("You're offline — changes can't be saved until you reconnect.") : err.message || t('Could not save.'), true)
  } finally {
    inFlight = false
    if (pending.size && !conflict && $('retry') === null) {
      saveTimer = setTimeout(save, 400)
    }
  }
}

function showConflict() {
  const b = $('banner')
  b.hidden = false
  b.innerHTML = '<div><i class="ti ti-alert-triangle"></i><span>' + esc(t('This invitation was changed in another window, so your last edit was not saved.')) + '</span><button type="button" class="btn sm" id="reload">' + esc(t('Reload')) + '</button></div>'
  setStatus('error', t('Not saved'))
}

/** Marks the fields the server refused, under their inputs (and opens «More options» if they sit in it). */
function showErrors(keys) {
  keys.forEach((k) => {
    const f = F[k]
    if (f && f.more) moreOpen[f.step] = true
  })
  if (keys.length && F[keys[0]]) {
    const f = F[keys[0]]
    if (f.step !== cur) go(f.step)
    else render()
    scrollToField(keys[0])
  }
}

function scrollToField(key) {
  const el = document.getElementById('fld-' + key)
  if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' })
}

window.addEventListener('beforeunload', (e) => {
  if (pending.size || inFlight) {
    e.preventDefault()
    e.returnValue = ''
  }
})
window.addEventListener('online', () => pending.size && save())

// ---------------------------------------------------------------------------------------------
// Uploads (photos are shrunk in the browser first, then sent one by one)
// ---------------------------------------------------------------------------------------------

/** Reads the picture, scales it to at most cfg.limits.resizeEdge px and re-encodes it (GIFs are sent as they are). */
function prepareImage(file) {
  return new Promise((resolve, reject) => {
    const url = URL.createObjectURL(file)
    const img = new Image()
    img.onload = () => {
      const width = img.naturalWidth
      URL.revokeObjectURL(url)
      if (file.type === 'image/gif') return resolve({ blob: file, width, name: file.name })
      const scale = Math.min(1, cfg.limits.resizeEdge / Math.max(img.naturalWidth, img.naturalHeight))
      const canvas = document.createElement('canvas')
      canvas.width = Math.round(img.naturalWidth * scale)
      canvas.height = Math.round(img.naturalHeight * scale)
      canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height)
      const type = file.type === 'image/png' || file.type === 'image/webp' ? 'image/webp' : 'image/jpeg'
      canvas.toBlob((blob) => resolve({ blob: blob && blob.size < file.size ? blob : file, width, name: file.name }), type, 0.85)
    }
    img.onerror = () => {
      URL.revokeObjectURL(url)
      reject(new Error(t('":name" is not a JPG, PNG, WebP or GIF photo.', { name: file.name })))
    }
    img.src = url
  })
}

async function sendFile(url, key, blob, name) {
  const form = new FormData()
  form.append('file', blob, name)
  form.append('key', key)
  const res = await fetch(url, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: form })
  const body = await res.json().catch(() => ({}))
  if (!res.ok) {
    const msg = body.errors ? Object.values(body.errors).flat()[0] : body.message
    throw new Error(msg || (res.status === 413 ? t('The file is too large. Please use a smaller photo.') : t('The upload failed. Please try again.')))
  }
  return body
}

async function uploadPhoto(key, file) {
  if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type)) throw new Error(t('":name" is not a JPG, PNG, WebP or GIF photo.', { name: file.name }))
  if (file.type === 'image/gif' && file.size > cfg.limits.gifMb * 1048576) throw new Error(t('":name" is too big. GIFs can be at most :max MB.', { name: file.name, max: cfg.limits.gifMb }))
  const { blob, width, name } = await prepareImage(file)
  if (blob.size > cfg.limits.photoMb * 1048576) throw new Error(t('Each photo can be at most :mb MB.', { mb: cfg.limits.photoMb }))
  const body = await sendFile(cfg.urls.upload, key, blob, name)
  media[body.path] = body.url
  if (width < cfg.limits.minWidth) smallPhotos.add(body.path)
  return body.path
}

async function onFiles(key, files) {
  const f = F[key]
  const list = [...files]
  if (!list.length) return
  delete E[key]
  const gallery = f.type === 'gallery'
  const room = gallery ? f.max - (V[key] || []).length : 1
  if (gallery && room <= 0) {
    E[key] = t('The gallery is full — remove a photo first.')
    return render()
  }
  let use = list.slice(0, room)
  if (gallery && list.length > room) E[key] = t('You picked :count photos, but only :room more fit in the gallery.', { count: list.length, room })
  let failed = 0
  let lastError = ''
  for (let i = 0; i < use.length; i++) {
    setStatus('saving', use.length > 1 ? t('Uploading :n of :total…', { n: i + 1, total: use.length }) : t('Uploading…'))
    try {
      const path = await uploadPhoto(key, use[i])
      if (gallery) {
        V[key] = [...(V[key] || []), path]
        V.photo_captions = [...(V.photo_captions || []), '']
        changed('photo_gallery', 'photo_captions')
      } else {
        V[key] = path
        changed(key)
      }
      render()
    } catch (err) {
      failed++
      lastError = err.message
    }
  }
  if (failed) E[key] = use.length > 1 ? t(":failed of :count photos couldn't be uploaded — please try those again.", { failed, count: use.length }) + ' ' + lastError : lastError
  if (failed) setStatus('error', t('Upload failed'))
  render()
}

async function onSong(file) {
  const key = 'music_file'
  delete E[key]
  if (!/\.(mp3|m4a|aac|mp4)$/i.test(file.name) && !/^audio\//.test(file.type)) {
    E[key] = t('":name" is not an MP3 or M4A audio file.', { name: file.name })
    return render()
  }
  if (file.size > cfg.limits.audioMb * 1048576) {
    E[key] = t('":name" is :mb MB — audio files can be at most :max MB (≈ a 10-minute song). Please use a shorter song or a 128 kbps MP3.', { name: file.name, mb: (file.size / 1048576).toFixed(1), max: cfg.limits.audioMb })
    return render()
  }
  setStatus('saving', t('Uploading…'))
  try {
    const body = await sendFile(cfg.urls.audio, key, file, file.name)
    media[body.path] = body.url
    V[key] = body.path
    V.music_name = body.name
    changed(key)
  } catch (err) {
    E[key] = err.message
    setStatus('error', t('Upload failed'))
  }
  render()
}

// ---------------------------------------------------------------------------------------------
// Field renderers
// ---------------------------------------------------------------------------------------------

const SHAPE_CSS = {
  arch: 'width:110px;height:136px;border-radius:55px 55px 10px 10px',
  circle: 'width:96px;height:96px;border-radius:50%',
  square: 'width:110px;height:110px;border-radius:12px',
}
const SHAPE_HINT = {
  arch: 'Arch shape. A portrait photo of you both works best.',
  circle: 'Circle. A face close-up works best.',
  square: 'Square image.',
}
const ACCENT_SWATCHES = ['#B8862B', '#8E1B3A', '#C2547A', '#1E7A55', '#2F5F9E', '#5B3E8E']

const attrs = (f) => 'id="f-' + f.key + '" data-k="' + f.key + '"'

function labelHtml(f) {
  const both = f.label_km && f.label_km !== f.label_en
  return (
    '<label class="lbl" for="f-' + f.key + '">' +
    (both ? '<span>' + esc(f.label_km) + '</span><span class="en">' + esc(f.label_en) + '</span>' : '<span>' + esc(f.label_en) + '</span>') +
    (f.required ? '<span class="req" aria-hidden="true">*</span><span class="sr" style="position:absolute;left:-9999px">' + esc(t('required')) + '</span>' : '') +
    (f.premium ? '<span class="pb">★ ' + esc(t('Premium')) + '</span>' : '') +
    '</label>'
  )
}

function counterHtml(f) {
  if (f.type === 'lines') return '<p class="hint" id="c-' + f.key + '"></p>'
  return f.design_max && (f.type === 'text' || f.type === 'textarea') ? '<p class="hint" id="c-' + f.key + '"></p>' : ''
}

function updateCounter(key) {
  const f = F[key]
  const c = $('c-' + key)
  if (!f || !c) return
  const v = String(V[key] || '')
  if (f.type === 'lines') {
    const n = v.split('\n').filter((s) => s.trim()).length
    c.textContent = t(':n lines', { n })
    return
  }
  const n = [...v].length
  const max = f.design_max
  c.className = 'hint' + (n > max ? ' over' : n > max * 0.8 ? ' warn' : '')
  c.textContent = n > max ? t(':n / :max · too long for this design, it may get cut off', { n, max }) : t(':n / :max characters fit the design', { n, max })
}

function imageControl(f) {
  const path = V[f.key]
  const url = path ? media[path] : ''
  const shape = f.shape || 'square'
  const small = path && smallPhotos.has(path)
  return (
    '<div class="img-row"><label class="drop' + (url ? ' filled' : '') + '" style="' + SHAPE_CSS[shape] + (url ? ';background-image:url(' + esc(url) + ')' : '') + '">' +
    (url ? '' : '<i class="ti ti-photo-plus"></i>' + esc(t('Add photo'))) +
    '<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-file="' + f.key + '" hidden></label>' +
    '<div class="img-side">' +
    (url
      ? (small ? '<span style="color:var(--warn)"><i class="ti ti-alert-triangle"></i> ' + esc(t('Small photo, it may look blurry')) + '</span>' : '<span style="color:var(--ok)"><i class="ti ti-circle-check"></i> ' + esc(t('Looks good')) + '</span>') +
        '<span style="display:flex;gap:8px;flex-wrap:wrap"><label class="btn sm">' + esc(t('Replace')) + '<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" data-file="' + f.key + '" hidden></label>' +
        '<button type="button" class="btn sm danger" data-imgrm="' + f.key + '"><i class="ti ti-trash"></i> ' + esc(t('Remove')) + '</button></span>'
      : '<span style="color:var(--ink3)">' + esc(t(SHAPE_HINT[shape])) + '<br>' + esc(t('JPG or PNG, up to :mb MB.', { mb: cfg.limits.photoMb })) + '</span>') +
    '</div></div>'
  )
}

function galleryControl(f) {
  const g = V.photo_gallery || []
  const caps = V.photo_captions || []
  const hasCaps = true
  return (
    '<p class="hint" style="margin:-2px 0 10px">' + esc(t(':n / :max photos · drag or use the arrows to reorder · each photo has its own caption', { n: g.length, max: f.max })) + '</p>' +
    '<div class="gal">' +
    g.map((p, i) =>
      '<div><div class="gi" draggable="true" data-gi="' + i + '" style="background-image:url(' + esc(media[p] || '') + ')">' +
      '<span class="gn">' + (i + 1) + (smallPhotos.has(p) ? ' ⚠' : '') + '</span>' +
      '<button type="button" class="ib" style="top:4px;right:4px" data-grm="' + i + '" aria-label="' + esc(t('Remove')) + '"><i class="ti ti-x"></i></button>' +
      '<button type="button" class="ib" style="bottom:4px;left:4px' + (i === 0 ? ';opacity:.35' : '') + '" data-gmv="' + i + ':-1" aria-label="' + esc(t('Move left')) + '"' + (i === 0 ? ' disabled' : '') + '><i class="ti ti-arrow-left"></i></button>' +
      '<button type="button" class="ib" style="bottom:4px;right:4px' + (i === g.length - 1 ? ';opacity:.35' : '') + '" data-gmv="' + i + ':1" aria-label="' + esc(t('Move right')) + '"' + (i === g.length - 1 ? ' disabled' : '') + '><i class="ti ti-arrow-right"></i></button></div>' +
      (hasCaps ? '<input type="text" data-cap="' + i + '" value="' + esc(caps[i] || '') + '" maxlength="120" placeholder="' + esc(t('Caption')) + '" aria-label="' + esc(t('Caption for photo :n', { n: i + 1 })) + '">' : '') + '</div>').join('') +
    (g.length < f.max ? '<label class="drop" style="aspect-ratio:1;border-radius:10px"><i class="ti ti-photos"></i>' + esc(t('Add many')) + '<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple data-file="' + f.key + '" hidden></label>' : '') +
    '</div>' +
    (g.length ? '' : '<p class="hint">' + esc(t('Add your best moments. You can pick several at once.')) + '</p>')
  )
}

function musicControl(f) {
  const hasFile = f.keys.includes('music_file')
  const hasLink = f.keys.includes('music_url')
  const mode = hasFile && hasLink ? musicMode : hasFile ? 'file' : 'link'
  const name = V.music_file ? V.music_name || String(V.music_file).split('/').pop() : ''
  return (
    (hasFile && hasLink
      ? '<div class="tabs" role="tablist"><button type="button" role="tab" data-mode="file" class="' + (mode === 'file' ? 'on' : '') + '"><i class="ti ti-upload"></i> ' + esc(t('Upload a song')) + '</button><button type="button" role="tab" data-mode="link" class="' + (mode === 'link' ? 'on' : '') + '"><i class="ti ti-link"></i> ' + esc(t('Paste a link')) + '</button></div>'
      : '') +
    (mode === 'file'
      ? '<label class="drop" style="border-radius:10px;padding:16px;flex-direction:row;gap:10px;font-size:14px;width:100%"><i class="ti ti-music"></i>' +
        (name ? esc(name) + ' · ' + esc(t('tap to replace')) : esc(t('Choose MP3, M4A or AAC, up to :mb MB', { mb: cfg.limits.audioMb }))) +
        '<input type="file" accept="audio/mpeg,audio/mp4,audio/aac,audio/x-m4a,.mp3,.m4a,.aac" data-song="1" hidden></label>' +
        (V.music_file ? '<p style="margin:8px 0 0"><button type="button" class="btn sm danger" data-songrm="1"><i class="ti ti-trash"></i> ' + esc(t('Remove')) + '</button></p>' : '') +
        (E.music_file ? '<p class="err"><i class="ti ti-alert-circle"></i>' + esc(E.music_file) + '</p>' : '')
      : '<input id="f-music_url" data-k="music_url" type="url" inputmode="url" value="' + esc(V.music_url) + '" placeholder="https://youtu.be/…">' +
        (E.music_url ? '<p class="err"><i class="ti ti-alert-circle"></i>' + esc(E.music_url) + '</p>' : ''))
  )
}

function scheduleControl(f) {
  const rows = V.event_schedule || []
  return (
    rows.map((x, i) =>
      '<div class="row row-sch"><input type="time" data-sch="' + i + ':time" value="' + esc(x.time) + '" aria-label="' + esc(t('Time')) + '">' +
      '<input type="text" data-sch="' + i + ':label" value="' + esc(x.label) + '" maxlength="200" placeholder="ពិធីកាត់សក់" aria-label="' + esc(t('What happens')) + '">' +
      '<div class="row-btns"><button type="button" class="btn icon-btn" data-mv="sch:' + i + ':-1" aria-label="' + esc(t('Move up')) + '"><i class="ti ti-arrow-up"></i></button>' +
      '<button type="button" class="btn icon-btn" data-mv="sch:' + i + ':1" aria-label="' + esc(t('Move down')) + '"><i class="ti ti-arrow-down"></i></button>' +
      '<button type="button" class="btn icon-btn" data-rm="sch:' + i + '" aria-label="' + esc(t('Remove')) + '"><i class="ti ti-x"></i></button></div></div>').join('') +
    '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">' +
    (rows.length < f.max ? '<button type="button" class="btn sm" data-add="sch"><i class="ti ti-plus"></i> ' + esc(t('Add row')) + '</button>' : '') +
    (rows.length ? '' : '<button type="button" class="btn sm gold" data-add="schdef"><i class="ti ti-wand"></i> ' + esc(t('Use a typical Khmer wedding program')) + '</button>') +
    '</div><p class="hint">' + esc(t(':n / :max rows', { n: rows.length, max: f.max })) + '</p>'
  )
}

function storyControl(f) {
  const rows = V.story_chapters || []
  return (
    rows.map((x, i) =>
      '<div class="story"><div class="row row-story"><input type="text" data-st="' + i + ':title" value="' + esc(x.title) + '" maxlength="120" placeholder="' + esc(t('Chapter :n title', { n: i + 1 })) + '" aria-label="' + esc(t('Chapter :n title', { n: i + 1 })) + '">' +
      '<div class="row-btns"><button type="button" class="btn icon-btn" data-mv="st:' + i + ':-1" aria-label="' + esc(t('Move up')) + '"><i class="ti ti-arrow-up"></i></button>' +
      '<button type="button" class="btn icon-btn" data-mv="st:' + i + ':1" aria-label="' + esc(t('Move down')) + '"><i class="ti ti-arrow-down"></i></button>' +
      '<button type="button" class="btn icon-btn" data-rm="st:' + i + '" aria-label="' + esc(t('Remove')) + '"><i class="ti ti-x"></i></button></div></div>' +
      '<textarea rows="2" data-st="' + i + ':text" maxlength="600" placeholder="' + esc(t('What happened')) + '">' + esc(x.text) + '</textarea></div>').join('') +
    (rows.length < f.max ? '<button type="button" class="btn sm" data-add="st"><i class="ti ti-plus"></i> ' + esc(t('Add chapter')) + '</button>' : '') +
    '<p class="hint">' + esc(t(':n / :max chapters', { n: rows.length, max: f.max })) + '</p>'
  )
}

function accentControl() {
  const current = (V.accent_color || cfg.accentDefault || ACCENT_SWATCHES[0]).toLowerCase()
  const list = [...new Set([cfg.accentDefault, ...ACCENT_SWATCHES].filter(Boolean).map((c) => c.toLowerCase()))]
  const custom = !list.includes(current)
  return (
    '<div class="sw-row" role="group">' +
    list.map((c) => '<button type="button" class="sw' + (current === c ? ' on' : '') + '" data-color="' + c + '" aria-label="' + c + '" aria-pressed="' + (current === c) + '" style="background:' + c + '"></button>').join('') +
    '<label class="btn sm custom-colour"><input type="color" data-k="accent_color" value="' + current + '" aria-label="' + esc(t('Custom')) + '"> ' + esc(custom ? current : t('Custom')) + '</label></div>'
  )
}

const isLight = (hex) => {
  const n = parseInt(hex.slice(1), 16)
  const lin = (c) => ((c /= 255) <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4))
  return 0.2126 * lin(n >> 16) + 0.7152 * lin((n >> 8) & 255) + 0.0722 * lin(n & 255) > 0.5
}

function dressControl(f) {
  const sel = (V.dress_code_colors || []).map((c) => c.toLowerCase())
  const check = (hex) => '<i class="ti ti-check" style="color:' + (isLight(hex) ? '#2B1B17' : '#fff') + '"></i>'
  const presets = cfg.dressPresets
  const customs = sel.filter((c) => !presets.some((p) => p.hex.toLowerCase() === c))
  return (
    '<div class="sw-row" role="group" aria-label="' + esc(label(f)) + '">' +
    presets.map((c) => { const on = sel.includes(c.hex.toLowerCase()); return '<button type="button" class="sw' + (on ? ' on' : '') + '" data-dc="' + c.hex + '" title="' + esc(c.name) + '" aria-label="' + esc(c.name) + '" aria-pressed="' + on + '" style="background:' + c.hex + '">' + (on ? check(c.hex) : '') + '</button>' }).join('') +
    customs.map((c) => '<button type="button" class="sw on" data-dc="' + c + '" title="' + c.toUpperCase() + '" aria-label="' + c.toUpperCase() + '" aria-pressed="true" style="background:' + c + '">' + check(c) + '</button>').join('') +
    (sel.length < f.max ? '<label class="btn sm custom-colour"><input type="color" data-dcc="1" value="#c2547a" aria-label="' + esc(t('Other colour')) + '"> ' + esc(t('Other colour')) + '</label>' : '') +
    '</div><p class="hint" aria-live="polite">' + esc(t(':n / :max chosen', { n: sel.length, max: f.max })) + ' · ' + esc(t('Tap a colour again to remove it.')) + '</p>'
  )
}

function lockedBox(f) {
  return (
    '<div class="fld"><span class="lbl"><span>' + esc(f.label_km && f.label_km !== f.label_en ? f.label_km : f.label_en) + '</span>' +
    (f.label_km && f.label_km !== f.label_en ? '<span class="en">' + esc(f.label_en) + '</span>' : '') + '<span class="pb">★ ' + esc(t('Premium')) + '</span></span>' +
    '<div class="lock"><i class="ti ti-lock"></i>' + esc(t('Included in Premium')) + '<a class="btn sm gold" href="' + esc(cfg.urls.upgrade) + '">' + esc(t('Unlock')) + '</a></div></div>'
  )
}

/** One field: its label, its control, the character counter, help text and error. */
function fieldHtml(f) {
  if (f.locked) return lockedBox(f)
  const v = V[f.key]
  const err = E[f.key] || (f.type === 'music' ? '' : '')
  const wrap = (inner, extra = '') => '<div class="fld' + (err ? ' has-err' : '') + '" id="fld-' + f.key + '">' + inner + extra + (err && f.type !== 'music' ? '<p class="err" id="e-' + f.key + '"><i class="ti ti-alert-circle"></i>' + esc(err) + '</p>' : '<p class="err" id="e-' + f.key + '"></p>') + '</div>'
  const hint = help(f) && !['toggle'].includes(f.type) ? '<p class="hint">' + esc(help(f)) + '</p>' : ''
  const ph = f.placeholder ? ' placeholder="' + esc(f.placeholder) + '"' : ''
  const max = f.hard_max ? ' maxlength="' + f.hard_max + '"' : ''
  const req = f.required ? ' aria-required="true"' : ''

  switch (f.type) {
    case 'toggle':
      return '<div class="fld" id="fld-' + f.key + '"><label class="tg"><input type="checkbox" data-k="' + f.key + '" ' + (isToggleOn(v) ? 'checked' : '') + '><span>' + esc(label(f)) + '</span>' + (f.premium ? '<span class="pb">★ ' + esc(t('Premium')) + '</span>' : '') + '</label></div>'
    case 'text':
    case 'tel':
    case 'url': {
      const type = f.type === 'text' ? 'text' : f.type
      const mode = f.inputmode ? ' inputmode="' + f.inputmode + '"' : f.type === 'tel' ? ' inputmode="tel"' : f.type === 'url' ? ' inputmode="url"' : ''
      return wrap(labelHtml(f) + '<input ' + attrs(f) + ' type="' + type + '"' + mode + max + ph + req + ' value="' + esc(v) + '">' + counterHtml(f), hint)
    }
    case 'textarea':
    case 'lines':
      return wrap(labelHtml(f) + '<textarea ' + attrs(f) + ' rows="' + (f.type === 'lines' ? 3 : 4) + '"' + max + ph + req + '>' + esc(v) + '</textarea>' + counterHtml(f), hint)
    case 'date':
      return wrap(labelHtml(f) + '<input ' + attrs(f) + ' type="date"' + req + ' value="' + esc(v) + '">', hint)
    case 'time':
      return wrap(labelHtml(f) + '<input ' + attrs(f) + ' type="time"' + req + ' value="' + esc(v) + '">', hint)
    case 'datetime':
      return wrap(labelHtml(f) + '<input ' + attrs(f) + ' type="datetime-local"' + req + ' value="' + esc(dtLocal(v)) + '"><p class="hint" id="kd">' + khHint(v) + '</p>', hint)
    case 'color':
      return wrap(labelHtml(f) + accentControl(), hint)
    case 'colors':
      return wrap(labelHtml(f) + dressControl(f), hint)
    case 'image':
      return wrap(labelHtml(f) + imageControl(f), hint)
    case 'gallery':
      return wrap(labelHtml(f) + galleryControl(f), hint)
    case 'music':
      return wrap(labelHtml(f) + musicControl(f), '')
    case 'schedule':
      return wrap(labelHtml(f) + scheduleControl(f), hint)
    case 'story':
      return wrap(labelHtml(f) + storyControl(f), hint)
  }
  return ''
}

const khHint = (v) => (khDate(v) ? '<i class="ti ti-language"></i> ' + esc(khDate(v)) + ' · ' + esc(t('written in Khmer for you')) : esc(t('Pick a date and we write it in Khmer for you.')))

// ---------------------------------------------------------------------------------------------
// Steps, navigation and validation
// ---------------------------------------------------------------------------------------------

const stepAt = (id) => STEPS.find((s) => s.id === id)
const idx = () => STEPS.findIndex((s) => s.id === cur)
const stepName = (s) => (cfg.locale === 'km' ? s.label_km : s.label_en)

function render() {
  const s = stepAt(cur)
  const i = idx()
  const last = STEPS.length - 1

  updateProgress()
  $('back').style.visibility = i ? 'visible' : 'hidden'
  $('eyebrow').textContent = t('Step :n of :total', { n: i + 1, total: STEPS.length }) + ' · ' + s.label_km
  $('stitle').textContent = s.label_en
  $('ssub').textContent = cfg.locale === 'km' ? s.sub_km : s.sub_en
  $('next').innerHTML = cur === SHARE ? '<i class="ti ti-send"></i> ' + esc(t('Publish invitation')) : esc(t('Next: :step', { step: stepName(STEPS[i + 1]).toLowerCase() })) + ' <i class="ti ti-arrow-right"></i>'

  if (cur === SHARE) return renderShare()

  const fs = stepFields(cur).filter(visible)
  const main = fs.filter((f) => !f.more)
  const more = fs.filter((f) => f.more)
  $('form').innerHTML =
    main.map(fieldHtml).join('') +
    (more.length
      ? '<details ' + (moreOpen[cur] || more.some((f) => E[f.key]) ? 'open' : '') + '><summary><i class="ti ti-adjustments-horizontal"></i> ' + esc(t('More options')) + ' <span class="hint" style="margin:0">(' + more.length + ')</span><i class="ti ti-chevron-down chev"></i></summary><div class="more-in">' + more.map(fieldHtml).join('') + '</div></details>'
      : '') +
    (undo ? '<p class="undo">' + esc(t('Photo removed.')) + ' <a href="#" data-undo="1">' + esc(t('Undo')) + '</a></p>' : '')
  fs.forEach((f) => updateCounter(f.key))
}

function go(id) {
  if (id !== cur) started.add(cur) // leaving a step counts as having visited it
  cur = id
  $('pubmsg').textContent = ''
  render()
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function markDone(id) {
  done.add(id)
  try { localStorage.setItem(doneKey, JSON.stringify([...done])) } catch (e) { /* storage unavailable */ }
}

const urlOk = (v) => /^https?:\/\/\S+$/i.test(v)

/** Checks the fields of one step. Fills E, returns true when the step may be left. */
function check(stepId) {
  E = {}
  const today = new Date().toISOString().slice(0, 10)
  const fs = stepFields(stepId).filter((f) => visible(f) && !f.locked)

  fs.forEach((f) => {
    if (f.required && !filled(V[f.key])) E[f.key] = f.type === 'image' ? t('Add a :name', { name: f.label_en.toLowerCase() }) : t('Enter the :name', { name: f.label_en.toLowerCase() })
    if (f.type === 'url' && filled(V[f.key]) && !urlOk(V[f.key])) E[f.key] = t('Use a link that starts with https://')
    if (f.hard_max && typeof V[f.key] === 'string' && [...V[f.key]].length > f.hard_max) E[f.key] = t('Too long (at most :max characters)', { max: f.hard_max })
  })
  if (V.music_url && F.music && !urlOk(V.music_url)) E.music_url = t('Use a link that starts with https://')
  const start = V.event_date ? dtLocal(V.event_date) : ''
  if (V.end_time && start && V.end_time <= start.slice(11, 16)) E.end_time = t('End time must be after the start time')
  if (V.together_since && V.together_since > today) E.together_since = t("This date can't be in the future")
  if (isToggleOn(V.rsvp_enabled) && V.rsvp_deadline && start && V.rsvp_deadline > start.slice(0, 10)) E.rsvp_deadline = t('Reply-by date must be on or before the event date')

  // keep only the errors of this step's fields
  const own = new Set(fs.map((f) => f.key).concat(F.music && STEPS.find((s) => s.id === stepId).fields.includes('music') ? ['music_url', 'music_file'] : []))
  Object.keys(E).forEach((k) => { if (!own.has(k)) delete E[k] })
  const keys = Object.keys(E)
  keys.forEach((k) => { if (F[k]?.more) moreOpen[stepId] = true })
  return keys.length === 0
}

// ---------------------------------------------------------------------------------------------
// Step progress: the laptop / tablet stepper (#stepper), the phone bar (#pm) and the «All steps» sheet (#sheet)
// are three views of ONE computeProgress() result (resources/js/editor/progress.js). The elements are built once and
// then only get new classes / text, so the colour and width changes animate.
// ---------------------------------------------------------------------------------------------

const STATUS_TEXT = () => ({ done: t('Done'), current: t('Current'), incomplete: t('Incomplete'), todo: t('Not started') })
const dotHtml = (status, n) => (status === 'done' ? '<i class="ti ti-check"></i>' : String(n))

function buildProgress() {
  document.querySelectorAll('#stepper, #pm').forEach((el) => el.style.setProperty('--n', STEPS.length))
  $('stp-list').innerHTML = STEPS.map((x) => '<li><button type="button" class="stp-btn" data-s="' + x.id + '"><span class="stp-dot"></span><span class="stp-name">' + esc(stepName(x)) + '</span></button></li>').join('')
  $('pm-bar').innerHTML = STEPS.map(() => '<span class="pm-seg"></span>').join('')
  $('sheet-list').innerHTML = STEPS.map((x) => '<li><button type="button" class="sheet-row" data-s="' + x.id + '"><span class="stp-dot"></span><span class="nm">' + esc(stepName(x)) + '</span><span class="st-txt"></span></button></li>').join('')
}

/** Recalculates the progress and repaints every view. Called on every change and every step change. */
function updateProgress() {
  P = computeProgress({ steps: STEPS, fields: F, values: V, doneIds: done, startedIds: started, currentId: cur, isVisible: visible })
  const words = STATUS_TEXT()
  const here = STEPS[P.currentIndex]
  const stepOf = t('Step :n of :total', { n: P.currentIndex + 1, total: P.total })
  const summary = t(':n of :total steps complete (:pct%)', { n: P.doneCount, total: P.total, pct: P.percent }) + '. ' + stepOf + ', ' + stepName(here)

  $('stp-label').textContent = stepOf + ' · ' + here.label_km
  $('stp-count').textContent = t(':n of :total done', { n: P.doneCount, total: P.total }) + ' · ' + P.percent + '%'
  $('stp-fill').style.width = P.percent + '%'
  $('pm-txt').textContent = stepOf + ' · ' + t(':pct% done', { pct: P.percent })
  $('sheet-sum').textContent = t(':n of :total done', { n: P.doneCount, total: P.total }) + ' · ' + P.percent + '%'
  ;['stp-track', 'pm-bar'].forEach((id) => {
    const el = $(id)
    el.setAttribute('aria-valuenow', P.percent)
    el.setAttribute('aria-valuetext', summary)
    el.setAttribute('aria-label', t('Your progress'))
  })
  $('stp-sr').textContent = $('pm-sr').textContent = summary

  const btns = $('stp-list').children
  const segs = $('pm-bar').children
  const rows = $('sheet-list').children
  P.steps.forEach((p, i) => {
    const name = stepName(STEPS[i])
    const cls = 's-' + p.status + (p.current ? ' is-cur' : '')
    const btn = btns[i].firstChild
    const row = rows[i].firstChild
    btn.className = 'stp-btn ' + cls
    row.className = 'sheet-row ' + cls
    segs[i].className = 'pm-seg ' + cls
    ;[btn, row].forEach((el) => {
      if (p.current) el.setAttribute('aria-current', 'step')
      else el.removeAttribute('aria-current')
      const dot = el.firstChild
      if (dot.dataset.st !== p.status) { dot.dataset.st = p.status; dot.innerHTML = dotHtml(p.status, i + 1) }
    })
    btn.setAttribute('aria-label', t('Step :n, :name, :status', { n: i + 1, name, status: words[p.status] }))
    btn.title = name + ' · ' + words[p.status]
    row.querySelector('.st-txt').textContent = words[p.status]
  })
}

/** Opens a step from a dot or a sheet row. Going forward stops at the first earlier step that still lacks a required field. */
function openStep(id) {
  const target = STEPS.findIndex((s) => s.id === id)
  const block = target > idx() ? firstBlocking(P, target) : null
  if (!block) return void go(id)
  go(block.id)
  check(block.id)
  render()
  document.querySelector('.has-err')?.scrollIntoView({ behavior: 'smooth', block: 'center' })
}

// ---------------------------------------------------------------------------------------------
// Share step
// ---------------------------------------------------------------------------------------------

function checklistKeys() {
  return [...cfg.required, ...cfg.recommended].filter((k) => F[k] && !F[k].locked)
}

function renderShare() {
  const rows = checklistKeys()
    .map((k) => {
      const f = F[k]
      const ok = filled(V[k])
      const req = cfg.required.includes(k)
      return '<div class="check-row"><i class="ti ' + (ok ? 'ti-circle-check' : 'ti-alert-circle') + '" style="color:' + (ok ? 'var(--ok)' : req ? 'var(--bad)' : 'var(--warn)') + '"></i><span>' + esc(f.label_en) + (req ? '' : ' <span class="hint" style="margin:0">(' + esc(t('recommended')) + ')</span>') + '</span>' + (ok ? '' : '<button type="button" class="btn sm" data-go="' + f.step + '" data-field="' + k + '">' + esc(t('Fix')) + '</button>') + '</div>'
    })
    .join('')
  $('form').innerHTML =
    '<div class="fld"><span class="lbl">' + esc(t('Checklist')) + '</span>' + rows + '</div>' +
    '<div class="fld"><label class="lbl" for="newguest"><span>' + esc(t('Guest links')) + '</span><span class="en">' + esc(t(':n of :max used', { n: cfg.guests.length, max: cfg.maxGuests })) + '</span></label>' +
    '<p class="hint" style="margin-top:0">' + esc(t('Each guest gets their own link that greets them by name.')) + '</p>' +
    '<div class="add-row"><input type="text" id="newguest" maxlength="255" placeholder="' + esc(t("Guest's name")) + '"><button type="button" class="btn" data-addguest="1"><i class="ti ti-plus"></i> ' + esc(t('Add')) + '</button></div>' +
    '<p class="err" id="e-guest"></p><div id="glinks">' + guestsHtml() + '</div></div>' +
    (cfg.guests.length ? '<div class="fld" style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="btn" data-copyall="1"><i class="ti ti-copy"></i> ' + esc(t('Copy all links')) + '</button></div>' : '')
}

function guestsHtml() {
  if (!cfg.guests.length) return '<p class="hint">' + esc(t('Add a guest to get their personal link.')) + '</p>'
  return cfg.guests.map((g) =>
    '<div class="glink"><i class="ti ti-user" style="color:var(--ink3)"></i><span class="gname">' + esc(g.name) + (g.paused ? ' <span class="hint" style="margin:0">(' + esc(t('paused')) + ')</span>' : '') + '</span>' +
    '<button type="button" class="btn sm" data-gcopy="' + g.id + '"><i class="ti ti-copy"></i> ' + esc(t('Copy link')) + '</button>' +
    '<a class="btn sm" target="_blank" rel="noopener" href="https://t.me/share/url?url=' + encodeURIComponent(g.url) + '&text=' + encodeURIComponent(g.caption.replace(g.url, '').trim()) + '"><i class="ti ti-brand-telegram"></i> Telegram</a>' +
    '<button type="button" class="btn sm" data-gprev="' + esc(g.name) + '"><i class="ti ti-eye"></i> ' + esc(t('Preview')) + '</button>' +
    '<button type="button" class="btn sm icon-btn danger" data-grmv="' + g.id + '" aria-label="' + esc(t('Remove')) + '"><i class="ti ti-trash"></i></button>' +
    '<span class="glink-url">' + esc(g.url) + '</span></div>').join('')
}

async function copyText(text) {
  try {
    await navigator.clipboard.writeText(text)
  } catch (e) {
    const ta = document.createElement('textarea')
    ta.value = text
    document.body.appendChild(ta)
    ta.select()
    document.execCommand('copy')
    ta.remove()
  }
}

async function guestRequest(method, url, body) {
  const res = await fetch(url, { method, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: body ? JSON.stringify(body) : undefined })
  const data = await res.json().catch(() => ({}))
  if (!res.ok) throw new Error(data.message || (data.errors && Object.values(data.errors).flat()[0]) || t('Something went wrong. Please try again in a moment.'))
  cfg.guests = data.guests
}

async function publish() {
  if (pending.size || inFlight) {
    $('pubmsg').innerHTML = '<span class="bad">' + esc(t('Saving your last changes…')) + '</span>'
    await save()
  }
  const res = await fetch(cfg.urls.publish, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } })
  const body = await res.json().catch(() => ({}))
  if (res.ok) {
    STEPS.forEach((s) => markDone(s.id))
    $('pubmsg').innerHTML = '<span class="ok"><i class="ti ti-confetti"></i> ' + esc(t('Published. Your guests can open it now.')) + '</span>'
    render()
    return
  }
  E = body.errors || {}
  const miss = (body.missing || []).map((k) => F[k]?.label_en || k)
  $('pubmsg').innerHTML = '<span class="bad"><i class="ti ti-alert-circle"></i> ' + esc(t('Finish the items marked in red before publishing.')) + (miss.length ? ' (' + esc(miss.join(', ')) + ')' : '') + '</span>'
  render()
}

// ---------------------------------------------------------------------------------------------
// Live preview: the simple wireframe (the same layout for every template, drawn by the server inside
// #live-preview — resources/views/components/preview/). It is filled from the state V as the guest types;
// nothing is reloaded, so it stays light. The real design is the «Preview» link at the top.
// ---------------------------------------------------------------------------------------------

const PHOTO_KEYS = () => Object.keys(F).filter((k) => F[k].type === 'image')
const SWITCH_KEYS = ['show_latin_names', 'countdown_enabled', 'rsvp_enabled']

/** Shows one field's current value in its slot(s) of the preview. */
function syncPreview(key) {
  const v = V[key]
  if (key === 'accent_color') return void setAccent(String(v || ''))
  if (key === 'dress_code_colors') {
    const names = Object.fromEntries((cfg.dressPresets || []).map((c) => [String(c.hex).toUpperCase(), c.name]))
    return void showDressColors((Array.isArray(v) ? v : []).map((hex) => ({ hex, name: names[String(hex).toUpperCase()] || hex })))
  }
  if (SWITCH_KEYS.includes(key)) return void applySwitch(key, key === 'show_latin_names' ? v !== false && v !== 0 && v !== '0' : !!v)
  if (PHOTO_KEYS().includes(key)) return void (v && media[v] ? showPhotoUrl(key, media[v]) : clearPhoto(key))
  if (typeof v === 'string' || typeof v === 'number') fillSlots(key, v)
}

/** After the page is drawn: the server already drew the saved values; this puts the unsaved ones on top. */
function refreshPreview() { start() }

/** Opens the real design (what the guest receives) in a new tab, with the guest's name when given. */
function openRealPreview(guest) {
  const u = new URL(cfg.urls.preview, location.origin)
  u.searchParams.set('open', '1')
  if (guest) u.searchParams.set('to', guest)
  window.open(u.toString(), '_blank', 'noopener')
}

// ---------------------------------------------------------------------------------------------
// Events
// ---------------------------------------------------------------------------------------------

const form = $('form')

form.addEventListener('input', (e) => {
  const el = e.target
  const d = el.dataset
  if (d.k) {
    const f = F[d.k]
    V[d.k] = el.type === 'checkbox' ? el.checked : el.value
    delete E[d.k]
    const er = $('e-' + d.k)
    if (er) {
      er.textContent = ''
      er.closest('.fld')?.classList.remove('has-err')
    }
    if (el.type === 'checkbox') {
      changed(d.k)
      return render() // switches show / hide other fields
    }
    updateCounter(d.k)
    if (d.k === 'event_date' && $('kd')) $('kd').innerHTML = khHint(el.value)
    if (f && f.type === 'date' && !el.value) V[d.k] = ''
    changed(d.k)
  } else if (d.sch) {
    const [i, k] = d.sch.split(':')
    V.event_schedule[i][k] = el.value
    changed('event_schedule')
  } else if (d.st) {
    const [i, k] = d.st.split(':')
    V.story_chapters[i][k] = el.value
    changed('story_chapters')
  } else if (d.cap !== undefined) {
    V.photo_captions = V.photo_captions || []
    V.photo_captions[+d.cap] = el.value
    changed('photo_captions')
  }
})

form.addEventListener('change', (e) => {
  const el = e.target
  const d = el.dataset
  if (d.dcc) {
    const a = (V.dress_code_colors = V.dress_code_colors || [])
    const hex = el.value.toUpperCase()
    if (a.length < F.dress_code_colors.max && !a.map((c) => c.toUpperCase()).includes(hex)) a.push(hex)
    changed('dress_code_colors')
    return render()
  }
  if (d.k === 'accent_color') {
    V.accent_color = el.value
    changed('accent_color')
    return render()
  }
  if (d.song) return void (el.files[0] && onSong(el.files[0]))
  if (d.file) {
    const files = [...el.files]
    el.value = ''
    onFiles(d.file, files)
  }
})

form.addEventListener('toggle', (e) => {
  if (e.target.tagName === 'DETAILS') moreOpen[cur] = e.target.open
}, true)

form.addEventListener('click', (e) => {
  const b = e.target.closest('[data-add],[data-mv],[data-rm],[data-gmv],[data-grm],[data-imgrm],[data-mode],[data-color],[data-dc],[data-undo],[data-go],[data-gprev],[data-gcopy],[data-copyall],[data-addguest],[data-grmv],[data-songrm]')
  if (!b) return
  const d = b.dataset
  e.preventDefault()

  if (d.add === 'sch') (V.event_schedule = V.event_schedule || []).push({ time: '', label: '' }), changed('event_schedule')
  if (d.add === 'schdef') {
    V.event_schedule = [{ time: '07:00', label: 'ហែជំនូន' }, { time: '09:00', label: 'ពិធីកាត់សក់' }, { time: '11:00', label: 'សំពះផ្ទឹម' }, { time: '17:00', label: 'ពិសាភោជនាហារ' }]
    changed('event_schedule')
  }
  if (d.add === 'st') (V.story_chapters = V.story_chapters || []).push({ title: '', text: '' }), changed('story_chapters')
  if (d.mv) {
    const [a, i, dir] = d.mv.split(':')
    const arr = a === 'sch' ? V.event_schedule : V.story_chapters
    const j = +i + +dir
    if (j >= 0 && j < arr.length) [arr[i], arr[j]] = [arr[j], arr[i]]
    changed(a === 'sch' ? 'event_schedule' : 'story_chapters')
  }
  if (d.rm) {
    const [a, i] = d.rm.split(':')
    ;(a === 'sch' ? V.event_schedule : V.story_chapters).splice(+i, 1)
    changed(a === 'sch' ? 'event_schedule' : 'story_chapters')
  }
  if (d.gmv) {
    const [i, dir] = d.gmv.split(':').map(Number)
    moveGalleryPhoto(i, i + dir)
  }
  if (d.grm !== undefined) {
    const i = +d.grm
    undo = { index: i, path: V.photo_gallery[i], caption: (V.photo_captions || [])[i] || '' }
    V.photo_gallery.splice(i, 1)
    ;(V.photo_captions || []).splice(i, 1)
    changed('photo_gallery', 'photo_captions')
    clearTimeout(undoTimer)
    undoTimer = setTimeout(() => { undo = null; if (cur === stepOfField('photo_gallery')) render() }, 5000)
  }
  if (d.undo !== undefined && undo) {
    V.photo_gallery.splice(undo.index, 0, undo.path)
    V.photo_captions = V.photo_captions || []
    V.photo_captions.splice(undo.index, 0, undo.caption)
    undo = null
    clearTimeout(undoTimer)
    changed('photo_gallery', 'photo_captions')
  }
  if (d.imgrm) { V[d.imgrm] = null; changed(d.imgrm) }
  if (d.songrm) { V.music_file = null; V.music_name = ''; changed('music_file') }
  if (d.mode) musicMode = d.mode
  if (d.color) { V.accent_color = d.color; changed('accent_color') }
  if (d.dc) {
    const a = (V.dress_code_colors = V.dress_code_colors || [])
    const i = a.findIndex((c) => c.toLowerCase() === d.dc.toLowerCase())
    if (i >= 0) a.splice(i, 1)
    else if (a.length < F.dress_code_colors.max) a.push(d.dc.toUpperCase())
    changed('dress_code_colors')
  }
  if (d.go) {
    go(+d.go)
    if (d.field) setTimeout(() => scrollToField(d.field), 150)
    return
  }
  if (d.gprev !== undefined) return void openRealPreview(d.gprev)
  if (d.gcopy) { const g = cfg.guests.find((x) => x.id == d.gcopy); copyText(g.url).then(() => flash(b, t('Copied'))); return }
  if (d.copyall) { copyText(cfg.guests.map((g) => g.name + ': ' + g.url).join('\n')).then(() => flash(b, t('Copied'))); return }
  if (d.addguest) return void addGuest()
  if (d.grmv) {
    guestRequest('DELETE', cfg.urls.guests + '/' + d.grmv).then(render).catch((err) => ($('e-guest').textContent = err.message))
    return
  }
  render()
})

function stepOfField(key) { return F[key]?.step }

function moveGalleryPhoto(from, to) {
  const g = V.photo_gallery
  if (to < 0 || to >= g.length || from === to) return
  const c = (V.photo_captions = V.photo_captions || [])
  while (c.length < g.length) c.push('')
  const [p] = g.splice(from, 1)
  const [cap] = c.splice(from, 1)
  g.splice(to, 0, p)
  c.splice(to, 0, cap)
  changed('photo_gallery', 'photo_captions')
  render()
}

function flash(btn, text) {
  const old = btn.innerHTML
  btn.innerHTML = '<i class="ti ti-check"></i> ' + esc(text)
  setTimeout(() => { btn.innerHTML = old }, 1500)
}

async function addGuest() {
  const input = $('newguest')
  const name = input.value.trim()
  $('e-guest').textContent = ''
  if (!name) { $('e-guest').textContent = t("Please type the guest's name first."); return }
  try {
    await guestRequest('POST', cfg.urls.guests, { name })
    render()
  } catch (err) {
    $('e-guest').textContent = err.message
  }
}

// drag to reorder (desktop); the arrows above do the same on touch screens
let dragFrom = null
form.addEventListener('dragstart', (e) => { const g = e.target.closest?.('.gi'); if (g) { dragFrom = +g.dataset.gi; e.dataTransfer.effectAllowed = 'move' } })
form.addEventListener('dragover', (e) => { const g = e.target.closest?.('.gi'); if (g && dragFrom !== null) { e.preventDefault(); g.classList.add('over') } })
form.addEventListener('dragleave', (e) => e.target.closest?.('.gi')?.classList.remove('over'))
form.addEventListener('drop', (e) => {
  const g = e.target.closest?.('.gi')
  if (!g || dragFrom === null) return
  e.preventDefault()
  const to = +g.dataset.gi
  const from = dragFrom
  dragFrom = null
  moveGalleryPhoto(from, to)
})
form.addEventListener('dragend', () => { dragFrom = null })
form.addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target.id === 'newguest') { e.preventDefault(); addGuest() } })

document.addEventListener('click', (e) => {
  const s = e.target.closest('[data-s]')
  if (s && (s.closest('#stp-list') || s.closest('#sheet-list'))) {
    $('sheet').open && $('sheet').close()
    openStep(+s.dataset.s)
  }
  if (e.target === $('sheet') || e.target.closest('#sheet-x')) $('sheet').close() // backdrop or ✕
  if (e.target.closest('#retry')) { setStatus('saving', t('Saving…')); save() }
  if (e.target.closest('#reload')) location.reload()
})

$('theme').onclick = () => {
  const dark = document.documentElement.classList.toggle('dark')
  try { localStorage.setItem('theme', dark ? 'dark' : 'light') } catch (e) { /* storage unavailable */ }
}
$('back').onclick = () => go(STEPS[idx() - 1].id)
$('next').onclick = () => {
  if (cur === SHARE) return void publish()
  if (!check(cur)) {
    render()
    const first = document.querySelector('.has-err')
    if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' })
    return
  }
  markDone(cur)
  go(STEPS[idx() + 1].id)
}
$('pm-all').onclick = () => $('sheet').showModal()
matchMedia('(min-width: 768px)').addEventListener('change', (m) => { if (m.matches && $('sheet').open) $('sheet').close() })
$('fab').onclick = () => document.body.classList.add('show-pv')
$('pvclose').onclick = () => document.body.classList.remove('show-pv')

// ---------------------------------------------------------------------------------------------
// Start
// ---------------------------------------------------------------------------------------------

buildProgress()
render()
refreshPreview()
// the field being edited is outlined in the preview, which scrolls to it
$('form').addEventListener('focusin', (e) => { if (e.target.dataset && e.target.dataset.k) highlight(e.target.dataset.k) })
