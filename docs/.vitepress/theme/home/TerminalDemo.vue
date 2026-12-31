<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { host } from './host'
import { onFirstView, prefersStill } from './motion'

interface Line {
  command?: string
  output?: [style: string, text: string][]
}

// The output of core/resources/integrations/xbb, without its Delete line.
const lines: Line[] = [
  { command: 'xbb shot.png' },
  { output: [['ok', '✔'], ['strong', ' shot.png']] },
  { output: [['dim', '  Type'], ['', '     image/png · 184.2 KB']] },
  { output: [['dim', '  URL'], ['url', `      https://${host}/Ef.png`]] },
  { output: [['dim', '  Raw'], ['', `      https://${host}/raw/Ef.png`]] },
  { output: [['dim', '(copied to clipboard)']] },
  { output: [['', ' ']] },
  { command: 'git diff | xbb --plain --name patch.diff -' },
  { output: [['', `https://${host}/Vq.diff`]] },
]

const terminal = ref<HTMLElement>()
// Everything is shown until the page is ready to type it, so it also reads well without JavaScript.
const line = ref(lines.length)
const typed = ref(0)

let timer: ReturnType<typeof setTimeout> | undefined

function type() {
  const command = lines[line.value]?.command
  if (line.value >= lines.length) return

  if (command && typed.value < command.length) {
    typed.value++
    timer = setTimeout(type, typed.value === command.length ? 450 : 42)
    return
  }

  line.value++
  typed.value = 0
  timer = setTimeout(type, lines[line.value]?.command ? 1000 : 90)
}

onMounted(() => {
  const isBelowTheFold = terminal.value!.getBoundingClientRect().top > innerHeight
  if (isBelowTheFold && !prefersStill()) line.value = 0
})

onFirstView(terminal, () => {
  if (line.value === 0) timer = setTimeout(type, 400)
})

onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <div ref="terminal" class="terminal" tabindex="0" role="group" aria-label="Uploading from a terminal">
    <div v-for="({ command, output }, i) in lines" :key="i" class="line" :class="{ pending: i > line }">
      <template v-if="command">
        <span class="dim">$ </span>
        <span class="strong">{{ i === line ? command.slice(0, typed) : command }}</span>
        <template v-if="i === line"><span class="cursor" /><span class="pending">{{ command.slice(typed) }}</span></template>
      </template>
      <template v-else>
        <span v-for="([style, text], n) in output" :key="n" :class="[style, { pending: i === line }]">{{ text }}</span>
      </template>
    </div>
  </div>
</template>

<style scoped>
.terminal {
  align-self: center;
  overflow-x: auto;
  padding: 26px 28px;
  font-family: var(--vp-font-family-mono);
  font-size: 15px;
  line-height: 1.75;
  color: #e9eefa;
  background: #10182e;
  border-radius: 14px;
}

.dark .terminal {
  background: #060a17;
}

.line {
  display: flex;
  white-space: pre;
}

/* Hidden but in place, so that the box doesn't grow while it types. */
.pending {
  opacity: 0;
}

.strong {
  font-weight: 700;
  color: #fff;
}

.dim {
  color: #a5b1cc;
}

.url {
  color: #8ab4ff;
}

.ok {
  color: #4ade6a;
}

.cursor {
  width: 0.55em;
  height: 1.2em;
  margin: 0.27em -0.55em 0 0;
  background: #e9eefa;
}
</style>
