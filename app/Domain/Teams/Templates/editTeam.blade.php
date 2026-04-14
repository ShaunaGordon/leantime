@extends($layout)

@section('content')

<x-global::pageheader :icon="'fa fa-user-group'">
    <h5>{{ __('teams.administration') }}</h5>
    <h1>{{ $tpl->get('team')['name'] }}</h1>
    <x-slot name="actions">
        <a href="{{ BASE_URL }}/teams/showAll" class="btn btn-default">
            <i class="fa fa-arrow-left"></i> {{ __('teams.all_teams') }}
        </a>
    </x-slot>
</x-global::pageheader>

@displayNotification()

<div class="maincontent">
    <div class="maincontentinner">

        @php $team = $tpl->get('team'); @endphp

        {{-- Team details form --}}
        <form method="post" action="{{ BASE_URL }}/teams/editTeam/{{ $team['id'] }}">
            @csrf

            <div class="row">
                <div class="col-md-6">
                    <h4 class="tw-mb-4">{{ __('teams.team_details') }}</h4>

                    <div class="form-group">
                        <label for="name">{{ __('teams.name') }} *</label>
                        <input type="text" id="name" name="name" class="formControl"
                               value="{{ $team['name'] }}" required />
                    </div>

                    <div class="form-group">
                        <label for="description">{{ __('teams.description') }}</label>
                        <textarea id="description" name="description"
                                  class="formControl" rows="4">{{ $team['description'] ?? '' }}</textarea>
                    </div>

                    <div class="form-group tw-mt-4 tw-flex tw-gap-2">
                        <input type="submit" name="saveTeam" value="{{ __('general.save') }}"
                               class="btn btn-primary" />
                        <button type="submit" name="deleteTeam" value="1"
                                class="btn btn-danger"
                                onclick="return confirm('{{ __('teams.confirm_delete') }}')">
                            <i class="fa fa-trash"></i> {{ __('general.delete') }}
                        </button>
                    </div>
                </div>
            </div>
        </form>

        <hr class="tw-my-6" />

        {{-- Member management --}}
        <div class="row">
            <div class="col-md-8">
                <h4 class="tw-mb-4">{{ __('teams.members') }}</h4>

                <div id="team-member-list">
                    @include('teams::partials.memberList', ['members' => $tpl->get('members'), 'teamId' => $team['id']])
                </div>

                @if (count($tpl->get('availableUsers')) > 0)
                    <div class="tw-mt-4 tw-flex tw-gap-2 tw-items-end">
                        <div class="form-group tw-mb-0 tw-flex-1">
                            <label for="addUserId">{{ __('teams.add_member') }}</label>
                            <select id="addUserId" name="userId" class="formControl">
                                <option value="">-- {{ __('teams.select_user') }} --</option>
                                @foreach ($tpl->get('availableUsers') as $user)
                                    <option value="{{ $user['id'] }}">
                                        {{ $user['firstname'] }} {{ $user['lastname'] }} ({{ $user['username'] }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button class="btn btn-default"
                                hx-post="{{ BASE_URL }}/hx/teams/teamMembers/addUser"
                                hx-include="#addUserId"
                                hx-vals='{"teamId": "{{ $team['id'] }}"}'
                                hx-target="#team-member-list"
                                hx-swap="innerHTML">
                            <i class="fa fa-plus"></i> {{ __('teams.add') }}
                        </button>
                    </div>
                @endif
            </div>
        </div>

    </div>
</div>

@endsection
