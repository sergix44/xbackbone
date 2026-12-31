<script setup lang="ts">
import { withBase } from 'vitepress'
import { computed, onMounted, reactive, ref } from 'vue'
import { onFirstView, prefersStill } from './motion'
import { petalBoxes, petals, type Petal } from './petals'
import PetalScene from './PetalScene.vue'

const groups: { petal: Petal; title: string; items: string[]; link: { text: string; href: string } }[] = [
  {
    petal: 'red',
    title: 'Who sees it',
    items: [
      'Make each upload public or private',
      'Put a password on a single file',
      'Set a date when it expires',
      'Fix a typo in a paste and keep its link',
    ],
    link: { text: 'How sharing works', href: '/guide/getting-started' },
  },
  {
    petal: 'blue',
    title: 'Where it lives',
    items: [
      'Local disk, FTP, SFTP, Amazon S3 or anything compatible with it',
      'Identical files are stored only once',
      'Download everything you uploaded as a ZIP',
    ],
    link: { text: 'Set up storage', href: '/guide/storage' },
  },
  {
    petal: 'green',
    title: 'Who gets in',
    items: [
      'Passkeys, or a password with a two-factor code',
      'Open or closed sign-ups',
      'Administrators, and a disk quota for each user',
      'A searchable log of who did what',
    ],
    link: { text: 'Manage access', href: '/guide/configuration#runtime-settings' },
  },
  {
    petal: 'yellow',
    title: 'How it runs',
    items: [
      'SQLite, MySQL, MariaDB or PostgreSQL',
      'Update from the admin area or with Composer',
      'A REST API, documented on every instance',
      '35 themes, light and dark',
    ],
    link: { text: 'Read the API reference', href: '/clients/api' },
  },
]

function shape(petal: Petal) {
  const { x, y, width, height } = petalBoxes[petal]

  return {
    viewBox: `${x} ${y} ${width} ${height}`,
    style: {
      '--x': `${x + width / 2}px`,
      width: `calc(${width}px * var(--scale))`,
      height: `calc(${height}px * var(--scale))`,
    },
  }
}

const row = ref<HTMLElement>()
const drawings = ref<SVGSVGElement[]>([])
const isReady = ref(false)

// How many times each scene has played. Changing the key of a scene is what starts it again.
const plays = reactive<Record<Petal, number>>({ red: 0, blue: 0, green: 0, yellow: 0 })

// Until the first scene plays, the petals stand together as the logo.
const isWhole = computed(() => isReady.value && Object.values(plays).every((count) => count === 0))

onMounted(() => {
  isReady.value = !prefersStill() && row.value!.getBoundingClientRect().top > innerHeight
})

groups.forEach(({ petal }, i) => {
  onFirstView(
    () => drawings.value[i],
    () => plays[petal]++,
  )
})

function replay(petal: Petal) {
  if (plays[petal] > 0) plays[petal]++
}
</script>

<template>
  <div ref="row" class="groups" :class="{ whole: isWhole }">
    <section
      v-for="(group, i) in groups"
      :key="group.petal"
      class="group"
      :style="{ '--i': i }"
      @pointerenter="replay(group.petal)"
    >
      <svg ref="drawings" class="petal" v-bind="shape(group.petal)" aria-hidden="true">
        <path :d="petals[group.petal]" :style="{ fill: `var(--xbb-${group.petal})` }" />
        <g
          :key="plays[group.petal]"
          :class="{
            play: isReady || plays[group.petal] > 0,
            waiting: plays[group.petal] === 0,
            first: plays[group.petal] === 1,
          }"
          :clip-path="`url(#xbb-petal-${group.petal})`"
        >
          <PetalScene :petal="group.petal" />
        </g>
      </svg>
      <h3>{{ group.title }}</h3>
      <ul>
        <li v-for="item in group.items" :key="item">{{ item }}</li>
      </ul>
      <a :href="withBase(group.link.href)">{{ group.link.text }}</a>
    </section>
  </div>
</template>

<style scoped>
/* One scale for all four petals, so that side by side they add up to the logo again. */
.groups {
  --scale: 0.36;

  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 56px 40px;
}

.petal {
  display: block;
  align-self: end;
}

.play {
  --wait: 0s;
}

/* Holds a scene on its first frame until its petal is on screen. */
.waiting {
  --wait: 9999s;
}

h3 {
  margin-top: 22px;
  font-family: var(--xbb-font-display);
  font-size: 26px;
  font-weight: 800;
  line-height: 1.2;
}

ul {
  margin-block: 14px 16px;
}

li {
  padding-block: 7px;
  line-height: 1.5;
  color: var(--vp-c-text-2);
}

a {
  font-weight: 600;
  color: var(--vp-c-brand-1);
  text-decoration: underline;
  text-underline-offset: 4px;
}

@media (min-width: 640px) {
  .groups {
    --scale: 0.62;

    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .group {
    display: grid;
    grid-template-rows: 240px auto 1fr auto;
    justify-items: start;
  }
}

@media (min-width: 1080px) {
  .groups {
    --gap: 40px;

    grid-template-columns: repeat(4, minmax(0, 1fr));
    container-type: inline-size;
  }

  .petal {
    transition: transform 1s cubic-bezier(0.3, 0, 0.1, 1.08);
  }

  /*
   * Puts the petals together as the logo in the middle of the row. --x is the center of a petal in the
   * logo, whose own center is at 349px, and --i is the column it moves back to.
   */
  .whole .petal {
    --column: calc(var(--i) * (100cqw + var(--gap)) / 4);

    transform: translateX(calc(50cqw - 50% - var(--column) + (var(--x) - 349px) * var(--scale)));
    transition: none;
  }

  .first {
    --wait: calc(0.9s + var(--i) * 0.35s);
  }
}
</style>
