<div class="col-md-2"><label class="form-label" for="f-pno">Patient no.</label><input id="f-pno" class="form-control" name="pno" value="{{ request('pno') }}" placeholder="All patients"></div>
<div class="col-md-3"><label class="form-label" for="f-ins">Insurance company</label>
    <select id="f-ins" class="form-select" name="insurance_id"><option value="">All</option>
        @foreach ($insurances as $i)<option value="{{ $i->id }}" @selected(request('insurance_id') == $i->id)>{{ $i->iname }}</option>@endforeach
    </select></div>
@include('reports.forms._dates')
<div class="col-md-3">
    <div class="form-check"><input class="form-check-input" type="checkbox" id="f-grp" name="grouped" value="1" @checked(request()->boolean('grouped'))><label class="form-check-label" for="f-grp">Grouped summary (untick for detailed)</label></div>
    <select class="form-select form-select-sm mt-1" name="group_by" aria-label="Group by"><option value="patient" @selected(request('group_by') !== 'company')>Group by patient</option><option value="company" @selected(request('group_by') === 'company')>Group by insurance company</option></select>
</div>
