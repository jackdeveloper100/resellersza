@extends('backend.layouts.app')

@section('content')
<div class="aiz-main-content">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0 h6">Admin Fees</h5>
            <a href="{{ route('admin.admin_fees.create') }}" class="btn btn-primary">Add New Fee</a>
        </div>
        <div class="card-body">
            <table class="table table-striped table-bordered aiz-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Fee Type</th>
                        <th>Amount</th>
                        <th>Type</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($admin_fees as $key => $fee)
                    <tr>
                        <td>{{ $key + 1 }}</td>
                        <td>{{ $fee->name }}</td>
                        <td>{{ $fee->amount }}</td>
                        <td>{{ $fee->type }}</td>
                        <td class="text-right">
                            <a class="btn btn-sm btn-warning" href="{{ route('admin.admin_fees.edit', $fee->id) }}">Edit</a>
                            <form action="{{ route('admin.admin_fees.destroy', $fee->id) }}" method="POST" style="display: inline-block;">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-danger" type="submit" onclick="return confirm('Are you sure?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection