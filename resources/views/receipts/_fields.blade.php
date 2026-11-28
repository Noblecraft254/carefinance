  <div class="row g-3">
    <div class="col-md-4"><label class="form-label">Supplier</label><select id="rcpSupplier" name="supplier_id" class="form-select" required><option value="">Select…</option>@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Payment date</label><input type="date" name="payment_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
    <div class="col-md-2"><label class="form-label">Amount</label><input type="number" step="0.01" min="0.01" id="rcpAmount" name="amount" class="form-control" value="" required></div>
    <div class="col-md-4"><label class="form-label">Paid from (cash/bank account)</label><select name="account_id" class="form-select" required>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->code }} – {{ $a->name }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label">Method</label><select name="method" class="form-select">@foreach(['Bank','Cash','Cheque','Mobile Money','Other'] as $m)<option>{{ $m }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label">Reference</label><input name="reference" class="form-control" value=""></div>
    <div class="col-md-5"><label class="form-label">Notes</label><input name="notes" class="form-control" value=""></div>
  </div>
  <hr>
  <div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="mb-0">Allocate to outstanding invoices</h6>
    <button type="button" id="rcpAuto" class="btn btn-sm btn-outline-secondary">Auto-allocate (oldest first)</button>
  </div>
  <table class="table table-sm bg-white" id="rcpTbl"><thead><tr><th>Invoice #</th><th>Date</th><th>Due</th><th class="num">Balance</th><th style="width:160px">Allocate</th></tr></thead><tbody><tr><td colspan="5" class="text-muted">Select a supplier.</td></tr></tbody></table>
  <div class="text-end small">Allocated: <strong id="rcpAlloc">0.00</strong> &nbsp; Unallocated (on account): <strong id="rcpUnalloc">0.00</strong></div>
