<script setup lang="ts">
import { withBase } from 'vitepress'
</script>

<template>
  <div class="banner">
    <p>
      <strong>XBackBone 4.0.0-RC2 is out.</strong>
      Still on 3.x? <a :href="withBase('/guide/legacy-import')">Move to 4</a> or read the
      <a :href="withBase('/v3/')" target="_blank" rel="noreferrer">3.x docs</a>.
    </p>
  </div>
</template>

<style scoped>
.banner {
  position: fixed;
  inset: 0 0 auto;
  z-index: var(--vp-z-index-layout-top);
  display: flex;
  align-items: center;
  justify-content: center;
  height: var(--vp-layout-top-height);
  padding: 4px 24px;
  font-size: 14px;
  line-height: 1.4;
  text-align: center;
  color: #fff;
  background: var(--xbb-ink);
}

.dark .banner {
  background: #060a17;
}

.banner a {
  font-weight: 600;
  color: var(--xbb-yellow);
  text-decoration: underline;
  text-underline-offset: 3px;
}

.banner a:hover {
  color: #fff;
}
</style>
