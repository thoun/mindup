<?php

declare(strict_types=1);

namespace Bga\Games\Mindup;

trait DebugUtilTrait {

//////////////////////////////////////////////////////////////////////////////
//////////// Utility functions
////////////

    function debugSetup(): void {
        if ($this->getBgaEnvironment() != 'studio') { 
            return;
        } 
        
        //$this->debugLastTurn();
    }

    public function debug_temp($playerId): void {
        $costs = $this->getGlobalVariable(COSTS, true);
        $objectives = $this->getGlobalVariable(BONUS_OBJECTIVES, true) ?? [];
        $this->updatePlayerScore((int) $playerId, $costs, $objectives);
    }

    function debug_playToFiftyPercent(): void {
        $this->bga->debug->playUntil(fn(int $count) => $this->gamestate->getCurrentMainStateId() >= ST_END_GAME || $this->getGameProgression() >= 50 || $count >= 100);
    }
}
