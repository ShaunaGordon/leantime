<?php

namespace Leantime\Domain\Teams\Controllers;

use Leantime\Core\Controller\Controller;
use Leantime\Core\Controller\Frontcontroller;
use Leantime\Domain\Auth\Models\Roles;
use Leantime\Domain\Auth\Services\Auth;
use Leantime\Domain\Teams\Services\Teams as TeamsService;
use Symfony\Component\HttpFoundation\Response;

/**
 * NewTeam controller - create a new team.
 */
class NewTeam extends Controller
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
     * Render the create team form.
     */
    public function get(): Response
    {
        return $this->tpl->display('teams.newTeam');
    }

    /**
     * Handle team creation form submission.
     *
     * @param array<string, mixed> $params
     */
    public function post(array $params): Response
    {
        $values = [
            'name'        => trim($params['name'] ?? ''),
            'description' => trim($params['description'] ?? '') ?: null,
        ];

        if ($values['name'] === '') {
            $this->tpl->setNotification($this->tpl->__('notification.team_name_required'), 'error');

            return $this->tpl->display('teams.newTeam');
        }

        $id = $this->teamsService->createTeam($values);

        if ($id !== false) {
            $this->tpl->setNotification($this->tpl->__('notification.team_created'), 'success');

            return Frontcontroller::redirect(BASE_URL.'/teams/editTeam/'.$id);
        }

        $this->tpl->setNotification($this->tpl->__('notification.team_create_error'), 'error');

        return $this->tpl->display('teams.newTeam');
    }
}
