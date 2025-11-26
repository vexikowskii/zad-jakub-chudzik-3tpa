<?php

declare(strict_types=1);

namespace App\ValueObject;

class Player
{
    /** progi exp do kolejnych leveli */
    private const LEVEL_THRESHOLDS = [
        1 => 0,      // start
        2 => 100,
        3 => 250,
        4 => 500,
        5 => 1100,
    ];

    private int $hp;
    private int $maxHp;
    private int $level;
    private int $experience;

    public function __construct(int $hp, int $maxHp = 100, int $level = 1, int $experience = 0)
    {
        $this->hp         = $hp;
        $this->maxHp      = $maxHp < $hp ? $hp : $maxHp;
        $this->level      = $level;
        $this->experience = $experience;
    }

    public function getHp(): int
    {
        return $this->hp;
    }

    public function getMaxHp(): int
    {
        return $this->maxHp;
    }

    public function getLevel(): int
    {
        return $this->level;
    }

    public function getExperience(): int
    {
        return $this->experience;
    }

    public function takeDmg(int $dmg): void
    {
        $this->hp -= $dmg;
        if ($this->hp < 0) {
            $this->hp = 0;
        }
    }

    public function heal(int $value): void
    {
        $this->hp += $value;
        if ($this->hp > $this->maxHp) {
            $this->hp = $this->maxHp;
        }
    }

    public function setHp(int $hp): void
    {
        $this->hp = $hp;

        if ($this->hp > $this->maxHp) {
            $this->hp = $this->maxHp;
        }

        if ($this->hp < 0) {
            $this->hp = 0;
        }
    }

    /**
     * Dodaje exp, zwraca true jeśli nastąpił level up.
     * Przy level up: +10 max HP i full heal.
     */
    public function addExperience(int $amount): bool
    {
        $this->experience += $amount;
        $leveledUp = false;

        while ($this->level < 5) {
            $nextLevel = $this->level + 1;

            if (!isset(self::LEVEL_THRESHOLDS[$nextLevel])) {
                break;
            }

            if ($this->experience >= self::LEVEL_THRESHOLDS[$nextLevel]) {
                $this->level = $nextLevel;
                $this->maxHp += 10;
                $this->hp = $this->maxHp; // level up = full HP
                $leveledUp = true;
            } else {
                break;
            }
        }

        return $leveledUp;
    }
}
