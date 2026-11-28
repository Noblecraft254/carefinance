{{-- Shared "Reverse" dialog. Buttons: data-bs-toggle="modal" data-bs-target="#reverseModal" data-url="…" data-label="invoice INV-1" --}}
<div class="modal fade" id="reverseModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="post" action="#" data-ajax>@csrf
  <div class="modal-header"><h5 class="modal-title">Reverse <span class="rev-title"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div class="alert alert-danger py-2 form-errors d-none"></div>
    <p class="small text-muted">The original stays on record and a reversing line appears on the supplier statement. This cannot be undone.</p>
    <div class="mb-3"><label class="form-label">Reversal date</label><input type="date" name="reversed_at" class="form-control" value="{{ now()->toDateString() }}" required></div>
    <div class="mb-3"><label class="form-label">Reason</label><input name="reversal_reason" class="form-control" maxlength="255" required></div>
  </div>
  <div class="modal-footer"><button class="btn btn-danger">Reverse</button><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button></div>
</form></div></div>
@push('scripts')
<script>
document.getElementById('reverseModal').addEventListener('show.bs.modal', e => {
  const m = e.currentTarget, b = e.relatedTarget, f = m.querySelector('form');
  f.reset(); f.querySelector('.form-errors').classList.add('d-none');
  f.action = b.dataset.url; m.querySelector('.rev-title').textContent = b.dataset.label || '';
});
</script>
@endpush
