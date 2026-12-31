import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

const backend = 'http://localhost:8088';

export default defineConfig({
  base: '/app/',
  plugins: [react()],
  server: {
    port: 3000,
    // The browser sees one origin, so the session cookie works without CORS.
    proxy: Object.fromEntries(['/login', '/logout', '/me', '/documents', '/chats'].map((path) => [path, backend])),
  },
  build: {
    outDir: '../public/app',
    emptyOutDir: true,
  },
});
