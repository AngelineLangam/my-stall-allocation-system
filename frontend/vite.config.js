// vite.config.js
import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

export default defineConfig({
  plugins: [react()],
  server: {
    proxy: {
      '/api': {
        target: 'http://localhost:8000',
        changeOrigin: true,
        // This is the missing piece: remove "/api" from the path
        rewrite: (path) => path.replace(/^\/api/, ''),
      },
    },
  },
})