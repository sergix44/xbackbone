import DefaultTheme from 'vitepress/theme-without-fonts'
import { h } from 'vue'
import '@fontsource/m-plus-rounded-1c/latin-300.css'
import '@fontsource/m-plus-rounded-1c/latin-800.css'
import '@fontsource-variable/atkinson-hyperlegible-next'
import '@fontsource-variable/atkinson-hyperlegible-mono'
import Banner from './Banner.vue'
import './style.css'

export default {
  extends: DefaultTheme,
  Layout() {
    return h(DefaultTheme.Layout, null, {
      'layout-top': () => h(Banner),
    })
  },
}
