@extends('layouts.panel')
@section('content')
<div class="card">
    <h2>Browse Plans</h2>
    <table>
        <tr><th>Merchant</th><th>Plan</th><th>Price</th><th>Allowance</th><th>Overage Rate</th><th></th></tr>
        @foreach($plans as $p)
        <tr>
            <td>{{ $p->merchant->company_name }}</td>
            <td>{{ $p->name }}</td>
            <td>₹{{ $p->base_price }}/{{ $p->billing_cycle }}</td>
            <td>{{ number_format($p->included_units) }}</td>
            <td>₹{{ $p->overage_rate }}</td>
            <td>
                <form method="POST" action="{{ route('plans.subscribe', $p) }}" style="margin:0;">
                    @csrf
                    <button type="submit">Subscribe</button>
                </form>
            </td>
        </tr>
        @endforeach
    </table>
</div>
<div class="card">
    <h2>My Active Subscriptions</h2>
    <table>
        <tr><th>Plan</th><th>Merchant</th><th>Started</th></tr>
        @forelse($myActiveSubs as $sub)
        <tr><td>{{ $sub->plan->name }}</td><td>{{ $sub->merchant->company_name }}</td><td>{{ $sub->started_at }}</td></tr>
        @empty
        <tr><td colspan="3">No active subscriptions.</td></tr>
        @endforelse
    </table>
</div>
@endsection