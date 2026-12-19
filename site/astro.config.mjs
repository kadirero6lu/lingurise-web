// @ts-check
import fs from 'node:fs';
import path from 'node:path';
import { defineConfig } from 'astro/config';
import sitemap from '@astrojs/sitemap';

// Blog yazılarının gerçek yayın/güncelleme tarihlerini sitemap lastmod için oku
const blogDir = path.resolve('src/content/blog');
/** @type {Record<string, string>} */
const blogDates = {};
if (fs.existsSync(blogDir)) {
  for (const file of fs.readdirSync(blogDir)) {
    if (!file.endsWith('.md')) continue;
    const raw = fs.readFileSync(path.join(blogDir, file), 'utf8');
    const updated = raw.match(/^updated:\s*(\d{4}-\d{2}-\d{2})/m)?.[1];
    const published = raw.match(/^date:\s*(\d{4}-\d{2}-\d{2})/m)?.[1];
    const slug = file.replace(/\.md$/, '');
    if (updated || published) blogDates[`/blog/${slug}/`] = new Date(updated ?? published ?? '').toISOString();
  }
}
const siteUpdated = new Date().toISOString();

export default defineConfig({
  site: 'https://lingurise.com',
  trailingSlash: 'always',
  build: { format: 'directory', inlineStylesheets: 'auto' },
  integrations: [
    sitemap({
      serialize(item) {
        const pathname = new URL(item.url).pathname;
        item.lastmod = blogDates[pathname] ?? siteUpdated;
        return item;
      },
    }),
  ],
  image: { responsiveStyles: true },
  prefetch: { prefetchAll: true, defaultStrategy: 'hover' },
});
