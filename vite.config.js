import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// Adjust the target to where XAMPP serves this project folder.
export default defineConfig({
  plugins: [react()],
  server: { proxy: { '/api': 'http://localhost/litratolumina' } },
});
