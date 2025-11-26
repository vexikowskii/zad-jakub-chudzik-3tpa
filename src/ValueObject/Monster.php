<?php

declare(strict_types=1);

namespace App\ValueObject;

class Monster
{
    private int $maxHp;

    public function __construct(
        private string $name,
        private int $hp,
        private int $experience // ile exp daje potwór
    ) {
        $this->maxHp = $hp;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getHp(): int
    {
        return $this->hp;
    }

    public function getMaxHp(): int
    {
        return $this->maxHp;
    }

    public function getExperience(): int
    {
        return $this->experience;
    }

    public function takeDmg(int $dmg): void
    {
        $this->hp -= $dmg;
    }
}
