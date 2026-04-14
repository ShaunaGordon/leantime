@php
    $assignedTeams  = $assignedTeams  ?? $tpl->get('assignedTeams')  ?? [];
    $availableTeams = $availableTeams ?? $tpl->get('availableTeams') ?? [];
    $clientId       = $clientId       ?? $tpl->get('clientId')       ?? 0;
@endphp

@if (count($assignedTeams) === 0)
    <p class="stdformHint">{{ __('teams.no_teams_assigned') }}</p>
@else
    <table class="table table-bordered table-sm" style="margin-bottom:10px;">
        <thead>
            <tr>
                <th>{{ __('teams.name') }}</th>
                <th>{{ __('teams.members') }}</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($assignedTeams as $team)
                <tr>
                    <td>{{ $team['name'] }}</td>
                    <td>{{ (int) $team['memberCount'] }}</td>
                    <td>
                        <button class="btn btn-danger btn-xs"
                                hx-post="{{ BASE_URL }}/hx/teams/clientTeams/removeTeam"
                                hx-vals='{"teamId": "{{ $team['id'] }}", "clientId": "{{ $clientId }}"}'
                                hx-target="#client-team-list"
                                hx-swap="innerHTML">
                            <i class="fa fa-times"></i>
                        </button>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

@if (count($availableTeams) > 0)
    <div style="display:flex; gap:8px; align-items:flex-end; margin-top:8px;">
        <div style="flex:1;">
            <label for="addClientTeamId">{{ __('teams.add_team') }}</label>
            <select id="addClientTeamId" class="formControl">
                <option value="">-- {{ __('teams.select_team') }} --</option>
                @foreach ($availableTeams as $team)
                    <option value="{{ $team['id'] }}">{{ $team['name'] }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-default"
                hx-post="{{ BASE_URL }}/hx/teams/clientTeams/addTeam"
                hx-include="#addClientTeamId"
                hx-vals='{"clientId": "{{ $clientId }}"}'
                hx-target="#client-team-list"
                hx-swap="innerHTML">
            <i class="fa fa-plus"></i> {{ __('teams.add') }}
        </button>
    </div>
@endif
