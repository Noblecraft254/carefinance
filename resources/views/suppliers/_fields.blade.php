@php $f = fn($k) => old($k, $supplier->$k); @endphp
  <div class="row g-3">
    <div class="col-md-3"><label class="form-label">Code</label><input name="code" class="form-control" value="{{ $f('code') }}" required></div>
    <div class="col-md-9"><label class="form-label">Supplier name</label><input name="name" class="form-control" value="{{ $f('name') }}" required></div>
    <div class="col-md-4"><label class="form-label">Contact person</label><input name="contact_person" class="form-control" value="{{ $f('contact_person') }}"></div>
    <div class="col-md-4"><label class="form-label">Phone</label><input name="phone" class="form-control" value="{{ $f('phone') }}"></div>
    <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ $f('email') }}"></div>
    <div class="col-md-8"><label class="form-label">Address</label><input name="address" class="form-control" value="{{ $f('address') }}"></div>
    <div class="col-md-4"><label class="form-label">Tax PIN</label><input name="tax_pin" class="form-control" value="{{ $f('tax_pin') }}"></div>
    <div class="col-md-3"><label class="form-label">Payment terms (days)</label><input type="number" name="payment_terms_days" class="form-control" value="{{ $f('payment_terms_days') }}" required></div>
    @unless($supplier->exists)
    <div class="col-md-3"><label class="form-label">Opening balance <small class="text-muted">(+ owed to supplier, − advance paid)</small></label><input type="number" step="0.01" name="opening_balance" class="form-control" value="{{ old('opening_balance') }}"></div>
    <div class="col-md-2"><label class="form-label">As at date</label><input type="date" name="opening_date" class="form-control" value="{{ old('opening_date', now()->toDateString()) }}"></div>
    @endunless
    <div class="col-md-3 d-flex align-items-end"><div class="form-check"><input type="checkbox" class="form-check-input" name="is_active" value="1" id="sup_active" @checked($f('is_active'))><label class="form-check-label" for="sup_active">Active</label></div></div>
  </div>
