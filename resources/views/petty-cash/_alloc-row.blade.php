<tr class="alloc-row">
    <td><select class="form-select form-select-sm cc" name="allocations[{{ $i }}][cost_center_id]" aria-label="Cost centre">
        <option value="">Cost centre</option>
        @foreach ($costCenters as $c)<option value="{{ $c->id }}" data-account="{{ $c->expense_account_id }}" @selected(($a['cost_center_id'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach
    </select></td>
    <td><select class="form-select form-select-sm acc" name="allocations[{{ $i }}][account_id]" aria-label="Expense account">
        <option value="">Account</option>
        <optgroup label="Expenses">
            @foreach ($accounts->where('type', 'expense') as $ac)<option value="{{ $ac->id }}" @selected(($a['account_id'] ?? '') == $ac->id)>{{ $ac->code }} - {{ $ac->name }}</option>@endforeach
        </optgroup>
        <optgroup label="Other accounts">
            @foreach ($accounts->where('type', '!=', 'expense') as $ac)<option value="{{ $ac->id }}" @selected(($a['account_id'] ?? '') == $ac->id)>{{ $ac->code }} - {{ $ac->name }}</option>@endforeach
        </optgroup>
    </select></td>
    <td><input class="form-control form-control-sm" name="allocations[{{ $i }}][description]" value="{{ $a['description'] ?? '' }}" aria-label="Allocation description"></td>
    <td><input type="number" step="0.01" min="0" class="form-control form-control-sm num a-amt" name="allocations[{{ $i }}][amount]" value="{{ $a['amount'] ?? '' }}" aria-label="Allocation amount"></td>
    <td><button type="button" class="btn btn-sm btn-outline-secondary rm" aria-label="Remove allocation">Remove</button></td>
</tr>
