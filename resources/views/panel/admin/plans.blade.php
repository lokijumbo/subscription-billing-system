@extends('layouts.panel')
@section('content')
<div class="card">
    <h2>All Plans (Across All Merchants)</h2>
    <table>
        <tr><th>Merchant</th><th>Plan</th><th>Price</th><th>Cycle</th><th>Allowance</th><th>Overage Rate</th><th>Active</th></tr>
        @foreach($plans as $p)
        <tr>
            <td>{{ $p->merchant->company_name }}</td>
            <td>{{ $p->name }}</td>
            <td>₹{{ $p->base_price }}</td>
            <td>{{ $p->billing_cycle }}</td>
            <td>{{ number_format($p->included_units) }}</td>
            <td>₹{{ $p->overage_rate }}</td>
            <td>{{ $p->active ? 'Yes' : 'No' }}</td>
        </tr>
        @endforeach
    </table>
</div>
@endsection