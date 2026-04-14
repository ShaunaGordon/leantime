@php
    $members = $members ?? $tpl->get('members') ?? [];
    $teamId  = $teamId  ?? $tpl->get('teamId')  ?? 0;
@endphp

@if (count($members) === 0)
    <p class="tw-text-sm tw-text-gray-500">{{ __('teams.no_members_yet') }}</p>
@else
    <table class="table table-sm tw-w-full">
        <thead>
            <tr>
                <th>{{ __('teams.member_name') }}</th>
                <th>{{ __('teams.member_username') }}</th>
                <th>{{ __('teams.member_role') }}</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($members as $member)
                <tr>
                    <td>{{ $member['firstname'] }} {{ $member['lastname'] }}</td>
                    <td>{{ $member['username'] }}</td>
                    <td>{{ $member['role'] }}</td>
                    <td class="tw-text-right">
                        <button class="btn btn-danger btn-xs"
                                hx-post="{{ BASE_URL }}/hx/teams/teamMembers/removeUser"
                                hx-vals='{"teamId": "{{ $teamId }}", "userId": "{{ $member['id'] }}"}'
                                hx-target="#team-member-list"
                                hx-swap="innerHTML"
                                hx-confirm="{{ __('teams.confirm_remove_member') }}">
                            <i class="fa fa-times"></i>
                        </button>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
