<?php

namespace Leantime\Domain\Teams\Controllers;

use Leantime\Core\Controller\Controller;
use Leantime\Domain\Auth\Models\Roles;
use Leantime\Domain\Auth\Services\Auth;
use Leantime\Domain\Teams\Services\Teams as TeamsService;
use Symfony\Component\HttpFoundation\Response;

/**
 * ShowAll controller - list all teams. Admin/owner only.
 */
class ShowAll extends Controller
{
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
     * Display the teams list.
     */
    public function get(): Response
    {
        $this->tpl->assign('teams', $this->teamsService->getAllTeams());

        return $this->tpl->display('teams.showAll');
    }

}
