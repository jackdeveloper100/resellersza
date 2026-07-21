@extends('layouts.app')

@section('content')
<div class="container">
    <h2>Edit Admin Fee</h2>

    <form action="{{ route('admin.admin_fees.update', $adminFee->id) }}" method="POST">
        @csrf
        @method('PUT')

        @include('admin.admin_fees.form')

        <button type="submit" class="btn btn-primary mt-3">Update Fee</button>
    </form>
</div>
@endsection