<script setup lang="ts">
import { withBase } from 'vitepress'
import { computed, onMounted, ref } from 'vue'

const systems = ['Windows', 'macOS', 'Linux'] as const
type System = (typeof systems)[number]

const clients: { name: string; link: string; systems: System[]; setup: string }[] = [
  {
    name: 'ShareX',
    link: '/clients/sharex',
    systems: ['Windows'],
    setup: 'Download the config and double-click it. Images, text, files and short links all go to your server.',
  },
  {
    name: 'macOS Share sheet',
    link: '/clients/macos',
    systems: ['macOS'],
    setup: 'Run the installer to get “Upload to XBackBone” in the Share and Services menus.',
  },
  {
    name: 'ishare',
    link: '/clients/ishare',
    systems: ['macOS'],
    setup: 'Download the config and double-click it.',
  },
  {
    name: 'Spectacle and the KDE Share menu',
    link: '/clients/spectacle',
    systems: ['Linux'],
    setup: 'Run the installer to share from Spectacle, Dolphin and other KDE apps.',
  },
  {
    name: 'Xerahs',
    link: '/clients/xerahs',
    systems: ['Windows', 'macOS', 'Linux'],
    setup: 'Download the config and import it.',
  },
  {
    name: 'ScreenCloud',
    link: '/clients/screencloud',
    systems: ['Windows', 'macOS', 'Linux'],
    setup: 'Copy the install link and paste it into ScreenCloud.',
  },
  {
    name: 'Command line',
    link: '/clients/cli-scripts',
    systems: ['macOS', 'Linux'],
    setup: 'Download one script. It uploads files, screenshots and anything you pipe into it.',
  },
]

const system = ref<System>('Windows')
const available = computed(() => clients.filter((client) => client.systems.includes(system.value)))

onMounted(() => {
  const agent = navigator.userAgent

  if (/Mac|iPhone|iPad/.test(agent)) system.value = 'macOS'
  else if (/Linux|X11/.test(agent) && !/Android/.test(agent)) system.value = 'Linux'
})
</script>

<template>
  <div class="picker">
    <fieldset class="systems">
      <legend class="visually-hidden">Your operating system</legend>
      <label v-for="name in systems" :key="name">
        <input v-model="system" type="radio" name="system" :value="name" />
        <span>{{ name }}</span>
      </label>
    </fieldset>

    <ul class="clients">
      <li v-for="client in available" :key="client.name">
        <a :href="withBase(client.link)">{{ client.name }}</a>
        <p>{{ client.setup }}</p>
      </li>
    </ul>
  </div>
</template>

<style scoped>
.systems {
  display: flex;
  width: fit-content;
  padding: 4px;
  background: var(--vp-c-bg-soft);
  border: 1px solid var(--vp-c-divider);
  border-radius: 26px;
}

.systems label {
  position: relative;
}

.systems input {
  position: absolute;
  inset: 0;
  opacity: 0;
  cursor: pointer;
}

.systems span {
  display: block;
  padding: 7px 20px;
  font-weight: 600;
  border-radius: 22px;
}

.systems input:checked + span {
  color: #fff;
  background: var(--vp-c-brand-3);
}

.systems input:focus-visible + span {
  outline: 3px solid var(--xbb-blue);
  outline-offset: 2px;
}

.clients {
  margin-top: 28px;
}

.clients li {
  padding-block: 16px;
  border-top: 1px solid var(--vp-c-divider);
}

.clients li:first-child {
  border-top: 0;
}

.clients a {
  font-family: var(--xbb-font-display);
  font-size: 21px;
  font-weight: 800;
  text-decoration: underline;
  text-decoration-color: var(--vp-c-border);
  text-underline-offset: 5px;
}

.clients a:hover {
  color: var(--vp-c-brand-1);
  text-decoration-color: currentColor;
}

.clients p {
  margin-top: 4px;
  line-height: 1.55;
  color: var(--vp-c-text-2);
}
</style>
