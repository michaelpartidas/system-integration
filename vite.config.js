import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

// Dev: forwards /api to XAMPP. The URL path is detected from where this folder sits inside "htdocs",
// e.g. C:\xampp\htdocs\litratolumina  ->  /litratolumina   (any folder name works).
const projectDir = path.dirname(fileURLToPath(import.meta.url)).replace(/\\/g, '/');
const at = projectDir.toLowerCase().lastIndexOf('/htdocs/');
const urlPath = at >= 0 ? projectDir.slice(at + '/htdocs'.length) : '/' + path.basename(projectDir);
const prefix = urlPath.split('/').map(encodeURIComponent).join('/');

export default defineConfig({
  plugins: [react()],
  server: {
    proxy: {
      '/api': { target: 'http://localhost', changeOrigin: true, rewrite: (p) => prefix + p },
    },
  },
});
