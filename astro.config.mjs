import { defineConfig } from 'astro/config';

export default defineConfig({
  base: process.env.PORTFOLIO_BASE_PATH || '/',
  build: { format: 'directory' },
});
