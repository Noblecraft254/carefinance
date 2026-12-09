<div class="col-md-4"><label class="form-label" for="f-sup">Supplier</label>
    <select id="f-sup" class="form-select" name="supplier_id" required><option value="">Choose supplier</option>
        @foreach ($suppliers as $id => $name)<option value="{{ $id }}" @selected(request('supplier_id') == $id)>{{ $name }}</option>@endforeach
    </select></div>
@include('reports.forms._dates')
