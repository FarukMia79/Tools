<?php

namespace App\Http\Controllers;

use App\Models\{Order, Product};
use Illuminate\Http\Request;

class AdminController extends Controller
{
    private function guard(): void
    {
        abort_unless(auth()->user()?->is_admin, 403);
    }

    public function index()
    {
        $this->guard();
        return view('admin', [
            'orders' => Order::with('user', 'product')->latest()->paginate(20),
            'products' => Product::all(),
            'pending' => Order::where('status', 'pending')->count(),
            'sales' => Order::where('status', 'approved')->sum('amount'),
        ]);
    }

    public function updateOrder(Request $r, Order $order)
    {
        $this->guard();
        $order->update($r->validate([
            'status' => 'required|in:approved,rejected',
            'access_note' => 'nullable|required_if:status,approved|max:1000',
        ]));
        return back()->with('ok', 'অর্ডার আপডেট হয়েছে।');
    }

    public function saveProduct(Request $r, ?Product $product = null)
    {
        $this->guard();
        $data = $r->validate([
            'name' => 'required|max:80',
            'description' => 'nullable|max:200',
            'price' => 'required|integer|min:1',
            'days' => 'required|integer|min:1',
        ]);
        $data['active'] = $r->boolean('active');
        $product ? $product->update($data) : Product::create($data);
        return back()->with('ok', 'প্রোডাক্ট সেভ হয়েছে।');
    }
}
