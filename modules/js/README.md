`Game.js` is generated from `src/ts/Game.ts` by `npm run build`.

The local AMD libraries are copied from the existing npm dependency pins:

- `bga-animations.js`: `thoun/bga-animations#1.0.2`
- `bga-cards.js`: `thoun/bga-cards#2.0.2`

The animation copy additionally exports its existing `AnimationManager` constructor in its AMD definition. Library implementations are otherwise unchanged. `src/ts/libs.ts` loads these files with `importDojoLibs`.

Zoom uses the official `bga-zoom` ESM module (`1.x`), loaded with `importEsmLib`; its declarations are in the root `bga-zoom.d.ts`.
