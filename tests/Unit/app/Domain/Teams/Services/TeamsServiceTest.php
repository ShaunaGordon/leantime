<?php

namespace Unit\app\Domain\Teams\Services;

use Leantime\Domain\Teams\Repositories\Teams as TeamsRepository;
use Leantime\Domain\Teams\Services\Teams as TeamsService;
use Leantime\Domain\Users\Repositories\Users as UserRepository;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for Teams service business logic.
 *
 * The service is a thin wrapper around the repository, so we focus on
 * the filtering/aggregation methods that contain real logic rather than
 * testing delegation calls 1-to-1.
 */
class TeamsServiceTest extends TestCase
{
    private TeamsRepository $teamsRepo;

    private UserRepository $userRepo;

    private TeamsService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teamsRepo = $this->createMock(TeamsRepository::class);
        $this->userRepo  = $this->createMock(UserRepository::class);

        $this->service = new TeamsService($this->teamsRepo, $this->userRepo);
    }

    // -----------------------------------------------------------------------
    // getAvailableUsers
    // -----------------------------------------------------------------------

    public function test_available_users_excludes_existing_members(): void
    {
        $this->teamsRepo->method('getTeamMembers')->with(1)->willReturn([
            ['id' => 10, 'firstname' => 'Alice', 'lastname' => 'A', 'username' => 'alice', 'role' => 'editor', 'profileId' => '', 'addedOn' => '2024-01-01'],
            ['id' => 20, 'firstname' => 'Bob',   'lastname' => 'B', 'username' => 'bob',   'role' => 'editor', 'profileId' => '', 'addedOn' => '2024-01-01'],
        ]);

        $this->userRepo->method('getAll')->willReturn([
            ['id' => 10, 'firstname' => 'Alice'],
            ['id' => 20, 'firstname' => 'Bob'],
            ['id' => 30, 'firstname' => 'Carol'],
            ['id' => 40, 'firstname' => 'Dave'],
        ]);

        $available = $this->service->getAvailableUsers(1);

        $this->assertCount(2, $available);
        $ids = array_column($available, 'id');
        $this->assertContains(30, $ids);
        $this->assertContains(40, $ids);
        $this->assertNotContains(10, $ids);
        $this->assertNotContains(20, $ids);
    }

    public function test_available_users_returns_all_when_no_members(): void
    {
        $this->teamsRepo->method('getTeamMembers')->willReturn([]);

        $this->userRepo->method('getAll')->willReturn([
            ['id' => 1, 'firstname' => 'Alice'],
            ['id' => 2, 'firstname' => 'Bob'],
        ]);

        $available = $this->service->getAvailableUsers(99);

        $this->assertCount(2, $available);
    }

    public function test_available_users_returns_empty_when_all_are_members(): void
    {
        $this->teamsRepo->method('getTeamMembers')->willReturn([
            ['id' => 1, 'firstname' => 'Alice', 'lastname' => 'A', 'username' => 'alice', 'role' => 'editor', 'profileId' => '', 'addedOn' => ''],
        ]);

        $this->userRepo->method('getAll')->willReturn([
            ['id' => 1, 'firstname' => 'Alice'],
        ]);

        $available = $this->service->getAvailableUsers(1);

        $this->assertCount(0, $available);
    }

    public function test_available_users_returns_empty_when_user_repo_returns_false(): void
    {
        $this->teamsRepo->method('getTeamMembers')->willReturn([]);
        $this->userRepo->method('getAll')->willReturn(false);

        $available = $this->service->getAvailableUsers(1);

        $this->assertCount(0, $available);
    }

    // -----------------------------------------------------------------------
    // getUnassignedTeamsForProject
    // -----------------------------------------------------------------------

    public function test_unassigned_teams_for_project_excludes_assigned(): void
    {
        $this->teamsRepo->method('getTeamsForProject')->with(5)->willReturn([
            ['id' => 1, 'name' => 'Team A', 'description' => null, 'memberCount' => 3],
        ]);

        $this->teamsRepo->method('getAllTeams')->willReturn([
            ['id' => 1, 'name' => 'Team A', 'description' => null, 'memberCount' => 3],
            ['id' => 2, 'name' => 'Team B', 'description' => null, 'memberCount' => 2],
            ['id' => 3, 'name' => 'Team C', 'description' => null, 'memberCount' => 1],
        ]);

        $unassigned = $this->service->getUnassignedTeamsForProject(5);

        $this->assertCount(2, $unassigned);
        $ids = array_column($unassigned, 'id');
        $this->assertContains(2, $ids);
        $this->assertContains(3, $ids);
        $this->assertNotContains(1, $ids);
    }

    public function test_unassigned_teams_for_project_returns_all_when_none_assigned(): void
    {
        $this->teamsRepo->method('getTeamsForProject')->willReturn([]);

        $this->teamsRepo->method('getAllTeams')->willReturn([
            ['id' => 1, 'name' => 'Team A', 'description' => null, 'memberCount' => 0],
            ['id' => 2, 'name' => 'Team B', 'description' => null, 'memberCount' => 0],
        ]);

        $unassigned = $this->service->getUnassignedTeamsForProject(99);

        $this->assertCount(2, $unassigned);
    }

    public function test_unassigned_teams_for_project_returns_empty_when_all_assigned(): void
    {
        $teams = [
            ['id' => 1, 'name' => 'Team A', 'description' => null, 'memberCount' => 2],
            ['id' => 2, 'name' => 'Team B', 'description' => null, 'memberCount' => 1],
        ];

        $this->teamsRepo->method('getTeamsForProject')->willReturn($teams);
        $this->teamsRepo->method('getAllTeams')->willReturn($teams);

        $unassigned = $this->service->getUnassignedTeamsForProject(5);

        $this->assertCount(0, $unassigned);
    }

    // -----------------------------------------------------------------------
    // getUnassignedTeamsForClient
    // -----------------------------------------------------------------------

    public function test_unassigned_teams_for_client_excludes_assigned(): void
    {
        $this->teamsRepo->method('getTeamsForClient')->with(7)->willReturn([
            ['id' => 2, 'name' => 'Team B', 'description' => null, 'memberCount' => 5],
        ]);

        $this->teamsRepo->method('getAllTeams')->willReturn([
            ['id' => 1, 'name' => 'Team A', 'description' => null, 'memberCount' => 3],
            ['id' => 2, 'name' => 'Team B', 'description' => null, 'memberCount' => 5],
        ]);

        $unassigned = $this->service->getUnassignedTeamsForClient(7);

        $this->assertCount(1, $unassigned);
        $this->assertSame(1, $unassigned[0]['id']);
    }

    // -----------------------------------------------------------------------
    // createTeam / deleteTeam - verify repo is called
    // -----------------------------------------------------------------------

    public function test_create_team_delegates_to_repo_and_returns_id(): void
    {
        $values = ['name' => 'New Team', 'description' => null];
        $this->teamsRepo->expects($this->once())->method('createTeam')->with($values)->willReturn(42);

        $id = $this->service->createTeam($values);

        $this->assertSame(42, $id);
    }

    public function test_create_team_returns_false_on_repo_failure(): void
    {
        $this->teamsRepo->method('createTeam')->willReturn(false);

        $id = $this->service->createTeam(['name' => 'Bad']);

        $this->assertFalse($id);
    }

    public function test_delete_team_delegates_to_repo(): void
    {
        $this->teamsRepo->expects($this->once())->method('deleteTeam')->with(5);

        $this->service->deleteTeam(5);
    }

    public function test_add_user_to_team_delegates_to_repo(): void
    {
        $this->teamsRepo->expects($this->once())->method('addUserToTeam')->with(3, 99);

        $this->service->addUserToTeam(3, 99);
    }

    public function test_remove_user_from_team_delegates_to_repo(): void
    {
        $this->teamsRepo->expects($this->once())->method('removeUserFromTeam')->with(3, 99);

        $this->service->removeUserFromTeam(3, 99);
    }

    public function test_add_team_to_project_delegates_to_repo(): void
    {
        $this->teamsRepo->expects($this->once())->method('addTeamToProject')->with(2, 10);

        $this->service->addTeamToProject(2, 10);
    }

    public function test_remove_team_from_project_delegates_to_repo(): void
    {
        $this->teamsRepo->expects($this->once())->method('removeTeamFromProject')->with(2, 10);

        $this->service->removeTeamFromProject(2, 10);
    }

    public function test_add_team_to_client_delegates_to_repo(): void
    {
        $this->teamsRepo->expects($this->once())->method('addTeamToClient')->with(2, 7);

        $this->service->addTeamToClient(2, 7);
    }

    public function test_remove_team_from_client_delegates_to_repo(): void
    {
        $this->teamsRepo->expects($this->once())->method('removeTeamFromClient')->with(2, 7);

        $this->service->removeTeamFromClient(2, 7);
    }
}
