<script setup lang="ts">
import { useElementVisibility, useIntervalFn } from '@vueuse/core'
import { computed, onMounted, ref, watch } from 'vue'
import { host } from './host'
import { prefersStill } from './motion'

const kinds = [
  { id: 'image', label: 'Image', file: 'gb.png', name: 'mountains.png', text: 'Shown at full size, with a thumbnail for the embed.' },
  { id: 'video', label: 'Video', file: 'Ef.mp4', name: 'match-point.mp4', text: 'Plays in the page. A thumbnail is made when ffmpeg is installed.' },
  { id: 'audio', label: 'Audio', file: 'Vq.mp3', name: 'demo-take-3.mp3', text: 'Drawn as a waveform you can click through.' },
  { id: 'pdf', label: 'PDF', file: 'uw.pdf', name: 'invoice.pdf', text: 'Opens in the page, with nothing to download first.' },
  { id: 'code', label: 'Code', file: 'OI.php', name: 'routes.php', text: 'Highlighted by language, with line numbers.' },
  { id: 'markdown', label: 'Markdown', file: 'AX.md', name: 'notes.md', text: 'Rendered, with the source one click away.' },
  { id: 'link', label: 'Short link', file: 'p6', name: 'example.com', text: 'Shows where it goes before opening it.' },
] as const

type Kind = (typeof kinds)[number]['id']

const selected = ref<Kind>('image')
const current = computed(() => kinds.find((kind) => kind.id === selected.value)!)

const waveform = Array.from({ length: 72 }, (_, i) =>
  Math.round(14 + 62 * Math.abs(Math.sin(i * 0.41) * Math.cos(i * 0.13)) + 18 * Math.abs(Math.sin(i * 1.9))),
)

const previews = ref<HTMLElement>()
const isVisible = useElementVisibility(previews, { threshold: 0.4 })
const canMove = ref(false)
const isLive = computed(() => canMove.value && isVisible.value)

// The previews show themselves one after the other, until the visitor picks one or all had their turn.
const isTouring = ref(true)
const elapsed = ref(0)

onMounted(() => (canMove.value = !prefersStill()))
watch(selected, () => (elapsed.value = 0))
useIntervalFn(() => isLive.value && (elapsed.value += 0.25), 250)

/** The tour has no timer: it follows the bar that fills the selected type, so pausing one pauses both. */
function showNext() {
  const next = (kinds.indexOf(current.value) + 1) % kinds.length

  selected.value = kinds[next].id
  if (next === 0) isTouring.value = false
}

const clock = (seconds: number) => `0:${String(Math.floor(seconds)).padStart(2, '0')}`

const videoLength = 41
const videoTime = computed(() => (14 + elapsed.value) % videoLength)
const audioLength = 24
const audioTime = computed(() => (8 + elapsed.value) % audioLength)
const playedBars = computed(() => (audioTime.value / audioLength) * waveform.length)

const showsSource = computed(() => isLive.value && elapsed.value < 1.75)
</script>

<template>
  <div ref="previews" class="previews" :class="{ live: isLive, touring: isTouring }">
    <fieldset class="kinds">
      <legend class="visually-hidden">File type to preview</legend>
      <label v-for="kind in kinds" :key="kind.id" class="kind">
        <input v-model="selected" type="radio" name="file-kind" :value="kind.id" @change="isTouring = false" />
        <span @animationend="showNext">{{ kind.label }}</span>
      </label>
    </fieldset>

    <div class="page">
      <div class="bar" aria-hidden="true">
        <span class="address">{{ host }}/{{ current.file }}</span>
        <span class="action">Copy link</span>
        <span class="action">{{ selected === 'link' ? 'Open link' : 'Download' }}</span>
      </div>

      <div class="media" aria-hidden="true">
        <svg v-if="selected === 'image'" class="picture" viewBox="0 0 480 220" preserveAspectRatio="xMidYMid slice">
          <rect width="480" height="220" fill="#317bfb" />
          <circle class="sun" cx="118" cy="66" r="25" fill="#fff" />
          <path d="M0 168 76 96 142 158 246 48 338 142 396 92 480 160V220H0Z" fill="#1c5fe0" />
          <path d="m246 48 31 32-17-5-13 16-15-14-17 9Z" fill="#fff" />
          <path d="M0 200 96 136 170 190 262 128 352 192 424 148 480 184V220H0Z" fill="#1346b0" />
        </svg>

        <div v-else-if="selected === 'video'" class="video">
          <svg viewBox="0 0 400 225" preserveAspectRatio="xMidYMid slice">
            <rect width="400" height="225" fill="#02ad22" />
            <path d="M0 60H400V225H0Z" fill="#048f20" />
            <path d="M60 225 150 60H250L340 225M92 166H308M200 60V166" fill="none" stroke="#fff" stroke-width="3" />
            <path d="M40 132H360" stroke="#fff" stroke-width="5" />
            <circle class="ball" cx="268" cy="96" r="7" fill="#fdbf00" />
          </svg>
          <div class="controls">
            <span class="play" />
            <span class="track"><span :style="{ width: `${(videoTime / videoLength) * 100}%` }" /></span>
            <span class="time">{{ clock(videoTime) }} / {{ clock(videoLength) }}</span>
          </div>
        </div>

        <div v-else-if="selected === 'audio'" class="audio">
          <div class="waveform">
            <span
              v-for="(height, i) in waveform"
              :key="i"
              :class="{ played: i < playedBars }"
              :style="{ height: `${height}%` }"
            />
          </div>
          <div class="controls">
            <span class="play" />
            <span class="time">{{ clock(audioTime) }} / {{ clock(audioLength) }}</span>
          </div>
        </div>

        <div v-else-if="selected === 'pdf'" class="pdf">
          <div class="sheet">
            <b>Invoice</b>
            <i style="width: 46%" /><i style="width: 38%" />
            <hr />
            <i /><i /><i style="width: 82%" />
            <hr />
            <i class="total" />
            <hr />
            <i /><i style="width: 90%" /><i style="width: 64%" />
          </div>
        </div>

        <div v-else-if="selected === 'code'" class="code">
          <div class="lines"><span v-for="line in 6" :key="line">{{ line }}</span></div>
          <pre><span class="k">Route</span>::<span class="f">middleware</span>(<span class="s">'auth'</span>)
    -><span class="f">group</span>(<span class="k">function</span> () {
        <span class="k">Route</span>::<span class="f">get</span>(<span class="s">'dashboard'</span>, <span class="k">Dashboard</span>::class);
        <span class="k">Route</span>::<span class="f">get</span>(<span class="s">'uploads'</span>, <span class="k">Uploads</span>::class);
        <span class="k">Route</span>::<span class="f">get</span>(<span class="s">'settings'</span>, <span class="k">Settings</span>::class);
    });</pre>
        </div>

        <div v-else-if="selected === 'markdown'" class="markdown">
          <p class="tabs">
            <span :class="{ active: !showsSource }">Rendered</span>
            <span :class="{ active: showsSource }">Source</span>
          </p>
          <pre v-if="showsSource" class="note"># Before the release

- Update the changelog
- Tag `4.0.0`
- Write the announcement</pre>
          <div v-else class="note">
            <h4>Before the release</h4>
            <ul>
              <li>Update the changelog</li>
              <li>Tag <code>4.0.0</code></li>
              <li>Write the announcement</li>
            </ul>
          </div>
        </div>

        <div v-else class="redirect">
          <p>You are about to be redirected to:</p>
          <p class="target">https://example.com/a/very/long/address?with=parameters</p>
          <span class="open">Open link</span>
        </div>
      </div>

      <p class="caption" :aria-live="isTouring ? 'off' : 'polite'">
        <b>{{ current.name }}</b>
        {{ current.text }}
      </p>
    </div>
  </div>
</template>

<style scoped>
.previews {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 24px;
}

.kinds {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  border: 0;
}

.kind {
  position: relative;
  cursor: pointer;
}

.kind input {
  position: absolute;
  inset: 0;
  opacity: 0;
  cursor: pointer;
}

.kind span {
  position: relative;
  display: block;
  overflow: hidden;
  padding: 7px 16px;
  font-family: var(--xbb-font-display);
  font-size: 18px;
  font-weight: 300;
  border-radius: 22px;
}

.kind:hover span {
  background: var(--vp-c-brand-soft);
}

.kind input:checked + span {
  font-weight: 800;
  color: #fff;
  background: var(--vp-c-brand-3);
}

.kind input:focus-visible + span {
  outline: 3px solid var(--xbb-blue);
  outline-offset: 2px;
}

.page {
  overflow: hidden;
  background: var(--vp-c-bg-elv);
  border: 1px solid var(--vp-c-divider);
  border-radius: 14px;
}

.bar {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  font-size: 14px;
  border-bottom: 1px solid var(--vp-c-divider);
}

.address {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  font-family: var(--vp-font-family-mono);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.action {
  padding: 3px 11px;
  white-space: nowrap;
  color: var(--vp-c-brand-1);
  background: var(--vp-c-brand-soft);
  border-radius: 6px;
}

.media {
  display: grid;
  grid-template-rows: minmax(0, 1fr);
  grid-template-columns: minmax(0, 1fr);
  height: clamp(260px, 32vw, 400px);
  background: var(--vp-c-bg-soft);
}

.picture,
.video svg {
  width: 100%;
  height: 100%;
}

.video {
  position: relative;
  min-height: 0;
}

.controls {
  display: flex;
  align-items: center;
  gap: 14px;
}

.video .controls {
  position: absolute;
  inset: auto 0 0;
  padding: 14px 18px;
  color: #fff;
  background: rgba(16, 24, 46, 0.8);
}

.play {
  display: grid;
  flex: none;
  place-items: center;
  width: 38px;
  height: 38px;
  background: var(--vp-c-brand-3);
  border-radius: 50%;
}

.play::after {
  content: '';
  margin-left: 3px;
  border-block: 7px solid transparent;
  border-left: 11px solid #fff;
}

.track {
  flex: 1;
  height: 5px;
  background: rgba(255, 255, 255, 0.35);
  border-radius: 3px;
}

.track span {
  display: block;
  height: 100%;
  background: #fff;
  border-radius: 3px;
}

.time {
  font-family: var(--vp-font-family-mono);
  font-size: 14px;
}

.audio {
  display: flex;
  flex-direction: column;
  gap: 24px;
  justify-content: center;
  padding: 24px clamp(18px, 5vw, 56px);
}

.waveform {
  display: flex;
  gap: 3px;
  align-items: center;
  height: clamp(100px, 14vw, 180px);
}

.waveform span {
  flex: 1;
  background: var(--vp-c-border);
  border-radius: 3px;
}

.waveform .played {
  background: var(--xbb-red);
}

.pdf {
  overflow: hidden;
  padding-top: 28px;
}

.sheet {
  width: min(330px, 78%);
  height: 560px;
  margin-inline: auto;
  padding: 32px;
  color: var(--xbb-ink);
  background: #fff;
  box-shadow: 0 6px 24px rgba(16, 24, 46, 0.18);
}

.sheet b {
  display: block;
  margin-bottom: 18px;
  font-family: var(--xbb-font-display);
  font-size: 26px;
  font-weight: 800;
}

.sheet i {
  display: block;
  height: 8px;
  margin-bottom: 10px;
  background: #d5dbe8;
  border-radius: 4px;
}

.sheet hr {
  margin: 20px 0;
  border: 0;
  border-top: 1px solid #d5dbe8;
}

.sheet .total {
  width: 34%;
  height: 14px;
  margin-left: auto;
  background: var(--xbb-yellow);
}

.code {
  display: flex;
  align-items: center;
  overflow: auto;
  font-family: var(--vp-font-family-mono);
  font-size: clamp(13px, 1.4vw, 17px);
  line-height: 1.9;
}

.code pre {
  font: inherit;
}

.lines {
  padding-inline: 24px 18px;
  text-align: right;
  color: var(--vp-c-text-3);
}

.lines span {
  display: block;
}

.code .k {
  color: var(--vp-c-brand-1);
}

.code .f {
  color: var(--vp-c-purple-1);
}

.code .s {
  color: var(--vp-c-green-1);
}

.markdown {
  align-self: stretch;
  background: var(--vp-c-bg-elv);
}

.tabs {
  display: flex;
  gap: 20px;
  justify-content: flex-end;
  padding-inline: 20px;
  border-bottom: 1px solid var(--vp-c-divider);
}

.tabs > * {
  padding-block: 9px;
}

.tabs span {
  color: var(--vp-c-text-2);
}

.tabs .active {
  font-weight: 700;
  color: var(--vp-c-text-1);
  box-shadow: inset 0 -2px;
}

.note {
  max-width: 520px;
  margin-inline: auto;
  padding: 32px 24px;
}

.note h4 {
  margin-bottom: 14px;
  font-size: 26px;
  font-weight: 700;
}

.note li {
  margin-left: 22px;
  line-height: 1.9;
  list-style: disc;
}

.note code {
  padding: 2px 6px;
  font-family: var(--vp-font-family-mono);
  font-size: 0.9em;
  background: var(--vp-c-bg-soft);
  border-radius: 4px;
}

.redirect {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding: 24px;
  text-align: center;
}

.redirect .target {
  font-family: var(--vp-font-family-mono);
  overflow-wrap: anywhere;
  color: var(--vp-c-brand-1);
  text-decoration: underline;
}

.redirect .open {
  margin-top: 8px;
  padding: 8px 18px;
  font-weight: 600;
  color: #fff;
  background: var(--vp-c-brand-3);
  border-radius: 8px;
}

.caption {
  padding: 14px 18px;
  color: var(--vp-c-text-2);
  border-top: 1px solid var(--vp-c-divider);
}

.caption b {
  margin-right: 8px;
  color: var(--vp-c-text-1);
}

/* Room for the longest caption, so that the page below doesn't move during the tour. */
@media (max-width: 639px) {
  .caption {
    min-height: 104px;
  }
}

.touring .kind input:checked + span::after {
  content: '';
  position: absolute;
  inset: 0;
  background: rgba(16, 24, 46, 0.35);
  transform-origin: 0 0;
  animation: fill 4.5s linear both paused;
}

.touring.live .kind input:checked + span::after {
  animation-play-state: running;
}

.touring:hover .kind input:checked + span::after,
.touring:has(:focus-visible) .kind input:checked + span::after {
  animation-play-state: paused;
}

.live .sun {
  animation: rise 1.6s cubic-bezier(0.2, 0.7, 0.2, 1) both;
}

.live .ball {
  animation: rally 3.2s linear infinite;
}

.live .sheet {
  animation: scroll 3.6s 0.6s ease-in-out both;
}

/* The code starts plain and gets its colors line by line. */
.live .code pre span {
  animation: plain 0.5s 0.3s both;
}

.live .code pre span:nth-child(n + 4) {
  animation-delay: 0.55s;
}

.live .code pre span:nth-child(n + 6) {
  animation-delay: 0.8s;
}

.live .code pre span:nth-child(n + 10) {
  animation-delay: 1.05s;
}

.live .code pre span:nth-child(n + 14) {
  animation-delay: 1.3s;
}

.live .redirect .target {
  animation: reveal 1.2s 0.2s steps(28) both;
}

.live .redirect .open {
  animation: press 0.5s 2s both;
}

@keyframes fill {
  from {
    transform: scaleX(0);
  }
}

@keyframes rise {
  from {
    transform: translateY(105px);
  }
}

/* From the far side over the net, back, and across to the other corner. */
@keyframes rally {
  0%,
  100% {
    transform: translate(-30px, -22px);
  }

  12% {
    transform: translate(-60px, -4px);
  }

  25% {
    transform: translate(-128px, 76px);
  }

  37% {
    transform: translate(-112px, -2px);
  }

  50% {
    transform: translate(-104px, -24px);
  }

  62% {
    transform: translate(-70px, -6px);
  }

  75% {
    transform: translate(6px, 74px);
  }

  87% {
    transform: translate(-14px, -4px);
  }
}

@keyframes scroll {
  to {
    transform: translateY(-120px);
  }
}

@keyframes plain {
  from {
    color: var(--vp-c-text-1);
  }
}

@keyframes reveal {
  from {
    clip-path: inset(-4px 100% -4px 0);
  }

  to {
    clip-path: inset(-4px 0 -4px 0);
  }
}

@keyframes press {
  50% {
    transform: scale(0.92);
  }
}

@media (min-width: 960px) {
  .previews {
    grid-template-columns: 190px minmax(0, 1fr);
    gap: 48px;
  }

  .kinds {
    flex-direction: column;
    align-items: flex-start;
  }

  .kind span {
    padding: 8px 20px;
    font-size: 22px;
    border-radius: 24px;
  }
}
</style>
