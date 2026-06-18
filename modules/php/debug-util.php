<?php

trait DebugUtilTrait {

//////////////////////////////////////////////////////////////////////////////
//////////// Utility functions
////////////

    function debugSetup() {
        if ($this->getBgaEnvironment() != 'studio') { 
            return;
        } 
        
        //$this->debugLastTurn();
    }

    public function debug_temp($playerId) {
        $costs = $this->getGlobalVariable(COSTS, true);
        $objectives = $this->getGlobalVariable(BONUS_OBJECTIVES, true) ?? [];
        $this->updatePlayerScore($playerId, $costs, $objectives);
    }

    function debug($debugData) {
        if ($this->getBgaEnvironment() != 'studio') { 
            return;
        }die('debug data : '.json_encode($debugData));
    }

    function debug_playOneMove() {
        $this->bga->debug->playUntil(fn(int $count) => $count == 1);
    }

    function debug_playToFiftyPercent() {
        $this->bga->debug->playUntil(fn(int $count) => $this->gamestate->getCurrentMainStateId() >= ST_END_GAME || $this->getGameProgression() >= 50 || $count >= 100);
    }

    function debug_playToEndGame() {
        $this->bga->debug->playUntil(fn(int $count) => $this->gamestate->getCurrentMainStateId() >= ST_END_GAME || $count >= 100);
    }
    
    function debug_playAutomatically(int $moves = 50) {
        $this->bga->debug->playUntil(fn(int $count) => $count === $moves);
    }
}
