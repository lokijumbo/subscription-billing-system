@extends('layouts.panel')
@section('content')
<div class="card">
    <h2>Invoice — {{ $customer->name }}</h2>
    @if($invoice)
        <p><strong>Period:</strong> {{ $invoice->billing_period_start }} to {{ $invoice->billing_period_end }}</p>
        <p><strong>Status:</strong> {{ $invoice->status }}</p>
        <table>
            <tr><th>Base Amount</th><td>₹{{ number_format($invoice->base_amount, 2) }}</td></tr>
            <tr><th>Overage Amount</th><td>₹{{ number_format($invoice->overage_amount, 2) }}</td></tr>
            <tr><th><strong>Total</strong></th><td><strong>₹{{ number_format($invoice->total_amount, 2) }}</strong></td></tr>
        </table>
        <h3 style="margin-top:16px;">Line Items</h3>
        <table>
            <tr><th>Type</th><th>Description</th><th>Amount</th></tr>
            @foreach($invoice->lineItems as $item)
            <tr>
                <td>{{ $item->type }}</td>
                <td>{{ $item->description }}</td>
                <td>₹{{ number_format($item->amount, 2) }}</td>
            </tr>
            @endforeach
        </table>
    @else
        <p>No invoice generated — check subscription/usage data exists for this period.</p>
    @endif
    <a href="{{ route('merchant.customers') }}" style="display:inline-block; margin-top:16px;">← Back to Customers</a>
</div>
@endsection