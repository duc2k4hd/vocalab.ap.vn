# Motion specification

| Motion | Trigger / range | Implementation | Cleanup / accessibility |
|---|---|---|---|
| Journey connector | Scroll from journey top at 70% viewport through its height; reverse on upward scroll | Single rAF, SVG pathLength=1, stroke-dashoffset and active nodes | Passive listener removed on pagehide, resize updates, hidden tab pauses scheduling; reduced motion renders full static line |
| Button press | Pointer/keyboard press | 1px transform, 150ms transition | Reduced motion disables transition; no loss of state |
| Lesson progress | Server-confirmed step change | Width transition 200ms on small progress element | aria progressbar values reflect actual saved step; no simulated percentage |
| Loading | Real async operation after 150ms | Original owner-supplied SVG, local component | Timer cleared on unmount, reduced motion uses static glyph/text |
| Product preview | Explicit answer/retry/recall interactions | DOM content updates with status announcement | No progress mutation or account created; no autoplay |

| Word chips | Hero/viewport scroll, reversible 0–1 progress | SVG connector plus small translate/rotate into a sentence | Static sentence in reduced motion, no horizontal scroll |
| Sticky review preview | Desktop section scroll; 12px translate | CSS sticky top110px, rAF progress variable | Mobile uses normal flow; no forced pinning |

No scroll hijacking. Connector/chips are bidirectional and content stays visible without JavaScript. The shared word is now one persistent DOM element across understand/listen/speak/review stages. Desktop scrolling reverses the stages, mobile has explicit controls, inactive panels are inert, and reduced motion/no-JS reveal all content. tests/motion-ui.mjs covers these paths; BFCache/pageshow/hidden-tab/resize cleanup is implemented. Physical low-end mobile animation profiling remains open.
