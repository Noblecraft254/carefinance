<div class="col-md-4"><label class="form-label" for="f-ins">Insurance company</label>
    <select id="f-ins" class="form-select" name="insurance_id"><option value="">All insurance companies</option>
        @foreach ($insurances as $i)<option value="{{ $i->id }}" @selected(request('insurance_id') == $i->id)>{{ $i->iname }}</option>@endforeach
    </select></div>
@include('reports.forms._dates')
<div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="f-grp" name="grouped" value="1" @checked(request()->boolean('grouped'))>
    <label class="form-check-label" for="f-grp">Grouped summary per insurance company (untick for the detailed ledger)</label></div></div>
