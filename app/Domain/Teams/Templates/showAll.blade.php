@extends($layout)

@section('content')

<x-global::pageheader :icon="'fa fa-user-group'">
    <h5>{{ __('teams.administration') }}</h5>
    <h1>{{ __('teams.all_teams') }}</h1>
    <x-slot name="actions">
        <a href="{{ BASE_URL }}/teams/newTeam" class="btn btn-primary">
            <i class="fa fa-plus"></i> {{ __('teams.new_team') }}
        </a>
    </x-slot>
</x-global::pageheader>

@displayNotification()

<div class="maincontent">
    <div class="maincontentinner">

        @if (count($tpl->get('teams')) === 0)
            <div class="row">
                <div class="col-md-12">
                    <p class="tw-text-center tw-mt-8">
                        {{ __('teams.no_teams_yet') }}
                        <a href="{{ BASE_URL }}/teams/newTeam">{{ __('teams.create_first_team') }}</a>
                    </p>
                </div>
            </div>
        @else
            <table class="table tablesorter" id="teams-table">
                <thead>
                    <tr>
                        <th>{{ __('teams.name') }}</th>
                        <th>{{ __('teams.description') }}</th>
                        <th>{{ __('teams.members') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tpl->get('teams') as $team)
                        <tr>
                            <td>
                                <a href="{{ BASE_URL }}/teams/editTeam/{{ $team['id'] }}">
                                    {{ $team['name'] }}
                                </a>
                            </td>
                            <td>{{ $team['description'] ?? '' }}</td>
                            <td>{{ $team['memberCount'] }}</td>
                            <td class="tw-text-right">
                                <a href="{{ BASE_URL }}/teams/editTeam/{{ $team['id'] }}"
                                   class="btn btn-default btn-xs">
                                    <i class="fa fa-edit"></i> {{ __('general.edit') }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

    </div>
</div>

@endsection
