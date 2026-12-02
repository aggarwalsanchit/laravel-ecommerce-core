@extends('frontend.layouts.app')

@section('title', 'My Orders')

@section('content')
@include('frontend.account.navigation')

    <h1 class="text-2xl font-bold mb-6">My Orders</h1>
    @if(session('success'))<p class="text-green-700">{{ session('success') }}</p>@endif
    @if(!auth('web')->user()->email_verified_at)<p>Verify your email in Profile to recover eligible previous guest orders.</p>@endif

    @if($orders->isEmpty())
        <p class="text-gray-500">You haven't placed any orders yet.</p>
    @else
        <div class="space-y-4">
            @foreach($orders as $order)
                <div class="bg-white border rounded-lg p-4 flex items-center justify-between">
                    <div>
                        <p class="font-medium">{{ $order->order_number }}</p>
                        <p class="text-sm text-gray-500">{{ $order->created_at->format('d M Y, h:i A') }}</p>
                        <p class="text-sm">Status: <span class="font-medium">{{ ucfirst(str_replace('_',' ',$order->status)) }}</span></p>
                    </div>
                    <div class="text-right">
                        <p class="font-bold">{{ $order->currency }} {{ number_format($order->grand_total, 2) }}</p>
                        <a href="{{ route('frontend.orders.show', $order) }}"
                           class="text-sm text-blue-600 hover:underline">View / Track / Pay →</a>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
@endsection