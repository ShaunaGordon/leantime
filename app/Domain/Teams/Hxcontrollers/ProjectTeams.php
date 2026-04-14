<?php

namespace Leantime\Domain\Teams\Hxcontrollers;

use Leantime\Core\Controller\HtmxController;
use Leantime\Domain\Auth\Models\Roles;
use Leantime\Domain\Auth\Services\Auth;
use Leantime\Domain\Teams\Services\Teams as TeamsService;

/**
 * ProjectTeams HTMX controller - handles team add/remove on the project settings page.
 *
 * Renders the project team assignment list partial after each action.
 */
class ProjectTeams extends HtmxController
{
    protected static string $view = 'teams::partials.projectTeamList';

    private TeamsService $teamsService;

    /**
     * @param TeamsService $teamsService
     */
    public function init(TeamsService $teamsService): void
    {
        Auth::authOrRedirect([Roles::$owner, Roles::$admin, Roles::$manager], true);

        $this->teamsService = $teamsService;
    }

    /**
     * Assign a team to a project, then return the refreshed team list.
     */
    public function addTeam(): void
    {
        $projectId = (int) ($_POST['projectId'] ?? 0);
        $teamId    = (int) ($_POST['addTeamId'] ?? 0);

        if ($projectId > 0 && $teamId > 0) {
            $this->teamsService->addTeamToProject($teamId, $projectId);
        }

        $this->assignProjectTeamList($projectId);
    }

    /**
     * Remove a team from a project, then return the refreshed team list.
     */
    public function removeTeam(): void
    {
        $projectId = (int) ($_POST['projectId'] ?? 0);
        $teamId    = (int) ($_POST['teamId'] ?? 0);

        if ($projectId > 0 && $teamId > 0) {
            $this->teamsService->removeTeamFromProject($teamId, $projectId);
        }

        $this->assignProjectTeamList($projectId);
    }

    /**
     * Assign template variables for the project team list partial.
     */
    private function assignProjectTeamList(int $projectId): void
    {
        $this->tpl->assign('assignedTeams', $this->teamsService->getTeamsForProject($projectId));
        $this->tpl->assign('availableTeams', $this->teamsService->getUnassignedTeamsForProject($projectId));
        $this->tpl->assign('projectId', $projectId);
    }
}
