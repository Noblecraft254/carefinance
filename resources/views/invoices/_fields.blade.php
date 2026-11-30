<div class="row g-3">
  <div class="col-md-5"><label class="form-label">Supplier</label><select name="supplier_id" class="form-select" required><option value="">Select…</option>@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
  <div class="col-md-3"><label class="form-label">Supplier invoice no.</label><input name="invoice_no" class="form-control" maxlength="50" required></div>
  <div class="col-md-2"><label class="form-label">Invoice date</label><input type="date" name="invoice_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
  <div class="col-md-2"><label class="form-label">Due date</label><input type="date" name="due_date" class="form-control" title="Blank = supplier terms"></div>
  <div class="col-12"><label class="form-label">Narration</label><input name="description" class="form-control" maxlength="255"></div>
</div>
<h6 class="mt-4">Items</h6>
<div class="table-responsive">
<table class="table table-sm align-middle mb-2" id="itemsTbl">
  <thead><tr><th style="width:30%">Account (expense / asset)</th><th>Description</th><th style="width:9%" class="num">Qty</th><th style="width:14%" class="num">Unit price</th><th style="width:14%" class="num">Line total</th><th style="width:36px"></th></tr></thead>
  <tbody></tbody>
  <tfoot><tr><td colspan="4" class="text-end fw-semibold">Invoice total</td><td class="num fw-semibold" id="itemsTotal">0.00</td><td></td></tr></tfoot>
</table>
</div>
<button type="button" class="btn btn-sm btn-outline-primary" id="addItem">+ Add item</button>
<select id="accTpl" class="d-none" tabindex="-1">@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->code }} – {{ $a->name }}</option>@endforeach</select>
