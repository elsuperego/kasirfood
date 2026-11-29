<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class KitchenController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::with('items')
            ->whereIn('status', ['paid', 'preparing', 'ready'])
            ->orderByRaw("CAST(SUBSTRING_INDEX(order_number, '-', -1) AS UNSIGNED) ASC")
            ->get();

        $stats = [
            'active' => $orders->count(),
            'preparing' => $orders->where('status', 'preparing')->count(),
            'ready' => $orders->where('status', 'ready')->count(),
        ];

        if ($request->boolean('partial')) {
            return response()->view('admin.kitchen._list', compact('orders', 'stats'));
        }

        return view('admin.kitchen.index', compact('orders', 'stats'));
    }

    public function standalone(Request $request)
    {
        $orders = Order::with('items')
            ->whereIn('status', ['paid', 'preparing', 'ready'])
            ->orderByRaw("CAST(SUBSTRING_INDEX(order_number, '-', -1) AS UNSIGNED) ASC")
            ->get();

        $stats = [
            'active' => $orders->count(),
            'preparing' => $orders->where('status', 'preparing')->count(),
            'ready' => $orders->where('status', 'ready')->count(),
            'done' => Order::where('status', 'done')->count(),
        ];

        if ($request->boolean('partial')) {
            return response()->view('kitchen._list', compact('orders', 'stats'));
        }

        return view('kitchen.index', compact('orders', 'stats'));
    }

    public function history()
    {
        $orders = Order::with('items')
            ->whereIn('status', ['done', 'cancelled'])
            ->latest('updated_at')
            ->paginate(24);

        $stats = [
            'done' => Order::where('status', 'done')->count(),
            'cancelled' => Order::where('status', 'cancelled')->count(),
        ];

        return view('kitchen.history', compact('orders', 'stats'));
    }

    public function updateStatus(Order $order, Request $request)
    {
        $status = (string) $request->input('status', '');
        $allowed = ['preparing', 'ready', 'done', 'cancelled'];

        if (! in_array($status, $allowed, true)) {
            return response()->json(['message' => 'Status tidak valid.'], 422);
        }

        // Alur: paid -> preparing -> ready -> done
        $current = $order->status;

        $transitions = [
            'paid' => ['preparing', 'cancelled'],
            'preparing' => ['ready', 'cancelled'],
            'ready' => ['done', 'cancelled'],
        ];

        if (! isset($transitions[$current]) || ! in_array($status, $transitions[$current], true)) {
            return response()->json(['message' => 'Transisi status tidak valid.'], 422);
        }

        $order->update(['status' => $status]);

        // Bebaskan plang / meja saat done
        if ($status === 'done') {
            $order->update(['plaque_number' => null, 'table_no' => null]);
        }

        return response()->json(['status' => $order->status]);
    }
}
