@extends('layouts.panel')
@section('content')
<div class="card">
    <h2>Set Up Your Merchant Profile</h2>
    <form method="POST" action="{{ route('merchant.setup') }}">
        @csrf
        <label>Company Name</label>
        <input type="text" name="company_name" required>
        <button type="submit">Create Merchant</button>
    </form>
</div>
@endsection