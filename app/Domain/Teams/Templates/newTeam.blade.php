@extends($layout)

@section('content')

<x-global::pageheader :icon="'fa fa-user-group'">
    <h5>{{ __('teams.administration') }}</h5>
    <h1>{{ __('teams.new_team') }}</h1>
</x-global::pageheader>

@displayNotification()

<div class="maincontent">
    <div class="maincontentinner">

        <form method="post" action="{{ BASE_URL }}/teams/newTeam">
            @csrf

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="name">{{ __('teams.name') }} *</label>
                        <input type="text" id="name" name="name" class="formControl"
                               value="{{ old('name') }}" required autofocus />
                    </div>

                    <div class="form-group">
                        <label for="description">{{ __('teams.description') }}</label>
                        <textarea id="description" name="description"
                                  class="formControl" rows="4">{{ old('description') }}</textarea>
                    </div>

                    <div class="form-group tw-mt-4">
                        <input type="submit" name="save" value="{{ __('general.save') }}"
                               class="btn btn-primary" />
                        <a href="{{ BASE_URL }}/teams/showAll" class="btn btn-default tw-ml-2">
                            {{ __('general.cancel') }}
                        </a>
                    </div>
                </div>
            </div>

        </form>

    </div>
</div>

@endsection
