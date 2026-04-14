<?php

namespace Leantime\Domain\Teams\Controllers;

use Leantime\Core\Controller\Controller;
use Leantime\Core\Controller\Frontcontroller;
use Leantime\Domain\Auth\Models\Roles;
use Leantime\Domain\Auth\Services\Auth;
use Leantime\Domain\Teams\Services\Teams as TeamsService;
use Symfony\Component\HttpFoundation\Response;

/**
 * EditTeam controller - edit team details and manage team members.
 */
class EditTeam extends Controller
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
     * Display the edit team form with current members.
     *
     * @param array<string, mixed> $params
     */
    public function get(array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $team = $this->teamsService->getTeam($id);

        if ($team === false) {
            return $this->tpl->display('errors.error404');
        }

        $this->tpl->assign('team', $team);
        $this->tpl->assign('members', $this->teamsService->getTeamMembers($id));
        $this->tpl->assign('availableUsers', $this->teamsService->getAvailableUsers($id));

        return $this->tpl->display('teams.editTeam');
    }

    /**
     * Handle team update or member management.
     *
     * @param array<string, mixed> $params
     */
    public function post(array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $team = $this->teamsService->getTeam($id);

        if ($team === false) {
            return $this->tpl->display('errors.error404');
        }

        if (isset($params['saveTeam'])) {
            $values = [
                'name'        => trim($params['name'] ?? ''),
                'description' => trim($params['description'] ?? '') ?: null,
            ];

            if ($values['name'] === '') {
                $this->tpl->setNotification($this->tpl->__('notification.team_name_required'), 'error');
            } elseif ($this->teamsService->updateTeam($id, $values)) {
                $this->tpl->setNotification($this->tpl->__('notification.team_saved'), 'success');
            } else {
                $this->tpl->setNotification($this->tpl->__('notification.team_save_error'), 'error');
            }
        }

        if (isset($params['deleteTeam'])) {
            $this->teamsService->deleteTeam($id);
            $this->tpl->setNotification($this->tpl->__('notification.team_deleted'), 'success');

            return Frontcontroller::redirect(BASE_URL.'/teams/showAll');
        }

        $team = $this->teamsService->getTeam($id);

        $this->tpl->assign('team', $team);
        $this->tpl->assign('members', $this->teamsService->getTeamMembers($id));
        $this->tpl->assign('availableUsers', $this->teamsService->getAvailableUsers($id));

        return $this->tpl->display('teams.editTeam');
    }
}
