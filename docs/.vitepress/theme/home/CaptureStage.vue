<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import CloudArt from './CloudArt.vue'
import { host } from './host'
import { prefersStill } from './motion'

/** A rectangle, in pixels of the scene or in units of the artwork. */
interface Region {
  x: number
  y: number
  width: number
  height: number
}

interface Capture {
  id: number
  code: string
  view: Region
}

interface Point {
  x: number
  y: number
}

// What Sqids, the library XBackBone uses, returns for the first uploads of an instance.
const codes = ['Uk', 'gb', 'Ef', 'Vq', 'uw', 'OI', 'AX', 'p6', 'nJ']

const presets: Region[] = [
  { x: 262, y: 130, width: 190, height: 118 },
  { x: 452, y: 138, width: 132, height: 92 },
  { x: 36, y: 250, width: 158, height: 134 },
  { x: 560, y: 290, width: 104, height: 104 },
  { x: 168, y: 62, width: 236, height: 150 },
]

const visibleCaptures = 3
const smallestDrag = 12

const scene = ref<HTMLElement>()
const artwork = ref<SVGSVGElement>()
const pointer = ref<Point>()
const selection = ref<Region>()
const announcement = ref('')
const isShooting = ref(false)
const captures = ref<Capture[]>([{ id: 0, code: codes[0], view: presets[presets.length - 1] }])

let dragStart: Point | undefined
let touched = false
let frame = 0
let introTimer: ReturnType<typeof setTimeout> | undefined

const latest = computed(() => captures.value[0])

function toScene(event: PointerEvent): Point {
  const box = scene.value!.getBoundingClientRect()

  return {
    x: Math.min(Math.max(event.clientX - box.left, 0), box.width),
    y: Math.min(Math.max(event.clientY - box.top, 0), box.height),
  }
}

function between(a: Point, b: Point): Region {
  return {
    x: Math.min(a.x, b.x),
    y: Math.min(a.y, b.y),
    width: Math.abs(a.x - b.x),
    height: Math.abs(a.y - b.y),
  }
}

/** Scale and offset of the artwork inside the scene. */
function projection() {
  const box = scene.value!.getBoundingClientRect()
  const matrix = artwork.value!.getScreenCTM()!

  return { scale: matrix.a, left: matrix.e - box.left, top: matrix.f - box.top }
}

function toArtwork(region: Region): Region {
  const { scale, left, top } = projection()

  return {
    x: (region.x - left) / scale,
    y: (region.y - top) / scale,
    width: region.width / scale,
    height: region.height / scale,
  }
}

function toPixels(view: Region): Region {
  const { scale, left, top } = projection()

  return {
    x: view.x * scale + left,
    y: view.y * scale + top,
    width: view.width * scale,
    height: view.height * scale,
  }
}

function capture(region: Region) {
  const id = latest.value.id + 1
  const code = codes[id % codes.length]

  captures.value = [{ id, code, view: toArtwork(region) }, ...captures.value].slice(0, visibleCaptures)
  selection.value = undefined
}

function takeOver() {
  touched = true
  clearTimeout(introTimer)
  cancelAnimationFrame(frame)
  selection.value = undefined
  isShooting.value = false
}

function captureByHand(region: Region) {
  capture(region)
  announcement.value = `Captured. The link is ${host}/${latest.value.code}.png`
}

function onDown(event: PointerEvent) {
  if (event.button !== 0) return

  takeOver()
  dragStart = toScene(event)

  // A finger scrolls the page, so touch captures on tap instead of on drag.
  if (event.pointerType !== 'touch') {
    event.preventDefault()
    scene.value!.setPointerCapture(event.pointerId)
  }
}

function onMove(event: PointerEvent) {
  if (event.pointerType === 'touch') return

  pointer.value = toScene(event)
  if (dragStart) selection.value = between(dragStart, pointer.value)
}

function onUp(event: PointerEvent) {
  if (!dragStart) return

  const region = between(dragStart, toScene(event))
  dragStart = undefined

  const isDrag = region.width >= smallestDrag && region.height >= smallestDrag
  captureByHand(isDrag ? region : around(toScene(event)))
}

function onCancel() {
  dragStart = undefined
  selection.value = undefined
}

function around(point: Point): Region {
  const box = scene.value!.getBoundingClientRect()
  const width = Math.min(220, box.width * 0.45)
  const height = width * 0.62

  return {
    x: Math.min(Math.max(point.x - width / 2, 0), box.width - width),
    y: Math.min(Math.max(point.y - height / 2, 0), box.height - height),
    width,
    height,
  }
}

function drawAndCapture(view: Region, done: (region: Region) => void) {
  const target = toPixels(view)
  if (prefersStill()) return done(target)

  const duration = 900
  const startedAt = performance.now()

  const step = (now: number) => {
    const progress = Math.min((now - startedAt) / duration, 1)
    const eased = 1 - (1 - progress) ** 3

    selection.value = { ...target, width: target.width * eased, height: target.height * eased }
    if (progress < 1) frame = requestAnimationFrame(step)
    else done(target)
  }

  frame = requestAnimationFrame(step)
}

function takeScreenshot() {
  takeOver()
  isShooting.value = true
  drawAndCapture(presets[latest.value.id % presets.length], (region) => {
    isShooting.value = false
    captureByHand(region)
  })
}

onMounted(() => {
  if (prefersStill()) return

  introTimer = setTimeout(() => {
    if (!touched && scrollY < innerHeight / 2) drawAndCapture(presets[0], capture)
  }, 1200)
})

onBeforeUnmount(takeOver)

const px = (value: number) => `${value}px`

const selectionStyle = computed(
  () =>
    selection.value && {
      left: px(selection.value.x),
      top: px(selection.value.y),
      width: px(selection.value.width),
      height: px(selection.value.height),
    },
)

const viewBox = ({ x, y, width, height }: Region) => `${x} ${y} ${width} ${height}`

/** Keeps the crop in its own proportions, so that nothing outside the selection shows. */
const cropStyle = ({ width, height }: Region) => ({
  aspectRatio: `${width} / ${height}`,
  width: `min(100%, ${Math.round((190 * width) / height)}px)`,
})
</script>

<template>
  <CloudArt />

  <div class="stage">
    <div
      ref="scene"
      class="scene"
      @pointerdown="onDown"
      @pointermove="onMove"
      @pointerup="onUp"
      @pointercancel="onCancel"
      @pointerleave="pointer = undefined"
    >
      <svg
        ref="artwork"
        class="artwork"
        viewBox="20 20 658 391"
        preserveAspectRatio="xMidYMax meet"
        role="img"
        aria-label="The XBackBone cloud. Its four petals hold a sound wave, a picture, some code and a link."
      >
        <use href="#xbb-cloud" />
      </svg>

      <template v-if="pointer && !selection">
        <span class="hair hair-x" :style="{ top: px(pointer.y) }" />
        <span class="hair hair-y" :style="{ left: px(pointer.x) }" />
      </template>

      <div v-if="selection" class="selection" :style="selectionStyle">
        <span class="size">{{ Math.round(selection.width) }} × {{ Math.round(selection.height) }}</span>
      </div>
    </div>

    <div class="result">
      <TransitionGroup tag="ol" name="shot" class="shots">
        <li v-for="shot in captures" :key="shot.id" class="shot" :aria-hidden="shot !== latest">
          <p class="link">https://{{ host }}/{{ shot.code }}.png</p>
          <div class="embed">
            <p class="site">XBackBone</p>
            <p class="file">screenshot.png</p>
            <svg class="crop" :viewBox="viewBox(shot.view)" :style="cropStyle(shot.view)" aria-hidden="true">
              <use href="#xbb-cloud" />
            </svg>
          </div>
        </li>
      </TransitionGroup>

      <button type="button" class="shutter" :class="{ shooting: isShooting }" @click="takeScreenshot">
        <svg class="outline" aria-hidden="true"><rect width="100%" height="100%" rx="24" /></svg>
        <svg class="viewfinder" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M3 8V5a2 2 0 0 1 2-2h3M16 3h3a2 2 0 0 1 2 2v3M21 16v3a2 2 0 0 1-2 2h-3M8 21H5a2 2 0 0 1-2-2v-3" />
          <circle cx="12" cy="12" r="3.5" />
        </svg>
        Screenshot
      </button>
      <p class="visually-hidden" aria-live="polite">{{ announcement }}</p>
    </div>
  </div>
</template>

<style scoped>
.stage {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 32px;
}

.scene {
  position: relative;
  overflow: hidden;
  cursor: crosshair;
  user-select: none;
  -webkit-user-select: none;
}

.artwork {
  display: block;
  width: 100%;
  aspect-ratio: 658 / 391;
}

.hair {
  position: absolute;
  pointer-events: none;
  background: var(--vp-c-text-1);
  opacity: 0.45;
}

.hair-x {
  inset-inline: 0;
  height: 1px;
}

.hair-y {
  inset-block: 0;
  width: 1px;
}

.selection {
  position: absolute;
  pointer-events: none;
  outline: 2px dashed #fff;
  box-shadow: 0 0 0 200vmax rgba(16, 24, 46, 0.55);
}

.size {
  position: absolute;
  right: 6px;
  bottom: 6px;
  padding: 1px 7px;
  font-family: var(--vp-font-family-mono);
  font-size: 13px;
  line-height: 1.5;
  white-space: nowrap;
  color: #fff;
  background: var(--xbb-ink);
  border-radius: 4px;
}

.result {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 20px;
  align-content: end;
  padding-bottom: 40px;
}

.shots {
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 1fr);
}

/*
 * Every capture shares one cell. The older ones turn around their bottom right corner,
 * so they show above and beside the latest and never cover the button below.
 */
.shot {
  grid-area: 1 / 1;
  align-self: end;
  padding: 16px;
  background: var(--vp-c-bg-elv);
  border: 1px solid var(--vp-c-divider);
  border-radius: 16px 16px 16px 4px;
  box-shadow: 0 18px 40px -18px rgba(16, 24, 46, 0.35);
  transform-origin: 100% 100%;
  transition:
    transform 0.45s cubic-bezier(0.2, 0.9, 0.3, 1.15),
    opacity 0.3s ease;
}

.shot:nth-child(1) {
  z-index: 3;
}

.shot:nth-child(2) {
  z-index: 2;
  transform: rotate(2.5deg);
}

.shot:nth-child(3) {
  z-index: 1;
  transform: rotate(5deg);
}

.shot-enter-from {
  opacity: 0;
  transform: translateX(-200px) scale(0.55);
}

.shot-leave-to {
  opacity: 0;
}

/* Turns off the position animation of TransitionGroup, which would fight the rotation. */
.shot-move {
  transition: none;
}

.link {
  font-family: var(--vp-font-family-mono);
  font-size: 14px;
  overflow-wrap: anywhere;
  color: var(--vp-c-brand-1);
}

.embed {
  margin-top: 10px;
  padding: 10px 14px 14px;
  background: var(--vp-c-bg-soft);
  border-left: 4px solid var(--xbb-blue);
  border-radius: 4px 10px 10px 4px;
}

.site {
  font-size: 13px;
  color: var(--vp-c-text-2);
}

.file {
  font-weight: 700;
}

.crop {
  display: block;
  max-width: 100%;
  margin-top: 10px;
  background: var(--vp-c-bg);
  border-radius: 6px;
}

.shutter {
  position: relative;
  display: flex;
  gap: 10px;
  align-items: center;
  justify-self: start;
  padding-inline: 20px 24px;
  font-weight: 600;
  line-height: 48px;
  color: var(--vp-c-text-1);
  border-radius: 24px;
  transition: background-color 0.2s;
}

.shutter:hover,
.shutter.shooting {
  background: var(--vp-c-brand-soft);
}

/* The moving dashes that capture tools draw around a selection. */
.outline {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  overflow: visible;
  fill: none;
  stroke: var(--vp-c-brand-1);
  stroke-width: 2;
  stroke-dasharray: 7 5;
  animation: march 0.9s linear infinite;
}

@keyframes march {
  to {
    stroke-dashoffset: -12;
  }
}

.viewfinder {
  width: 22px;
  height: 22px;
  fill: none;
  stroke: currentColor;
  stroke-width: 2;
  stroke-linecap: round;
}

.viewfinder > * {
  transform-origin: 12px 12px;
  transition: transform 0.25s cubic-bezier(0.2, 0.9, 0.3, 1.4);
}

.viewfinder circle {
  fill: var(--xbb-red);
  stroke: none;
}

.shutter:hover .viewfinder path {
  transform: scale(0.84);
}

.shutter:hover .viewfinder circle {
  transform: scale(1.2);
}

.shutter.shooting .viewfinder path {
  transform: scale(0.7);
}

.shutter.shooting .viewfinder circle {
  transform: scale(1.5);
}

@media (min-width: 960px) {
  .stage {
    grid-template-columns: minmax(0, 820px) 330px;
    gap: 48px;
    justify-content: space-between;
  }

}

@media (prefers-reduced-motion: reduce) {
  .outline {
    animation: none;
  }

  .shot,
  .viewfinder > * {
    transition: none;
  }
}
</style>
