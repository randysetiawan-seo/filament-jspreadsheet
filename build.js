/**
 * Build the distributable assets for the Filament plugin.
 *
 *   node build.js            one-off build
 *   node build.js --watch    rebuild on change
 *
 * Output (committed to the repository so consumers never need npm):
 *   dist/components/grid.js         ESM bundle: jspreadsheet-ce + jsuites + the Alpine component
 *   dist/filament-jspreadsheet.css  jspreadsheet + jsuites stylesheets + panel/dark-mode overrides
 *
 * The JS bundle is ESM with a default export because that is what Filament's
 * `x-load` asset loader expects from an `AlpineComponent` asset.
 */
import * as esbuild from 'esbuild'

const watch = process.argv.includes('--watch')

/** Binary assets referenced from the vendored stylesheets are inlined so the CSS is self-contained. */
const assetLoaders = {
    '.png': 'dataurl',
    '.gif': 'dataurl',
    '.jpg': 'dataurl',
    '.svg': 'dataurl',
    '.woff': 'dataurl',
    '.woff2': 'dataurl',
    '.ttf': 'dataurl',
    '.eot': 'dataurl',
}

const builds = [
    {
        entryPoints: ['resources/js/index.js'],
        outfile: 'dist/components/grid.js',
        bundle: true,
        format: 'esm',
        target: 'es2020',
        platform: 'browser',
        minify: true,
        legalComments: 'none',
        loader: assetLoaders,
    },
    {
        entryPoints: ['resources/css/index.css'],
        outfile: 'dist/filament-jspreadsheet.css',
        bundle: true,
        minify: true,
        legalComments: 'none',
        loader: assetLoaders,
    },
]

if (watch) {
    const contexts = await Promise.all(builds.map((options) => esbuild.context(options)))
    await Promise.all(contexts.map((context) => context.watch()))
    console.log('watching for changes…')
} else {
    await Promise.all(builds.map((options) => esbuild.build(options)))
    console.log('built dist/components/grid.js and dist/filament-jspreadsheet.css')
}
