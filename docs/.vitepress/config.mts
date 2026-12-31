import { defineConfig } from 'vitepress'

const description =
  'Self-hosted file sharing. Your capture tool uploads the screenshot to your own server ' +
  'and puts a short link on your clipboard.'

const repo = 'https://github.com/sergix44/XBackBone'
const site = 'https://xbackbone.app'

// https://vitepress.dev/reference/site-config
export default defineConfig({
  lang: 'en-US',
  title: 'XBackBone',
  titleTemplate: ':title · XBackBone',
  description,

  // Served from the domain root. Change to '/<repo>/' if you ever host it
  // under a GitHub Pages project subpath instead of a custom domain.
  base: '/',

  cleanUrls: true,
  lastUpdated: true,
  metaChunk: true,

  head: [
    ['link', { rel: 'icon', type: 'image/x-icon', href: '/favicon.ico' }],
    ['meta', { name: 'theme-color', content: '#317bfb' }],
    ['meta', { property: 'og:type', content: 'website' }],
    ['meta', { property: 'og:locale', content: 'en' }],
    ['meta', { property: 'og:title', content: 'XBackBone' }],
    ['meta', { property: 'og:description', content: description }],
    ['meta', { property: 'og:image', content: `${site}/og.png` }],
    ['meta', { property: 'og:image:width', content: '1200' }],
    ['meta', { property: 'og:image:height', content: '630' }],
    ['meta', { name: 'twitter:card', content: 'summary_large_image' }],
  ],

  sitemap: {
    hostname: site,
  },

  themeConfig: {
    // https://vitepress.dev/reference/default-theme-config
    logo: '/logo.png',
    siteTitle: '<b>X</b>Back<b>Bone</b>',

    nav: [
      { text: 'Docs', link: '/guide/getting-started', activeMatch: '/guide/' },
      { text: 'Clients', link: '/clients/', activeMatch: '/clients/' },
      {
        text: 'More',
        items: [
          { text: 'Changelog', link: `${repo}/blob/master/CHANGELOG.md` },
          { text: 'v3 docs', link: '/v3/', target: '_blank', rel: 'noreferrer' },
        ],
      },
    ],

    sidebar: [
      {
        text: 'Introduction',
        items: [
          { text: 'What is XBackBone?', link: '/guide/getting-started' },
        ],
      },
      {
        text: 'Setup',
        items: [
          { text: 'Installation', link: '/guide/installation' },
          { text: 'Configuration', link: '/guide/configuration' },
          { text: 'Storage backends', link: '/guide/storage' },
          { text: 'Upgrading', link: '/guide/upgrading' },
          { text: 'Importing', link: '/guide/legacy-import' },
        ],
      },
      {
        text: 'Clients',
        items: [
          { text: 'ShareX', link: '/clients/sharex' },
          { text: 'Xerahs', link: '/clients/xerahs' },
          { text: 'ScreenCloud', link: '/clients/screencloud' },
          { text: 'ishare', link: '/clients/ishare' },
          { text: 'Spectacle', link: '/clients/spectacle' },
          { text: 'macOS', link: '/clients/macos' },
          { text: 'CLI', link: '/clients/cli-scripts' },
          { text: 'REST API', link: '/clients/api' },
        ],
      },
      {
        text: 'Contributing',
        items: [
          { text: 'Developer guide', link: '/guide/developer' },
        ],
      },
    ],

    socialLinks: [{ icon: 'github', link: repo }],

    search: {
      provider: 'local',
    },

    editLink: {
      pattern: `${repo}/edit/master/docs/:path`,
      text: 'Edit this page on GitHub',
    },

    footer: {
      message: 'Released under the Apache 2.0 License.',
      copyright: 'Copyright © 2018–present Sergio Brighenti',
    },
  },
})
