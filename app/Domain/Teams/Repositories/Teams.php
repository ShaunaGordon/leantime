<?php

namespace Leantime\Domain\Teams\Repositories;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\Log;
use Leantime\Core\Db\Db as DbCore;

/**
 * Teams repository - data access for the teams feature.
 */
class Teams
{
    private ConnectionInterface $db;

    /**
     * @param DbCore $dbCore
     */
    public function __construct(DbCore $dbCore)
    {
        $this->db = $dbCore->getConnection();
    }

    /**
     * Get all teams, optionally ordered by name.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllTeams(): array
    {
        $results = $this->db->table('zp_teams')
            ->leftJoin('zp_team_members', 'zp_teams.id', '=', 'zp_team_members.teamId')
            ->select('zp_teams.id', 'zp_teams.name', 'zp_teams.description', 'zp_teams.created', 'zp_teams.modified')
            ->selectRaw('COUNT(DISTINCT zp_team_members.userId) AS memberCount')
            ->groupBy('zp_teams.id', 'zp_teams.name', 'zp_teams.description', 'zp_teams.created', 'zp_teams.modified')
            ->orderBy('zp_teams.name')
            ->get();

        return $results ? $results->map(fn($r) => (array) $r)->toArray() : [];
    }

    /**
     * Get a single team by ID.
     *
     * @return array<string, mixed>|false
     */
    public function getTeam(int $id): array|false
    {
        $result = $this->db->table('zp_teams')
            ->where('id', $id)
            ->first();

        return $result ? (array) $result : false;
    }

    /**
     * Create a new team.
     *
     * @param array{name: string, description?: string|null} $values
     */
    public function createTeam(array $values): int|false
    {
        try {
            return $this->db->table('zp_teams')->insertGetId([
                'name'        => $values['name'],
                'description' => $values['description'] ?? null,
                'created'     => now()->format('Y-m-d H:i:s'),
                'modified'    => now()->format('Y-m-d H:i:s'),
            ]);
        } catch (\Exception $e) {
            Log::error('Teams::createTeam: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Update an existing team.
     *
     * @param array{name?: string, description?: string|null} $values
     */
    public function updateTeam(int $id, array $values): bool
    {
        try {
            $this->db->table('zp_teams')
                ->where('id', $id)
                ->update(array_merge(
                    array_intersect_key($values, array_flip(['name', 'description'])),
                    ['modified' => now()->format('Y-m-d H:i:s')]
                ));

            return true;
        } catch (\Exception $e) {
            Log::error('Teams::updateTeam: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Delete a team and all its membership/assignment records.
     */
    public function deleteTeam(int $id): void
    {
        $this->db->table('zp_team_members')->where('teamId', $id)->delete();
        $this->db->table('zp_team_project')->where('teamId', $id)->delete();
        $this->db->table('zp_team_client')->where('teamId', $id)->delete();
        $this->db->table('zp_teams')->where('id', $id)->delete();
    }

    /**
     * Get all members of a team, joined with user details.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTeamMembers(int $teamId): array
    {
        $results = $this->db->table('zp_team_members')
            ->join('zp_user', 'zp_team_members.userId', '=', 'zp_user.id')
            ->where('zp_team_members.teamId', $teamId)
            ->select(
                'zp_user.id',
                'zp_user.firstname',
                'zp_user.lastname',
                'zp_user.username',
                'zp_user.role',
                'zp_user.profileId',
                'zp_team_members.created as addedOn'
            )
            ->orderBy('zp_user.firstname')
            ->get();

        return $results ? $results->map(fn($r) => (array) $r)->toArray() : [];
    }

    /**
     * Add a user to a team. Silently ignores duplicate entries.
     */
    public function addUserToTeam(int $teamId, int $userId): void
    {
        try {
            $this->db->table('zp_team_members')->insertOrIgnore([
                'teamId'  => $teamId,
                'userId'  => $userId,
                'created' => now()->format('Y-m-d H:i:s'),
            ]);
        } catch (\Exception $e) {
            Log::error('Teams::addUserToTeam: '.$e->getMessage());
        }
    }

    /**
     * Remove a user from a team.
     */
    public function removeUserFromTeam(int $teamId, int $userId): void
    {
        $this->db->table('zp_team_members')
            ->where('teamId', $teamId)
            ->where('userId', $userId)
            ->delete();
    }

    /**
     * Get all teams a user belongs to.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTeamsForUser(int $userId): array
    {
        $results = $this->db->table('zp_team_members')
            ->join('zp_teams', 'zp_team_members.teamId', '=', 'zp_teams.id')
            ->where('zp_team_members.userId', $userId)
            ->select('zp_teams.*')
            ->orderBy('zp_teams.name')
            ->get();

        return $results ? $results->map(fn($r) => (array) $r)->toArray() : [];
    }

    /**
     * Get all teams assigned to a project, including member counts.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTeamsForProject(int $projectId): array
    {
        $results = $this->db->table('zp_team_project')
            ->join('zp_teams', 'zp_team_project.teamId', '=', 'zp_teams.id')
            ->leftJoin('zp_team_members', 'zp_teams.id', '=', 'zp_team_members.teamId')
            ->where('zp_team_project.projectId', $projectId)
            ->select('zp_teams.id', 'zp_teams.name', 'zp_teams.description')
            ->selectRaw('COUNT(DISTINCT zp_team_members.userId) AS memberCount')
            ->groupBy('zp_teams.id', 'zp_teams.name', 'zp_teams.description')
            ->orderBy('zp_teams.name')
            ->get();

        return $results ? $results->map(fn($r) => (array) $r)->toArray() : [];
    }

    /**
     * Assign a team to a project. Silently ignores duplicate entries.
     */
    public function addTeamToProject(int $teamId, int $projectId): void
    {
        try {
            $this->db->table('zp_team_project')->insertOrIgnore([
                'teamId'    => $teamId,
                'projectId' => $projectId,
            ]);
        } catch (\Exception $e) {
            Log::error('Teams::addTeamToProject: '.$e->getMessage());
        }
    }

    /**
     * Remove a team from a project.
     */
    public function removeTeamFromProject(int $teamId, int $projectId): void
    {
        $this->db->table('zp_team_project')
            ->where('teamId', $teamId)
            ->where('projectId', $projectId)
            ->delete();
    }

    /**
     * Get all teams assigned to a client.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTeamsForClient(int $clientId): array
    {
        $results = $this->db->table('zp_team_client')
            ->join('zp_teams', 'zp_team_client.teamId', '=', 'zp_teams.id')
            ->leftJoin('zp_team_members', 'zp_teams.id', '=', 'zp_team_members.teamId')
            ->where('zp_team_client.clientId', $clientId)
            ->select('zp_teams.id', 'zp_teams.name', 'zp_teams.description')
            ->selectRaw('COUNT(DISTINCT zp_team_members.userId) AS memberCount')
            ->groupBy('zp_teams.id', 'zp_teams.name', 'zp_teams.description')
            ->orderBy('zp_teams.name')
            ->get();

        return $results ? $results->map(fn($r) => (array) $r)->toArray() : [];
    }

    /**
     * Assign a team to a client. Silently ignores duplicate entries.
     */
    public function addTeamToClient(int $teamId, int $clientId): void
    {
        try {
            $this->db->table('zp_team_client')->insertOrIgnore([
                'teamId'   => $teamId,
                'clientId' => $clientId,
            ]);
        } catch (\Exception $e) {
            Log::error('Teams::addTeamToClient: '.$e->getMessage());
        }
    }

    /**
     * Remove a team from a client.
     */
    public function removeTeamFromClient(int $teamId, int $clientId): void
    {
        $this->db->table('zp_team_client')
            ->where('teamId', $teamId)
            ->where('clientId', $clientId)
            ->delete();
    }

    /**
     * Check if a user has access to a project via any team assignment (direct or via client).
     */
    public function isUserInTeamAssignedToProject(int $userId, int $projectId): bool
    {
        return $this->db->table('zp_team_members')
            ->join('zp_team_project', 'zp_team_members.teamId', '=', 'zp_team_project.teamId')
            ->where('zp_team_members.userId', $userId)
            ->where('zp_team_project.projectId', $projectId)
            ->exists();
    }

    /**
     * Check if a user has access to a project via a team assigned to the project's client.
     */
    public function isUserInTeamAssignedToClient(int $userId, int $clientId): bool
    {
        return $this->db->table('zp_team_members')
            ->join('zp_team_client', 'zp_team_members.teamId', '=', 'zp_team_client.teamId')
            ->where('zp_team_members.userId', $userId)
            ->where('zp_team_client.clientId', $clientId)
            ->exists();
    }
}
