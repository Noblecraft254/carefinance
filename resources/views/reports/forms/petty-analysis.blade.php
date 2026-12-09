<div class="col-md-4"><label class="form-label" for="f-cc">Cost centre</label>
    <select id="f-cc" class="form-select" name="cost_center_id"><option value="">All cost centres</option>
        @foreach ($costCenters as $c)<option value="{{ $c->id }}" @selected(request('cost_center_id') == $c->id)>{{ $c->name }}</option>@endforeach
    </select></div>
@include('reports.forms._dates')
<div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="f-grp" name="grouped" value="1" @checked(request()->boolean('grouped'))><label class="form-check-label" for="f-grp">Grouped by cost centre (untick for the listing)</label></div></div>
