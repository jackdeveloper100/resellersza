<div class="form-group">
    <label for="name">Fee Name</label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $adminFee->name ?? '') }}" required>
</div>

<div class="form-group mt-3">
    <label for="amount">Amount (PKR)</label>
    <input type="number" name="amount" class="form-control" value="{{ old('amount', $adminFee->amount ?? '') }}" required>
</div>

<div class="form-group mt-3">
    <label for="type">Type</label>
    <select name="type" class="form-control" required>
        <option value="fixed" {{ (old('type', $adminFee->type ?? '') == 'fixed') ? 'selected' : '' }}>Fixed</option>
        <option value="percentage" {{ (old('type', $adminFee->type ?? '') == 'percentage') ? 'selected' : '' }}>Percentage</option>
    </select>
</div>

<div class="form-group mt-3">
    <label for="status">Status</label>
    <select name="status" class="form-control" required>
        <option value="1" {{ (old('status', $adminFee->status ?? '') == '1') ? 'selected' : '' }}>Active</option>
        <option value="0" {{ (old('status', $adminFee->status ?? '') == '0') ? 'selected' : '' }}>Inactive</option>
    </select>
</div>