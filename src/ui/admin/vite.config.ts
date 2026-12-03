import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import { fileURLToPath } from 'node:url'
import type { Plugin as PostcssPlugin } from 'postcss'

// Neos resets every element in its backend with selectors such as `.neos div` and `.neos img`, which outrank the UI's
// class selectors. `:not(#…)` gives the UI's own rules the weight of an id without requiring an ancestor, so popups
// attached to <body> are covered too.
const outrankNeosReset: PostcssPlugin = {
  postcssPlugin: 'veratag-outrank-neos-reset',
  Rule(rule) {
    rule.selectors = rule.selectors.map((selector) =>
      selector.startsWith('.veratag') ? `:not(#veratag-neos)${selector}` : selector,
    )
  },
}

export default defineConfig({
  root: fileURLToPath(new URL('.', import.meta.url)),
  base: './',
  plugins: [react()],
  css: { postcss: { plugins: [outrankNeosReset] } },
  build: {
    outDir: '../../../assets/admin',
    emptyOutDir: true,
    rollupOptions: {
      output: {
        inlineDynamicImports: true,
        entryFileNames: 'veratag-admin-ui.js',
        chunkFileNames: 'veratag-admin-ui-[name].js',
        assetFileNames: (assetInfo) => {
          if (assetInfo.names.includes('index.css')) {
            return 'veratag-admin-ui.css'
          }

          return 'veratag-admin-ui-[name][extname]'
        },
      },
    },
  },
})
