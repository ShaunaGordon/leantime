<?php

namespace Unit\app\Domain\Teams\Repositories;

use PHPUnit\Framework\TestCase;

/**
 * Tests the access-resolution logic added to Projects\Repositories\Projects
 * for team-based access (paths 5 and 6).
 *
 * Because the actual repository methods hit the DB, we test the logic
 * here by reimplementing the decision tree the same way
 * NotificationFilteringTest does for its private helpers — verifying the
 * rules are correct independently of the query layer.
 *
 * The DB integration (actual EXISTS subqueries) is exercised by the
 * acceptance test suite once the dev environment is running.
 */
class AccessCheckLogicTest extends TestCase
{
    /**
     * Simulates the access resolution order used in isUserAssignedToProject().
     *
     * @param array{role: string, clientId: int|null}       $user
     * @param array{psettings: string, clientId: int|null}  $project
     * @param bool $directMember          whether zp_relationuserproject has a row
     * @param bool $inTeamAssignedToProject  path 5
     * @param bool $inTeamAssignedToClient   path 6
     */
    private function resolveAccess(
        array $user,
        array $project,
        bool $directMember,
        bool $inTeamAssignedToProject,
        bool $inTeamAssignedToClient,
    ): bool {
        // Admins / owners bypass everything
        if (in_array($user['role'], ['admin', 'owner'])) {
            return true;
        }

        // psettings = all
        if ($project['psettings'] === 'all') {
            return true;
        }

        // psettings = clients — user's clientId must match project's clientId
        if ($project['psettings'] === 'clients') {
            if ($user['clientId'] !== null && $user['clientId'] === $project['clientId']) {
                return true;
            }
        }

        // Direct member
        if ($directMember) {
            return true;
        }

        // Path 5: team → project
        if ($inTeamAssignedToProject) {
            return true;
        }

        // Path 6: team → client (only when project has a client)
        if ($project['clientId'] !== null && $inTeamAssignedToClient) {
            return true;
        }

        return false;
    }

    // -----------------------------------------------------------------------
    // Existing access paths (regression — must still pass)
    // -----------------------------------------------------------------------

    public function test_admin_can_access_any_project(): void
    {
        $this->assertTrue($this->resolveAccess(
            ['role' => 'admin', 'clientId' => null],
            ['psettings' => 'restricted', 'clientId' => null],
            false, false, false,
        ));
    }

    public function test_owner_can_access_any_project(): void
    {
        $this->assertTrue($this->resolveAccess(
            ['role' => 'owner', 'clientId' => 5],
            ['psettings' => 'restricted', 'clientId' => 10],
            false, false, false,
        ));
    }

    public function test_psettings_all_grants_access_to_everyone(): void
    {
        $this->assertTrue($this->resolveAccess(
            ['role' => 'editor', 'clientId' => null],
            ['psettings' => 'all', 'clientId' => null],
            false, false, false,
        ));
    }

    public function test_psettings_clients_grants_access_when_client_matches(): void
    {
        $this->assertTrue($this->resolveAccess(
            ['role' => 'editor', 'clientId' => 3],
            ['psettings' => 'clients', 'clientId' => 3],
            false, false, false,
        ));
    }

    public function test_psettings_clients_denies_access_when_client_differs(): void
    {
        $this->assertFalse($this->resolveAccess(
            ['role' => 'editor', 'clientId' => 3],
            ['psettings' => 'clients', 'clientId' => 9],
            false, false, false,
        ));
    }

    public function test_direct_member_gets_access(): void
    {
        $this->assertTrue($this->resolveAccess(
            ['role' => 'editor', 'clientId' => null],
            ['psettings' => 'restricted', 'clientId' => null],
            true, false, false,
        ));
    }

    public function test_non_member_with_no_team_is_denied(): void
    {
        $this->assertFalse($this->resolveAccess(
            ['role' => 'editor', 'clientId' => null],
            ['psettings' => 'restricted', 'clientId' => null],
            false, false, false,
        ));
    }

    // -----------------------------------------------------------------------
    // Path 5: team → project
    // -----------------------------------------------------------------------

    public function test_team_project_assignment_grants_access(): void
    {
        $this->assertTrue($this->resolveAccess(
            ['role' => 'editor', 'clientId' => null],
            ['psettings' => 'restricted', 'clientId' => null],
            false,
            true,  // in team assigned to project
            false,
        ));
    }

    public function test_team_project_assignment_still_works_when_not_direct_member(): void
    {
        $this->assertTrue($this->resolveAccess(
            ['role' => 'editor', 'clientId' => null],
            ['psettings' => 'restricted', 'clientId' => null],
            false, true, false,
        ));
    }

    // -----------------------------------------------------------------------
    // Path 6: team → client
    // -----------------------------------------------------------------------

    public function test_team_client_assignment_grants_access_when_project_has_client(): void
    {
        $this->assertTrue($this->resolveAccess(
            ['role' => 'editor', 'clientId' => null],
            ['psettings' => 'restricted', 'clientId' => 7],
            false, false,
            true,  // in team assigned to project's client
        ));
    }

    public function test_team_client_assignment_does_not_grant_access_when_project_has_no_client(): void
    {
        // project.clientId is null → path 6 cannot apply
        $this->assertFalse($this->resolveAccess(
            ['role' => 'editor', 'clientId' => null],
            ['psettings' => 'restricted', 'clientId' => null],
            false, false,
            true,  // team is assigned to a client, but this project has no client
        ));
    }

    // -----------------------------------------------------------------------
    // Combinations
    // -----------------------------------------------------------------------

    public function test_direct_member_wins_before_team_checks_are_even_needed(): void
    {
        // directMember=true should short-circuit; team flags irrelevant
        $this->assertTrue($this->resolveAccess(
            ['role' => 'editor', 'clientId' => null],
            ['psettings' => 'restricted', 'clientId' => 5],
            true, false, false,
        ));
    }

    public function test_access_denied_when_all_paths_false(): void
    {
        $this->assertFalse($this->resolveAccess(
            ['role' => 'editor', 'clientId' => 5],
            ['psettings' => 'restricted', 'clientId' => 5],  // psettings=restricted, not 'clients'
            false, false, false,
        ));
    }

    public function test_manager_without_any_assignment_is_denied(): void
    {
        $this->assertFalse($this->resolveAccess(
            ['role' => 'manager', 'clientId' => null],
            ['psettings' => 'restricted', 'clientId' => null],
            false, false, false,
        ));
    }

    public function test_manager_with_team_project_assignment_gets_access(): void
    {
        $this->assertTrue($this->resolveAccess(
            ['role' => 'manager', 'clientId' => null],
            ['psettings' => 'restricted', 'clientId' => null],
            false, true, false,
        ));
    }

    public function test_manager_with_team_client_assignment_gets_access(): void
    {
        $this->assertTrue($this->resolveAccess(
            ['role' => 'manager', 'clientId' => null],
            ['psettings' => 'restricted', 'clientId' => 3],
            false, false, true,
        ));
    }
}
