<?php

declare(strict_types=1);

namespace App\ValueObject;

class State
{
    public function __construct(
        private Player $player,
        private Monster $monster,
        private int $wave,
        private int $gold,
        private int $healsLeft,
        private bool $over,
        private array $log
    ) {}

    public function getPlayer(): Player
    {
        return $this->player;
    }

    public function getMonster(): Monster
    {
        return $this->monster;
    }

    public function getWave(): int
    {
        return $this->wave;
    }

    public function getGold(): int
    {
        return $this->gold;
    }

    public function addGold(int $value): void
    {
        $this->gold += $value;
    }

    public function decreaseGold(int $value): void
    {
        $this->gold -= $value;
        if ($this->gold < 0) {
            $this->gold = 0;
        }
    }

    public function getHealsLeft(): int
    {
        return $this->healsLeft;
    }

    public function decreaseHeal(): void
    {
        if ($this->healsLeft > 0) {
            $this->healsLeft--;
        }
    }

    public function addHeals(int $value): void
    {
        $this->healsLeft += $value;
        if ($this->healsLeft > 99) {
            $this->healsLeft = 99;
        }
    }

    public function isOver(): bool
    {
        return $this->over;
    }

    public function getLog(): array
    {
        return $this->log;
    }

    public function addLog(string|array $row): void
    {
        $this->log[] = $row;
    }

    public function nextWave(): void
    {
        ++$this->wave;
    }

    public function setMonster(Monster $monster): void
    {
        $this->monster = $monster;
    }

    public function endGame(): void
    {
        $this->over = true;
    }
}
