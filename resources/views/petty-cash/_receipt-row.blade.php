<tr class="receipt-row">
    <td><input class="form-control form-control-sm" name="receipts[{{ $i }}][receipt_ref]" value="{{ $r['receipt_ref'] ?? '' }}" placeholder="Receipt ref" aria-label="Receipt reference"></td>
    <td><input type="date" class="form-control form-control-sm" name="receipts[{{ $i }}][receipt_date]" value="{{ $r['receipt_date'] ?? '' }}" aria-label="Receipt date"></td>
    <td><input class="form-control form-control-sm" name="receipts[{{ $i }}][description]" value="{{ $r['description'] ?? '' }}" aria-label="Receipt description"></td>
    <td><input type="number" step="0.01" min="0" class="form-control form-control-sm num r-amt" name="receipts[{{ $i }}][amount]" value="{{ $r['amount'] ?? '' }}" aria-label="Receipt amount"></td>
    <td class="text-center"><input type="checkbox" class="form-check-input" name="receipts[{{ $i }}][etr_receipt]" value="1" @checked(! empty($r['etr_receipt'])) aria-label="ETR receipt"></td>
    <td class="text-center"><input type="checkbox" class="form-check-input" name="receipts[{{ $i }}][etims_scanned]" value="1" @checked(! empty($r['etims_scanned'])) aria-label="eTIMS scanned"></td>
    <td><button type="button" class="btn btn-sm btn-outline-secondary rm" aria-label="Remove receipt">Remove</button></td>
</tr>
