import { useElementVisibility, whenever, type MaybeComputedElementRef } from '@vueuse/core'

export const prefersStill = () => matchMedia('(prefers-reduced-motion: reduce)').matches

/** Runs the callback once, when most of the element is on screen. Never runs for visitors who prefer less motion. */
export function onFirstView(element: MaybeComputedElementRef, callback: () => void) {
  const isVisible = useElementVisibility(element, { threshold: 0.7 })

  whenever(isVisible, () => !prefersStill() && callback(), { once: true })
}
