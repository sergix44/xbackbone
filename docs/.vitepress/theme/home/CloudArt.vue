<script setup lang="ts">
import { petals } from './petals'

const waveform = [22, 50, 84, 46, 104, 70, 118, 58, 82, 36, 60]
</script>

<!-- Defines #xbb-cloud once; the stage and every capture of it draw it with <use>. -->
<template>
  <svg class="cloud-art" width="0" height="0" aria-hidden="true">
    <defs>
      <clipPath v-for="(path, name) in petals" :id="`xbb-petal-${name}`" :key="name">
        <path :d="path" />
      </clipPath>

      <g id="xbb-cloud">
        <g clip-path="url(#xbb-petal-red)">
          <rect x="20" y="180" width="225" height="235" fill="#f9241d" />
          <rect
            v-for="(height, i) in waveform"
            :key="i"
            :x="48 + i * 14"
            :y="318 - height / 2"
            width="7"
            :height="height"
            rx="3.5"
            fill="#fff"
          />
        </g>

        <g clip-path="url(#xbb-petal-blue)">
          <rect x="125" y="20" width="305" height="395" fill="#317bfb" />
          <circle cx="222" cy="112" r="29" fill="#fff" />
          <path d="M120 292 204 196 252 246 332 146 440 282V415H120Z" fill="#1c5fe0" />
          <path d="m332 146 27 34-15-5-11 15-13-13-13 7Z" fill="#fff" />
          <path d="M140 352 238 256 292 312 344 262 430 344V415H140Z" fill="#1346b0" />
        </g>

        <g clip-path="url(#xbb-petal-green)">
          <rect x="370" y="100" width="230" height="315" fill="#02ad22" />
          <g fill="#fff">
            <rect x="474" y="152" width="58" height="9" rx="4.5" />
            <rect x="488" y="176" width="30" height="9" rx="4.5" />
            <rect x="488" y="200" width="64" height="9" rx="4.5" />
            <rect x="502" y="224" width="26" height="9" rx="4.5" />
            <rect x="488" y="248" width="42" height="9" rx="4.5" />
            <rect x="474" y="272" width="16" height="9" rx="4.5" />
            <rect x="438" y="320" width="46" height="9" rx="4.5" />
            <rect x="452" y="344" width="22" height="9" rx="4.5" />
          </g>
          <g fill="#046d18">
            <rect x="524" y="176" width="42" height="9" rx="4.5" />
            <rect x="534" y="224" width="38" height="9" rx="4.5" />
            <rect x="536" y="248" width="22" height="9" rx="4.5" />
            <rect x="438" y="296" width="78" height="9" rx="4.5" />
            <rect x="480" y="344" width="26" height="9" rx="4.5" />
          </g>
        </g>

        <g clip-path="url(#xbb-petal-yellow)">
          <rect x="510" y="250" width="170" height="165" fill="#fdbf00" />
          <g transform="translate(611 345) rotate(-42)" fill="none" stroke="#2b2a29" stroke-width="10" stroke-linecap="round">
            <path d="M-8 14H-24A14 14 0 0 1-24-14H-8" />
            <path d="M8-14H24A14 14 0 0 1 24 14H8" />
            <path d="M-13 0H13" />
          </g>
        </g>
      </g>
    </defs>
  </svg>
</template>

<style scoped>
.cloud-art {
  position: absolute;
}
</style>
