/**
 * Contrast helpers.
 *
 * Whenever a cell is given a background colour we must also give it a text
 * colour, otherwise a dark background hides the (dark) default text and a light
 * background hides white text in dark mode. The text colour is derived from the
 * background using the WCAG 2.1 relative-luminance formula, picking whichever of
 * white / near-black yields the higher contrast ratio.
 *
 * This is the single implementation — PHP never computes contrast, it only ever
 * passes a background (and optionally an explicit override colour).
 */

const LIGHT_TEXT = '#ffffff'
const DARK_TEXT = '#111827' // gray-900

/**
 * Parse #rgb, #rrggbb, rgb(...) or rgba(...) into {r, g, b} (0-255).
 * Returns null for anything we cannot read, so callers can skip contrast work.
 */
export function parseColor(input) {
    if (typeof input !== 'string') return null

    const value = input.trim()

    const hex = value.replace(/^#/, '')
    if (/^[0-9a-f]{3}$/i.test(hex)) {
        return {
            r: parseInt(hex[0] + hex[0], 16),
            g: parseInt(hex[1] + hex[1], 16),
            b: parseInt(hex[2] + hex[2], 16),
        }
    }
    if (/^[0-9a-f]{6}$/i.test(hex)) {
        return {
            r: parseInt(hex.slice(0, 2), 16),
            g: parseInt(hex.slice(2, 4), 16),
            b: parseInt(hex.slice(4, 6), 16),
        }
    }

    const rgb = value.match(/^rgba?\(\s*(\d+)[\s,]+(\d+)[\s,]+(\d+)/i)
    if (rgb) {
        return { r: Number(rgb[1]), g: Number(rgb[2]), b: Number(rgb[3]) }
    }

    return null
}

/** WCAG relative luminance of an {r, g, b} colour. */
export function relativeLuminance({ r, g, b }) {
    const channel = (value) => {
        const c = value / 255

        return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4)
    }

    return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b)
}

/**
 * The readable text colour for a background.
 *
 * @param  {string}  background  Any colour parseColor() understands.
 * @return {string|null}         Hex text colour, or null if the background is unreadable to us.
 */
export function contrastingTextColor(background) {
    const parsed = parseColor(background)
    if (!parsed) return null

    const luminance = relativeLuminance(parsed)
    const againstWhite = 1.05 / (luminance + 0.05)
    const againstBlack = (luminance + 0.05) / 0.05

    return againstWhite >= againstBlack ? LIGHT_TEXT : DARK_TEXT
}
