// The pinned unofficial libraries only read this framework property.
interface Game {
    instantaneousMode: boolean;
}

// Manual notification timing is owned by gameui.
interface GameGui<P extends Player = Player, G extends Gamedatas<P> = Gamedatas<P>> {
    notifqueue: {
        setSynchronous(notification: string, duration: number): void;
        onSynchronousNotificationEnd(): void;
    };
}

type LegacyAnimationManagerConstructor = typeof AnimationManager;
type LegacyCardManagerConstructor = typeof CardManager;
type LegacyLineStockConstructor = typeof LineStock;
type LegacySlotStockConstructor = typeof SlotStock;
