@include('reports.forms._dates')
<div class="col-md-3"><label class="form-label" for="f-type">{{ $typeLabel ?? 'Type' }}</label>
    <select id="f-type" class="form-select" name="type"><option value="">All</option>
        @foreach ($types as $k => $label)<option value="{{ $k }}" @selected(request('type') === (string) $k)>{{ $label }}</option>@endforeach
    </select></div>
<div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="f-grp" name="grouped" value="1" @checked(request()->boolean('grouped'))><label class="form-check-label" for="f-grp">Grouped (untick for the full list)</label></div></div>
