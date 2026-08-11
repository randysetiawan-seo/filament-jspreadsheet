/**
 * The contrast engine: colour parsing, text-colour selection, and proof that
 * every choice it makes clears WCAG AA.
 *
 *   node verification/verify-contrast.mjs
 */
import { parseColor, contrastingTextColor } from '../resources/js/contrast.js'

let failures = 0
let assertions = 0

const check = (label, actual, expected) => {
    assertions++
    if (JSON.stringify(actual) === JSON.stringify(expected)) {
        console.log(`  ok   ${label}`)
    } else {
        failures++
        console.log(`  FAIL ${label}\n       expected: ${JSON.stringify(expected)}\n       actual:   ${JSON.stringify(actual)}`)
    }
}

console.log('parseColor')
check('6-digit hex', parseColor('#dc2626'), { r: 220, g: 38, b: 38 })
check('3-digit hex', parseColor('#fa0'), { r: 255, g: 170, b: 0 })
check('hex without #', parseColor('16a34a'), { r: 22, g: 163, b: 74 })
check('rgb()', parseColor('rgb(31, 41, 55)'), { r: 31, g: 41, b: 55 })
check('rgba()', parseColor('rgba(31, 41, 55, 0.5)'), { r: 31, g: 41, b: 55 })
check('garbage is rejected', parseColor('not-a-colour'), null)
check('non-string is rejected', parseColor(null), null)

console.log('\ncontrastingTextColor')
check('white background -> dark text', contrastingTextColor('#ffffff'), '#111827')
check('black background -> light text', contrastingTextColor('#000000'), '#ffffff')
check('error red (dc2626) -> light text', contrastingTextColor('#dc2626'), '#ffffff')
check('pale yellow -> dark text', contrastingTextColor('#fef08a'), '#111827')
check('slate-800 -> light text', contrastingTextColor('#1f2937'), '#ffffff')
check('unparseable -> null, so the caller leaves the colour alone', contrastingTextColor('inherit'), null)

// The whole point of the engine: whatever it picks must actually be readable.
console.log('\ncontrast ratio of the chosen text colour (WCAG AA body text needs 4.5:1)')

const luminance = ({ r, g, b }) => {
    const ch = (v) => { const c = v / 255; return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4) }

    return 0.2126 * ch(r) + 0.7152 * ch(g) + 0.0722 * ch(b)
}

const ratio = (a, b) => {
    const [hi, lo] = [luminance(parseColor(a)), luminance(parseColor(b))].sort((x, y) => y - x)

    return (hi + 0.05) / (lo + 0.05)
}

const backgrounds = ['#dc2626', '#16a34a', '#f59e0b', '#fef08a', '#1f2937', '#ffffff', '#0f172a', '#7c3aed', '#38bdf8']
let worst = { background: null, ratio: Infinity }

for (const background of backgrounds) {
    const text = contrastingTextColor(background)
    const r = ratio(background, text)
    if (r < worst.ratio) worst = { background, ratio: r }
    assertions++
    if (r >= 4.5) {
        console.log(`  ok   ${background} + ${text} = ${r.toFixed(2)}:1`)
    } else {
        failures++
        console.log(`  FAIL ${background} + ${text} = ${r.toFixed(2)}:1 (below AA 4.5)`)
    }
}
console.log(`  worst case: ${worst.background} at ${worst.ratio.toFixed(2)}:1`)

console.log('\n' + (failures === 0 ? `PASSED ${assertions} assertions` : `FAILED ${failures} of ${assertions} assertions`))
process.exit(failures === 0 ? 0 : 1)
