import react from '@vitejs/plugin-react';
import { defineConfig } from 'vite';

// En développement, /api est transmis au serveur PHP.
export default defineConfig({
  plugins: [react()],
  server: {
    proxy: { '/api': process.env.API_URL ?? 'http://127.0.0.1:8000' },
  },
});
