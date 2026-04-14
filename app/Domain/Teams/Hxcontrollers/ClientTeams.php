<?php

namespace Leantime\Domain\Teams\Hxcontrollers;

use Leantime\Core\Controller\HtmxController;
use Leantime\Domain\Auth\Models\Roles;
use Leantime\Domain\Auth\Services\Auth;
use Leantime\Domain\Teams\Services\Teams as TeamsService;

/**
 * ClientTeams HTMX controller - handles team add/remove on the client detail page.
 *
 * Renders the client team assignment list partial after each action.
 */
class ClientTeams extends HtmxController
{
    protected static string $view = 'teams::partials.clientTeamList';

    private TeamsService $teamsService;

    /**
     * @param TeamsService $teamsService
     */
    public function init(TeamsService $teamsService): void
    {
        Auth::authOrRedirect([Roles::$owner, Roles::$admin], true);

        $this->teamsService = $teamsService;
    }

    /**
     * Assign a team to a client, then return the refreshed team list.
     */
    public function addTeam(): void
    {
        $clientId = (int) ($_POST['clientId'] ?? 0);
        $teamId   = (int) ($_POST['addClientTeamId'] ?? 0);

        if ($clientId > 0 && $teamId > 0) {
            $this->teamsService->addTeamToClient($teamId, $clientId);
        }

        $this->assignClientTeamList($clientId);
    }

    /**
     * Remove a team from a client, then return the refreshed team list.
     */
    public function removeTeam(): void
    {
        $clientId = (int) ($_POST['clientId'] ?? 0);
        $teamId   = (int) ($_POST['teamId'] ?? 0);

        if ($clientId > 0 && $teamId > 0) {
            $this->teamsService->removeTeamFromClient($teamId, $clientId);
        }

        $this->assignClientTeamList($clientId);
    }

    /**
     * Assign template variables for the client team list partial.
     */
    private function assignClientTeamList(int $clientId): void
    {
        $this->tpl->assign('assignedTeams', $this->teamsService->getTeamsForClient($clientId));
        $this->tpl->assign('availableTeams', $this->teamsService->getUnassignedTeamsForClient($clientId));
        $this->tpl->assign('clientId', $clientId);
    }
}
