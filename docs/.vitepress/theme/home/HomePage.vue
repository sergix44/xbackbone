<script setup lang="ts">
import { VPButton } from 'vitepress/theme-without-fonts'
import CaptureStage from './CaptureStage.vue'
import ClientPicker from './ClientPicker.vue'
import FilePreviews from './FilePreviews.vue'
import PetalFeatures from './PetalFeatures.vue'
import TerminalDemo from './TerminalDemo.vue'
</script>

<template>
  <div class="home">
    <header class="hero">
      <div class="wrap">
        <h1>Screenshot in, link out.</h1>
        <div class="intro">
          <p>
            XBackBone is a home for the files you share, on your own server. Your capture tool uploads the screenshot
            and puts a short link on your clipboard. Video, audio, PDFs, code and text work too.
          </p>
          <div class="actions">
            <VPButton size="big" text="Install XBackBone" href="/guide/installation" />
            <VPButton size="big" theme="alt" text="View on GitHub" href="https://github.com/sergix44/XBackBone" />
          </div>
        </div>
        <CaptureStage />
      </div>
    </header>

    <section class="section tinted">
      <div class="wrap">
        <h2>People see the file, not a download page</h2>
        <p class="lead">
          Each link opens a preview made for that kind of file, and shows a rich embed in Discord, Telegram and other chat
          apps.
        </p>
        <FilePreviews />
      </div>
    </section>

    <section class="section">
      <div class="wrap split">
        <div>
          <h2>Keep the tool you already use</h2>
          <p class="lead">
            Open the Integrations page of your instance and download a setup made for you, with your address and token
            already in it.
          </p>
          <ClientPicker />
        </div>
        <TerminalDemo />
      </div>
    </section>

    <section class="section tinted">
      <div class="wrap">
        <h2>The rest is up to you</h2>
        <p class="lead">It runs on your server, so you decide how open, how big and how private it is.</p>
        <PetalFeatures />
      </div>
    </section>

    <section class="section install">
      <div class="wrap split">
        <div>
          <h2>Install it in three steps</h2>
          <div class="vp-doc steps">
            <slot name="install" />
          </div>
          <VPButton size="big" text="Read the installation guide" href="/guide/installation" />
        </div>
        <div class="legacy">
          <h3>Coming from XBackBone 3?</h3>
          <p>
            Version 4 is a complete rewrite, so you install it next to the old one and import your data. Users keep their
            passwords, files are copied, and old links lead to the new ones.
          </p>
          <VPButton theme="alt" text="Import from 3.x" href="/guide/legacy-import" />
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.home {
  overflow-x: clip;
  font-size: 17px;
}

.wrap {
  max-width: 1280px;
  margin-inline: auto;
  padding-inline: 24px;
}

h1,
h2,
h3 {
  font-family: var(--xbb-font-display);
  font-weight: 800;
  text-wrap: balance;
}

h1 {
  margin-left: -0.04em;
  font-size: clamp(3.1rem, 8.3vw, 6.75rem);
  line-height: 0.98;
  letter-spacing: -0.045em;
}

h2 {
  max-width: 20ch;
  font-size: clamp(2rem, 4.4vw, 3.4rem);
  line-height: 1.08;
  letter-spacing: -0.03em;
}

.hero {
  padding-top: clamp(36px, 5vw, 64px);
}

.intro {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 24px;
  margin-block: 24px 40px;
}

.intro p {
  max-width: 62ch;
  font-size: clamp(1.1rem, 1.5vw, 1.25rem);
  line-height: 1.55;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.section {
  padding-block: clamp(72px, 9vw, 128px);
}

.tinted {
  background: var(--vp-c-bg-alt);
}

.lead {
  max-width: 60ch;
  margin-block: 16px 40px;
  font-size: 1.15rem;
  line-height: 1.6;
  color: var(--vp-c-text-2);
}

.split {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 56px;
}

.install {
  color: var(--xbb-ink);
  background: var(--xbb-yellow);
}

.steps {
  max-width: 700px;
  margin-block: 28px 32px;
}

.steps :deep(ol) {
  padding-left: 1.5rem;
}

.steps :deep(li) {
  padding-left: 6px;
  margin-block: 18px;
  font-size: 1.1rem;
}

.steps :deep(li::marker) {
  font-family: var(--xbb-font-display);
  font-weight: 800;
}

.steps :deep(p) {
  margin-block: 0;
}

.steps :deep(div[class*='language-']) {
  margin: 12px 0 0;
  border: 0;
  border-radius: 10px;
  font-size: 16px;
}

/* The section stays yellow in dark mode too, so its text and buttons keep the light colors. */
.install :deep(.VPButton) {
  --vp-button-brand-bg: var(--xbb-ink);
  --vp-button-brand-hover-bg: #000;
  --vp-button-brand-active-bg: #000;
  --vp-button-alt-text: var(--xbb-ink);
  --vp-button-alt-bg: transparent;
  --vp-button-alt-border: var(--xbb-ink);
  --vp-button-alt-hover-text: #fff;
  --vp-button-alt-hover-bg: var(--xbb-ink);
  --vp-button-alt-hover-border: var(--xbb-ink);
  --vp-button-alt-active-text: #fff;
  --vp-button-alt-active-bg: #000;
}

.install :deep(:not(pre) > code) {
  color: var(--xbb-ink);
  background: rgba(255, 255, 255, 0.5);
}

.legacy {
  align-self: end;
}

.legacy h3 {
  font-size: 1.6rem;
  line-height: 1.2;
}

.legacy p {
  margin-block: 12px 20px;
  line-height: 1.6;
}

@media (min-width: 960px) {
  .wrap {
    padding-inline: 48px;
  }

  .intro {
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 48px;
    align-items: end;
  }

  .actions {
    flex-wrap: nowrap;
  }

  .split {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 80px;
  }

  .install .split {
    grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr);
  }
}
</style>
