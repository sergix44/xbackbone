/** The four petals of the logo, traced from public/logo.png in its own pixel coordinates. */
export const petals = {
  red: 'M98 184.5 238 411C202 413 160 412 129 409 70 402 27 351 27 292 27 236 65 195 98 184.5Z',
  blue: 'M129.5 162C140 84 206 27 286 27 342 27 391 56 421 101 426 109 427 116 423.5 127L417 147 340.5 410.5 278 411 135.5 182C130 174 128.5 170 129.5 162Z',
  green: 'M462.5 109.5C532 105 582 146 593 211 595 226 592 235 585.5 244.5L487 397C482 406 479 411 472 411L376 410.5Z',
  yellow: 'M617 257C649 262 671 293 671 330 671 374 641 407 600 410 572 412 546 411.5 517 410.5Z',
} as const

export type Petal = keyof typeof petals

/** Bounding box of each petal, as an SVG viewBox. */
export const petalBoxes: Record<Petal, { x: number; y: number; width: number; height: number }> = {
  red: { x: 27, y: 184, width: 211, height: 228 },
  blue: { x: 129, y: 27, width: 297, height: 385 },
  green: { x: 376, y: 109, width: 218, height: 303 },
  yellow: { x: 517, y: 257, width: 154, height: 155 },
}
