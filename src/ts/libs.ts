const BgaZoom: typeof globalThis.BgaZoom = await globalThis.importEsmLib('bga-zoom', '1.x');

// Load the remaining pinned unofficial libraries from local AMD modules.
const [BgaAnimations, BgaCards] = await globalThis.importDojoLibs([
    g_gamethemeurl + 'modules/js/bga-animations.js',
    g_gamethemeurl + 'modules/js/bga-cards.js',
]);

const AnimationManager: LegacyAnimationManagerConstructor = BgaAnimations.AnimationManager;
const CardManager: LegacyCardManagerConstructor = BgaCards.CardManager;
const LineStock: LegacyLineStockConstructor = BgaCards.LineStock;
const SlotStock: LegacySlotStockConstructor = BgaCards.SlotStock;

export { BgaZoom, AnimationManager, CardManager, LineStock, SlotStock };

export type AnimationManager = globalThis.AnimationManager;
export type LineStock<T> = globalThis.LineStock<T>;
export type SlotStock<T> = globalThis.SlotStock<T>;
