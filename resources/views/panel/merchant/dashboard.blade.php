@extends('layouts.panel')
@section('content')
<div class="card">
    <h2>{{ $merchant->company_name }} — Dashboard</h2>
    <p><strong>Active plan:</strong> {{ $data['active_plan_summary']['name'] ?? '—' }}</p>
    <p><strong>Usage this cycle:</strong> {{ number_format($data['current_cycle_usage']['used']) }} / {{ number_format($data['current_cycle_usage']['allowance']) }}</p>
    <p><strong>Projected overage revenue:</strong> ₹{{ number_format($data['projected_overage_revenue'], 2) }}</p>
</div>
<div class="card">
    <h2>Top Customers</h2>
    <table>
        <tr><th>Customer</th><th>Usage</th><th>% Allowance</th></tr>
        @forelse($data['top_customers'] as $c)
        <tr><td>{{ $c['customer_name'] }}</td><td>{{ number_format($c['usage']) }}</td><td>{{ $c['percent_of_allowance'] }}%</td></tr>
        @empty
        <tr><td colspan="3">No usage yet.</td></tr>
        @endforelse
    </table>
</div>
@endsection