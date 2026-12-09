// Dress-code colour circles in the invitation editor (Alpine component `dressColors`).
//
// The list lives here (the markup is wire:ignore, see partials/field-input.blade.php, case 'colors'). Every
// change is written into the Livewire form state WITHOUT a server round trip ($wire.$set(..., false)) so it is
// saved with the next Save/autosave, and announced to the live preview with a `dress-colors` event
// (resources/js/modules/livePreview.js draws the dots from it).
//
// Rules, mirrored on the server (InvitationManagePage::saveRules + App\Support\Invitations\DressCode::chosen):
// at most `max` (4) colours, each a 6-digit hex, each once.

const HEX = /^#[0-9a-f]{6}$/i

export function isLight(hex) {
  const n = parseInt(hex.slice(1), 16)
  const lin = (c) => ((c /= 255) <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4))
  return 0.2126 * lin(n >> 16) + 0.7152 * lin((n >> 8) & 255) + 0.0722 * lin(n & 255) > 0.5
}

export function dressColors({ key, max = 4, selected = [], presets = [] }) {
  return {
    key,
    max,
    presets,
    selected: selected.map((c) => ({ hex: c.hex.toLowerCase(), name: c.name })),
    isLight,

    /** The chosen colours that are not one of the ten presets (shown after them). */
    get custom() {
      return this.selected.filter((c) => !this.presets.some((p) => p.hex.toLowerCase() === c.hex))
    },

    has(hex) {
      return this.selected.some((c) => c.hex === hex.toLowerCase())
    },

    toggle(hex) {
      hex = hex.toLowerCase()
      if (this.has(hex)) {
        this.selected = this.selected.filter((c) => c.hex !== hex)
      } else if (this.selected.length < this.max) {
        const preset = this.presets.find((p) => p.hex.toLowerCase() === hex)
        this.selected.push({ hex, name: preset ? preset.name : hex.toUpperCase() })
      }
      this.commit()
    },

    /** A colour from the «Other colour» picker. */
    add(hex) {
      if (!HEX.test(hex) || this.has(hex) || this.selected.length >= this.max) return
      this.toggle(hex)
    },

    commit() {
      const colors = this.selected.map((c) => c.hex.toUpperCase())
      this.$wire.$set('fieldValues.' + this.key, colors, false)
      window.dispatchEvent(new CustomEvent('dress-colors', { detail: { key: this.key, colors: this.selected.map((c) => ({ hex: c.hex, name: c.name })) } }))
    },
  }
}

const register = () => window.Alpine.data('dressColors', dressColors)
if (window.Alpine) {
  register()
} else {
  document.addEventListener('alpine:init', register)
}
