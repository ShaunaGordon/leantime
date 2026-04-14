<?php

namespace Leantime\Domain\Teams\Hxcontrollers;

use Leantime\Core\Controller\HtmxController;
use Leantime\Domain\Auth\Models\Roles;
use Leantime\Domain\Auth\Services\Auth;
use Leantime\Domain\Teams\Services\Teams as TeamsService;

/**
 * TeamMembers HTMX controller - handles add/remove member actions and reloads the member list partial.
 */
class TeamMembers extends HtmxController
{
    protected static string $view = 'teams::partials.memberList';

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
     * Add a user to a team, then return the refreshed member list.
     */
    public function addUser(): void
    {
        $teamId = (int) ($_POST['teamId'] ?? 0);
        $userId = (int) ($_POST['userId'] ?? 0);

        if ($teamId > 0 && $userId > 0) {
            $this->teamsService->addUserToTeam($teamId, $userId);
        }

        $this->assignMemberList($teamId);
    }

    /**
     * Remove a user from a team, then return the refreshed member list.
     */
    public function removeUser(): void
    {
        $teamId = (int) ($_POST['teamId'] ?? 0);
        $userId = (int) ($_POST['userId'] ?? 0);

        if ($teamId > 0 && $userId > 0) {
            $this->teamsService->removeUserFromTeam($teamId, $userId);
        }

        $this->assignMemberList($teamId);
    }

    /**
     * Assign member list template variables for the given team.
     */
    private function assignMemberList(int $teamId): void
    {
        $this->tpl->assign('members', $this->teamsService->getTeamMembers($teamId));
        $this->tpl->assign('teamId', $teamId);
    }
}
