@extends('layouts.panel')
@section('content')
<div class="card">
    <h2>My Customers</h2>
    <a href="{{ route('merchant.subscriptions.create') }}"><button type="button" style="margin-bottom:12px;">Assign Plan to Customer</button></a>
    <table>
        <tr><th>Name</th><th>Email</th><th>Active Plan</th></tr>
        @foreach($customers as $c)
        <tr>
            <td>{{ $c->name }}</td>
            <td>{{ $c->email }}</td>
            <td>{{ $c->activeSubscription->plan->name ?? '— none —' }}</td>
            <td><a href="{{ route('merchant.invoice.generate', $c) }}"><button type="button">Generate Invoice</button></a></td>
        </tr>
        @endforeach
    </table>
</div>
@endsection