@extends('layouts.panel')
@section('content')
<div class="card">
    <h2>Create Plan</h2>
    <form method="POST" action="{{ route('merchant.plans') }}">
        @csrf
        <label>Name</label><input type="text" name="name" required>
        <label>Base Price</label><input type="number" step="0.01" name="base_price" required>
        <label>Billing Cycle</label>
        <select name="billing_cycle"><option value="monthly">Monthly</option><option value="yearly">Yearly</option></select>
        <label>Included Units</label><input type="number" name="included_units" required>
        <label>Overage Rate (per unit)</label><input type="number" step="0.0001" name="overage_rate" required>
        <button type="submit">Create Plan</button>
    </form>
</div>
<div class="card">
    <h2>My Plans</h2>
    <table>
        <tr><th>Name</th><th>Price</th><th>Cycle</th><th>Allowance</th><th>Overage Rate</th></tr>
        @foreach($plans as $p)
        <tr><td>{{ $p->name }}</td><td>₹{{ $p->base_price }}</td><td>{{ $p->billing_cycle }}</td><td>{{ number_format($p->included_units) }}</td><td>₹{{ $p->overage_rate }}</td></tr>
        @endforeach
    </table>
</div>
@endsection