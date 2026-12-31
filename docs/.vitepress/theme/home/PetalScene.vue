<script setup lang="ts">
import type { Petal } from './petals'

defineProps<{ petal: Petal }>()
</script>

<!-- What each group is about, drawn in the coordinates of the logo. At rest every scene shows how it ends. -->
<template>
  <!-- A lock closes. -->
  <g v-if="petal === 'red'" class="lock">
    <path class="shackle" d="M94 326V306a18 18 0 0 1 36 0V326" fill="none" stroke="#fff" stroke-width="10" />
    <rect x="80" y="322" width="64" height="50" rx="9" fill="#fff" />
    <path d="M112 341v12" stroke="#f9241d" stroke-width="9" stroke-linecap="round" />
  </g>

  <!-- A second, identical file turns out to be the first one, so the server stores only one. -->
  <g v-else-if="petal === 'blue'">
    <g v-for="(y, i) in [214, 256]" :key="y">
      <rect x="211" :y="y" width="134" height="33" rx="8" fill="#1346b0" />
      <circle class="light" :style="{ '--i': i }" cx="231" :cy="y + 16.5" r="6" fill="#fff" />
      <path :d="`M284 ${y + 16.5}h42`" stroke="#317bfb" stroke-width="6" stroke-linecap="round" />
    </g>
    <g v-for="file in ['original', 'copy']" :key="file" :class="file">
      <path d="M248 88h39l21 21v69a8 8 0 0 1-8 8h-52a8 8 0 0 1-8-8V96a8 8 0 0 1 8-8Z" fill="#fff" stroke="#317bfb" stroke-width="4" />
      <path d="M255 132h38M255 148h38M255 164h22" stroke="#317bfb" stroke-width="6" stroke-linecap="round" />
    </g>
  </g>

  <!-- A two-factor code is typed and accepted. -->
  <g v-else-if="petal === 'green'">
    <circle
      v-for="(x, i) in [455, 475, 495, 523, 543, 563]"
      :key="x"
      class="digit"
      :style="{ '--i': i }"
      :cx="x"
      cy="205"
      r="7.5"
      fill="#fff"
    />
    <path
      class="check"
      d="m474 262 20 20 38-42"
      pathLength="1"
      fill="none"
      stroke="#fff"
      stroke-width="13"
      stroke-linecap="round"
      stroke-linejoin="round"
    />
  </g>

  <!-- An update runs. -->
  <g v-else transform="translate(612 346)">
    <g class="update" fill="none" stroke="#2b2a29" stroke-width="9" stroke-linecap="round" stroke-linejoin="round">
      <path d="M25.4 9.2A27 27 0 1 1 20.7-17.4" />
      <path d="M22-35v19H3" />
    </g>
  </g>
</template>

<style scoped>
/* `.play` is set by PetalFeatures, `--wait` holds the scenes back while the logo comes apart. */
.play .shackle {
  animation: close 1.1s var(--wait) both;
}

.play .lock {
  transform-box: fill-box;
  transform-origin: center;
  animation: pop 0.35s calc(var(--wait) + 0.8s) both;
}

.play .copy {
  animation: join 1.3s var(--wait) both;
}

.play .original {
  transform-box: fill-box;
  transform-origin: center;
  animation: pop 0.35s calc(var(--wait) + 1.15s) both;
}

.play .light {
  animation: blink 0.3s calc(var(--wait) + 1.4s + var(--i) * 0.15s) 4 alternate both;
}

.play .digit {
  animation: type 0.12s calc(var(--wait) + var(--i) * 0.16s) both;
}

.play .check {
  stroke-dasharray: 1.2;
  animation: draw 0.4s calc(var(--wait) + 1.15s) ease-out both;
}

.play .update {
  animation: turn 1.4s var(--wait) cubic-bezier(0.6, 0, 0.3, 1.1) both;
}

@keyframes close {
  0%,
  55% {
    transform: translateY(-15px);
  }

  75%,
  100% {
    transform: none;
  }
}

@keyframes pop {
  50% {
    transform: scale(1.14);
  }
}

@keyframes join {
  0% {
    opacity: 0;
    transform: translate(82px, -14px);
  }

  25%,
  50% {
    opacity: 1;
    transform: translate(82px, 0);
  }

  88%,
  100% {
    opacity: 1;
    transform: none;
  }
}

@keyframes blink {
  to {
    opacity: 0.2;
  }
}

@keyframes type {
  from {
    opacity: 0.3;
  }
}

/* Transparent at first, because the round cap of an empty dash shows as a dot. */
@keyframes draw {
  from {
    stroke-dashoffset: 1.2;
    opacity: 0;
  }

  10% {
    opacity: 1;
  }

  to {
    stroke-dashoffset: 0;
  }
}

@keyframes turn {
  from {
    transform: rotate(-720deg);
  }
}
</style>
