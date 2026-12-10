// @ts-check

import sitemap from '@astrojs/sitemap';

import tailwindcss from '@tailwindcss/vite';
import { defineConfig } from 'astro/config';
import icon from 'astro-icon';

// https://astro.build/config
export default defineConfig({
  // Off in the Studio preview; set to true to use the toolbar while developing.
  devToolbar: { enabled: false },

  vite: {
    server: {
      proxy: process.env.VBSMO_PHP_PORT
        ? {
            '^/api(?:\\.config)?\\.php(?:\\?|$)': {
              target: `http://127.0.0.1:${process.env.VBSMO_PHP_PORT}`,
              configure(proxy) {
                proxy.on('proxyReq', (upstream, request) => {
                  // The preview gateway sets the public host after forwarding to loopback.
                  const host = request.headers['x-forwarded-host'];
                  if (typeof host === 'string') upstream.setHeader('host', host);
                });
              },
            },
          }
        : undefined,
    },
    plugins: [tailwindcss()],
  },

  integrations: [sitemap(), icon()],
});
