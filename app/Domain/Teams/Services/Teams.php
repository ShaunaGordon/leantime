<?php

namespace Leantime\Domain\Teams\Services;

use Leantime\Core\Events\DispatchesEvents;
use Leantime\Domain\Teams\Repositories\Teams as TeamsRepository;
use Leantime\Domain\Users\Repositories\Users as UserRepository;

/**
 * Teams service - business logic for the teams feature.
 */
class Teams
{
    use DispatchesEvents;

    public function __construct(
        private TeamsRepository $teamsRepository,
        private UserRepository $userRepository,
    ) {}

    /**
     * Get all teams with member counts.
     *
     * @return array<int, array<string, mixed>>
     *
     * @api
     */
    public function getAllTeams(): array
    {
        return $this->teamsRepository->getAllTeams();
    }

    /**
     * Get a single team by ID.
     *
     * @return array<string, mixed>|false
     *
     * @api
     */
    public function getTeam(int $id): array|false
    {
        return $this->teamsRepository->getTeam($id);
    }

    /**
     * Create a new team.
     *
     * @param array{name: string, description?: string|null} $values
     *
     * @api
     */
    public function createTeam(array $values): int|false
    {
        $id = $this->teamsRepository->createTeam($values);

        if ($id !== false) {
            self::dispatch_event('teamCreated', ['teamId' => $id, 'values' => $values]);
        }

        return $id;
    }

    /**
     * Update an existing team.
     *
     * @param array{name?: string, description?: string|null} $values
     *
     * @api
     */
    public function updateTeam(int $id, array $values): bool
    {
        $result = $this->teamsRepository->updateTeam($id, $values);

        if ($result) {
            self::dispatch_event('teamUpdated', ['teamId' => $id, 'values' => $values]);
        }

        return $result;
    }

    /**
     * Delete a team and all its membership/assignment records.
     *
     * @api
     */
    public function deleteTeam(int $id): void
    {
        $this->teamsRepository->deleteTeam($id);
        self::dispatch_event('teamDeleted', ['teamId' => $id]);
    }

    /**
     * Get all members of a team.
     *
     * @return array<int, array<string, mixed>>
     *
     * @api
     */
    public function getTeamMembers(int $teamId): array
    {
        return $this->teamsRepository->getTeamMembers($teamId);
    }

    /**
     * Add a user to a team.
     *
     * @api
     */
    public function addUserToTeam(int $teamId, int $userId): void
    {
        $this->teamsRepository->addUserToTeam($teamId, $userId);
        self::dispatch_event('userAddedToTeam', ['teamId' => $teamId, 'userId' => $userId]);
    }

    /**
     * Remove a user from a team.
     *
     * @api
     */
    public function removeUserFromTeam(int $teamId, int $userId): void
    {
        $this->teamsRepository->removeUserFromTeam($teamId, $userId);
        self::dispatch_event('userRemovedFromTeam', ['teamId' => $teamId, 'userId' => $userId]);
    }

    /**
     * Get all users not yet in the given team (for the "add member" dropdown).
     *
     * @return array<int, array<string, mixed>>
     *
     * @api
     */
    public function getAvailableUsers(int $teamId): array
    {
        $currentMemberIds = array_column($this->teamsRepository->getTeamMembers($teamId), 'id');
        $all = $this->userRepository->getAll();

        return array_values(array_filter(
            is_array($all) ? $all : [],
            fn($u) => ! in_array($u['id'], $currentMemberIds, true)
        ));
    }

    /**
     * Get all teams assigned directly to a project.
     *
     * @return array<int, array<string, mixed>>
     *
     * @api
     */
    public function getTeamsForProject(int $projectId): array
    {
        return $this->teamsRepository->getTeamsForProject($projectId);
    }

    /**
     * Assign a team to a project.
     *
     * @api
     */
    public function addTeamToProject(int $teamId, int $projectId): void
    {
        $this->teamsRepository->addTeamToProject($teamId, $projectId);
        self::dispatch_event('teamAddedToProject', ['teamId' => $teamId, 'projectId' => $projectId]);
    }

    /**
     * Remove a team from a project.
     *
     * @api
     */
    public function removeTeamFromProject(int $teamId, int $projectId): void
    {
        $this->teamsRepository->removeTeamFromProject($teamId, $projectId);
        self::dispatch_event('teamRemovedFromProject', ['teamId' => $teamId, 'projectId' => $projectId]);
    }

    /**
     * Get all teams assigned to a client.
     *
     * @return array<int, array<string, mixed>>
     *
     * @api
     */
    public function getTeamsForClient(int $clientId): array
    {
        return $this->teamsRepository->getTeamsForClient($clientId);
    }

    /**
     * Assign a team to a client (grants team members access to all client projects).
     *
     * @api
     */
    public function addTeamToClient(int $teamId, int $clientId): void
    {
        $this->teamsRepository->addTeamToClient($teamId, $clientId);
        self::dispatch_event('teamAddedToClient', ['teamId' => $teamId, 'clientId' => $clientId]);
    }

    /**
     * Remove a team from a client.
     *
     * @api
     */
    public function removeTeamFromClient(int $teamId, int $clientId): void
    {
        $this->teamsRepository->removeTeamFromClient($teamId, $clientId);
        self::dispatch_event('teamRemovedFromClient', ['teamId' => $teamId, 'clientId' => $clientId]);
    }

    /**
     * Get all teams not yet assigned to the given project (for the "add team" dropdown).
     *
     * @return array<int, array<string, mixed>>
     *
     * @api
     */
    public function getUnassignedTeamsForProject(int $projectId): array
    {
        $assigned = array_column($this->teamsRepository->getTeamsForProject($projectId), 'id');
        $all = $this->teamsRepository->getAllTeams();

        return array_values(array_filter($all, fn($t) => ! in_array($t['id'], $assigned, true)));
    }

    /**
     * Get all teams not yet assigned to the given client.
     *
     * @return array<int, array<string, mixed>>
     *
     * @api
     */
    public function getUnassignedTeamsForClient(int $clientId): array
    {
        $assigned = array_column($this->teamsRepository->getTeamsForClient($clientId), 'id');
        $all = $this->teamsRepository->getAllTeams();

        return array_values(array_filter($all, fn($t) => ! in_array($t['id'], $assigned, true)));
    }
}
