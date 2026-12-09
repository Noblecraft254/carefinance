<div class="col-md-5"><label class="form-label" for="f-cb">Cashbook</label>
    <select id="f-cb" class="form-select" name="cashbook_id" required><option value="">Choose</option>
        @foreach ($cashbooks as $c)<option value="{{ $c->id }}" @selected(request('cashbook_id') == $c->id)>{{ $c->name }}</option>@endforeach
    </select></div>
@include('reports.forms._dates')
