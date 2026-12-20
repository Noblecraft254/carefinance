@include('reports.forms._dates')
<div class="col-md-3"><label class="form-label" for="f-cashier">Cashier</label>
    <select id="f-cashier" class="form-select" name="cashier_id"><option value="">All cashiers</option>
        @foreach ($cashiers as $c)<option value="{{ $c->id }}" @selected(request('cashier_id') == $c->id)>{{ $c->name }}</option>@endforeach
    </select></div>
<div class="col-md-3"><label class="form-label" for="f-grp">Layout</label>
    <select id="f-grp" class="form-select" name="group_by">
        <option value="detail" @selected(request('group_by', 'detail') === 'detail')>Detailed (one row per shift)</option>
        <option value="cashier" @selected(request('group_by') === 'cashier')>Grouped by cashier</option>
        <option value="date" @selected(request('group_by') === 'date')>Grouped by date</option>
    </select></div>
