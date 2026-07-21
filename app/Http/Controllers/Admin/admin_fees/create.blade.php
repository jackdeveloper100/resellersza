@extends('backend.layouts.app')

@section('content')
<div class="aiz-main-content">
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0 h6">Add Admin Fee</h5>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.admin_fees.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label for="name">Fee Type</label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. Service Fee">
                </div>

                <div class="form-group">
                    <label for="amount">Amount</label>
                    <input type="number" name="amount" class="form-control" required step="0.01" placeholder="e.g. 50">
                </div>

                <div class="form-group">
                    <label for="type">Fee Type</label>
                    <select name="type" class="form-control" required>
                        <option value="fixed">Fixed</option>
                        <option value="percentage">Percentage</option>
                    </select>
                </div>

                <div class="form-group text-right">
                    <button class="btn btn-primary" type="submit">Save Fee</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection