import type { EnhanceAppContext } from 'vitepress'
import DefaultTheme from 'vitepress/theme-without-fonts'
import { h } from 'vue'
import '@fontsource/m-plus-rounded-1c/latin-300.css'
import '@fontsource/m-plus-rounded-1c/latin-800.css'
import '@fontsource-variable/atkinson-hyperlegible-next'
import '@fontsource-variable/atkinson-hyperlegible-mono'
import Banner from './Banner.vue'
import HomePage from './home/HomePage.vue'
import './style.css'

export default {
  extends: DefaultTheme,
  Layout() {
    return h(DefaultTheme.Layout, null, {
      'layout-top': () => h(Banner),
    })
  },
  enhanceApp({ app }: EnhanceAppContext) {
    // Not imported by index.md: VitePress removes the static content from the scripts of the pages,
    // so what the home page shows only later, like the previews of the files, would be empty.
    app.component('HomePage', HomePage)
  },
}
