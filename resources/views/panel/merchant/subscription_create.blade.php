@extends('layouts.panel')
@section('content')
<div class="card">
    <h2>Assign Plan to Customer</h2>
    <form method="POST" action="{{ route('merchant.subscriptions.store') }}">
        @csrf
        <label>Customer</label>
        <select name="customer_id" required>
            @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ $c->email }})</option>@endforeach
        </select>
        <label>Plan</label>
        <select name="plan_id" required>
            @foreach($plans as $p)<option value="{{ $p->id }}">{{ $p->name }} — ₹{{ $p->base_price }}/{{ $p->billing_cycle }}</option>@endforeach
        </select>
        <button type="submit">Assign (supersedes any existing active subscription)</button>
    </form>
</div>
@endsection