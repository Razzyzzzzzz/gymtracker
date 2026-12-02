import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import { VitePWA } from 'vite-plugin-pwa'
import { fileURLToPath, URL } from 'node:url'
export default defineConfig({
  resolve: { alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) } },
  plugins: [vue(), VitePWA({
    registerType: 'autoUpdate',
    manifest: { name: 'FitTrack', short_name: 'FitTrack', description: 'Personal gym tracker', start_url: '/', display: 'standalone', background_color: '#0a0a0a', theme_color: '#dc2626',
      icons: [{ src: 'icon-192.png', sizes: '192x192', type: 'image/png' }, { src: 'icon-512.png', sizes: '512x512', type: 'image/png', purpose: 'any maskable' }] },
    workbox: { navigateFallback: '/index.html', globPatterns: ['**/*.{js,css,html,png,svg}'] },
  })],
})
