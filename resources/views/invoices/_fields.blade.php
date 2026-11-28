  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">Supplier</label><select name="supplier_id" class="form-select" required><option value="">Select…</option>@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
    <div class="col-md-6"><label class="form-label">Supplier invoice no.</label><input name="invoice_no" class="form-control" value="" required></div>
    <div class="col-md-4"><label class="form-label">Invoice date</label><input type="date" name="invoice_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
    <div class="col-md-4"><label class="form-label">Due date <small class="text-muted">(blank = supplier terms)</small></label><input type="date" name="due_date" class="form-control" value=""></div>
    <div class="col-md-4"><label class="form-label">Amount</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="" required></div>
    <div class="col-md-6"><label class="form-label">Expense / asset account</label><select name="account_id" class="form-select" required><option value="">Select…</option>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->code }} – {{ $a->name }}</option>@endforeach</select></div>
    <div class="col-md-6"><label class="form-label">Description</label><input name="description" class="form-control" value=""></div>
  </div>
