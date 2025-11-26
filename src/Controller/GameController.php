<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dictionary\ActionType;
use App\Helper\DmgHelper;
use App\ValueObject\Monster;
use App\ValueObject\Player;
use App\ValueObject\State;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/game')]
class GameController extends AbstractController
{
    #[Route('', name: 'game', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $session = $request->getSession();
        if (!$session->has('state')) {
            $this->resetState($session);
        }

        /** @var State $state */
        $state = $session->get('state');

        return $this->render('game/index.html.twig', [
            'state' => $state,
            'log'   => $state->getLog(),
        ]);
    }

    #[Route('/action/{actionName}', name: 'game_action', methods: ['POST'])]
    public function action(Request $req, string $actionName): Response
    {
        $session = $req->getSession();
        if (!$session->has('state')) {
            $this->resetState($session);
        }

        /** @var State $state */
        $state = $session->get('state');

        if ($state->isOver()) {
            return $this->redirectToRoute('game');
        }

        $skipMonsterAttack = false;
        $playerLevel = $state->getPlayer()->getLevel();

        switch ($actionName) {
            case ActionType::ATTACK->value:
                $dmg = DmgHelper::calculateDamage(8, 18, $playerLevel);
                $state->getMonster()->takeDmg($dmg);
                $state->addLog(['[' . date('H:i:s') . ']', 'Player attacks for', $dmg, 'damage.']);
                break;

            case ActionType::HEAVY->value:
                $dmg = DmgHelper::calculateDamage(15, 30, $playerLevel);
                $state->getMonster()->takeDmg($dmg);
                $state->getPlayer()->takeDmg(2);
                $state->addLog(['[' . date('H:i:s') . ']', 'Player uses HEAVY attack for', $dmg, 'and loses 2 HP.']);
                break;

            case ActionType::HEAL->value:
                if ($state->getHealsLeft() > 0) {
                    $heal = DmgHelper::calculateDamage(8, 15, $playerLevel);
                    $state->getPlayer()->heal($heal);
                    $state->decreaseHeal();
                    $state->addLog(['[' . date('H:i:s') . ']', 'Player heals for', $heal, 'HP.']);
                } else {
                    $state->addLog(['[' . date('H:i:s') . ']', 'Player tries to heal, but has no potions.']);
                }
                break;

            case ActionType::RUN->value:
                $state->getPlayer()->takeDmg(5);
                $state->addLog(['[' . date('H:i:s') . ']', 'Player runs away, loses 5 HP and skips wave.']);
                $state->nextWave();
                $state->setMonster($this->spawnMonster($state->getWave()));
                $skipMonsterAttack = true;
                break;

            case ActionType::CHEAT_HEAL->value:
                $state->getPlayer()->setHp($state->getPlayer()->getMaxHp());
                $state->addLog(['[' . date('H:i:s') . ']', 'CHEAT: player fully healed.']);
                $skipMonsterAttack = true;
                break;

            default:
                $state->addLog(['[' . date('H:i:s') . ']', 'Unknown action:', $actionName]);
                break;
        }

        // potwór zginął -> exp + ewentualny level up + nowy potwór
        if ($state->getMonster()->getHp() <= 0) {
            $exp = $state->getMonster()->getExperience();
            $state->addLog(['[' . date('H:i:s') . ']', 'Monster dies. Player gets', $exp, 'EXP.']);

            $levelBefore = $state->getPlayer()->getLevel();
            $leveledUp = $state->getPlayer()->addExperience($exp);
            if ($leveledUp) {
                $state->addLog([
                    '[' . date('H:i:s') . ']',
                    'LEVEL UP! Player is now level',
                    $state->getPlayer()->getLevel(),
                    'and HP is fully restored.'
                ]);
            }

            $state->nextWave();
            $state->setMonster($this->spawnMonster($state->getWave()));
            $session->set('state', $state);

            return $this->redirectToRoute('game');
        }

        // kontratak potwora
        if (!$skipMonsterAttack && !$state->isOver()) {
            // dmg potwora skalowany falą
            $monsterDmg = DmgHelper::calculateDamage(6, 14, $state->getWave());
            $state->getPlayer()->takeDmg($monsterDmg);
            $state->addLog(['[' . date('H:i:s') . ']', 'Monster hits player for', $monsterDmg, 'damage.']);

            if ($state->getPlayer()->getHp() <= 0) {
                $state->getPlayer()->setHp(0);
                $state->addLog(['[' . date('H:i:s') . ']', 'Player died. Game over.']);
                $state->endGame();
            }
        }

        $session->set('state', $state);
        return $this->redirectToRoute('game');
    }

    #[Route('/reset', name: 'game_reset', methods: ['POST'])]
    public function reset(Request $req): Response
    {
        $this->resetState($req->getSession());
        return $this->redirectToRoute('game');
    }

    private function resetState(Session $session): void
    {
        $session->set('state', new State(
            new Player(100),
            new Monster('Goblin', 50, 20),
            1,
            0,
            3,
            false,
            [['[' . date('H:i:s') . ']', 'Bitwa się zaczyna!']]
        ));
    }

    private function spawnMonster(int $wave): Monster
    {
        // exp rośnie z falą i typem potwora
        if ($wave % 3 === 0) {
            $hp = 120 + ($wave - 3) * 15;
            $exp = 80 + $wave * 12;
            return new Monster('BOSS Troll', $hp, $exp);
        }

        if ($wave >= 2) {
            $hp = 80 + ($wave - 2) * 12;
            $exp = 40 + $wave * 8;
            return new Monster('Ork', $hp, $exp);
        }

        $hp = 50 + ($wave - 1) * 10;
        $exp = 20 + $wave * 5;
        return new Monster('Goblin', $hp, $exp);
    }
}
