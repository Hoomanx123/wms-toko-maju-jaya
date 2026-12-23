import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import react from '@vitejs/plugin-react';
import { defineConfig, type Plugin } from 'vite';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const hotFile = path.resolve(__dirname, 'public/hot');

/**
 * Writes public/hot while the Vite dev server is running so CodeIgniter
 * can load HMR assets from the dev server and fall back to public/build in production.
 */
function codeigniterHotPlugin(): Plugin {
  const removeHotFile = () => {
    if (fs.existsSync(hotFile)) {
      fs.unlinkSync(hotFile);
    }
  };

  let cleanupRegistered = false;

  return {
    name: 'codeigniter-hot-file',
    configureServer(server) {
      server.httpServer?.once('listening', () => {
        const address = server.httpServer?.address();
        const port = typeof address === 'object' && address ? address.port : 5173;
        const devUrl = process.env.VITE_DEV_SERVER_URL || `http://localhost:${port}`;
        fs.mkdirSync(path.dirname(hotFile), { recursive: true });
        fs.writeFileSync(hotFile, devUrl);
      });

      if (!cleanupRegistered) {
        cleanupRegistered = true;
        process.once('exit', removeHotFile);
        process.once('SIGINT', () => {
          removeHotFile();
          process.exit(0);
        });
        process.once('SIGTERM', () => {
          removeHotFile();
          process.exit(0);
        });
      }
    },
  };
}

export default defineConfig({
  plugins: [react(), codeigniterHotPlugin()],
  base: '',
  publicDir: false,
  server: {
    host: 'localhost',
    port: 5173,
    strictPort: true,
    cors: true,
    origin: 'http://localhost:5173',
  },
  build: {
    outDir: 'public/build',
    emptyOutDir: true,
    manifest: true,
    rollupOptions: {
      input: {
        main: path.resolve(__dirname, 'resources/ts/main.tsx'),
      },
    },
  },
});
