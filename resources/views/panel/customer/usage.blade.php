@extends('layouts.panel')
@section('content')
<div class="card">
    <h2>Submit Usage Event</h2>
    <form method="POST" action="{{ route('plans.usage.submit') }}">
        @csrf
        <label>Subscription (Merchant — Plan)</label>
        <select name="customer_id" required>
            @foreach($customers as $c)
                <option value="{{ $c->id }}">
                    {{ $c->merchant->company_name }} — {{ $c->activeSubscription->plan->name ?? 'no active plan' }}
                </option>
            @endforeach
        </select>
        <label>Units</label>
        <input type="number" name="units" min="1" required>
        <button type="submit">Submit Usage</button>
    </form>
</div>

<div class="card">
    <h2>My Subscriptions</h2>
    <table>
        <tr><th>Merchant</th><th>Plan</th><th>Allowance</th><th>Overage Rate</th></tr>
        @forelse($customers as $c)
        <tr>
            <td>{{ $c->merchant->company_name }}</td>
            <td>{{ $c->activeSubscription->plan->name ?? '— none —' }}</td>
            <td>{{ $c->activeSubscription ? number_format($c->activeSubscription->plan->included_units) : '—' }}</td>
            <td>{{ $c->activeSubscription ? '₹'.$c->activeSubscription->plan->overage_rate : '—' }}</td>
        </tr>
        @empty
        <tr><td colspan="4">No subscriptions yet — subscribe to a plan first.</td></tr>
        @endforelse
    </table>
</div>
@endsection