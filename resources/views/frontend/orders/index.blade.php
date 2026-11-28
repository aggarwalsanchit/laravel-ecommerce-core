@extends('frontend.layouts.app')

@section('title', 'My Orders')

@section('content')
    <h1 class="text-2xl font-bold mb-6">My Orders</h1>

    @if($orders->isEmpty())
        <p class="text-gray-500">You haven't placed any orders yet.</p>
    @else
        <div class="space-y-4">
            @foreach($orders as $order)
                <div class="bg-white border rounded-lg p-4 flex items-center justify-between">
                    <div>
                        <p class="font-medium">Order #{{ $order->id }}</p>
                        <p class="text-sm text-gray-500">{{ $order->created_at->format('d M Y, h:i A') }}</p>
                        <p class="text-sm">Status: <span class="font-medium">{{ ucfirst($order->status) }}</span></p>
                    </div>
                    <div class="text-right">
                        <p class="font-bold">₹{{ number_format($order->total, 2) }}</p>
                        <a href="{{ route('frontend.orders.show', $order) }}"
                           class="text-sm text-blue-600 hover:underline">View →</a>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
@endsection