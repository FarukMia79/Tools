<?php

namespace App\Http\Controllers;

use App\Models\{Order, Product, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShopController extends Controller
{
    public function home()
    {
        return view('home', ['products' => Product::where('active', true)->get()]);
    }

    public function register(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|max:80',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:8|confirmed',
        ]);
        Auth::login(User::create($data));
        $r->session()->regenerate();
        return redirect()->intended('/');
    }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required']);
        if (! Auth::attempt($data)) {
            return back()->withErrors(['email' => 'ইমেইল বা পাসওয়ার্ড ভুল।']);
        }
        $r->session()->regenerate();
        return redirect()->intended('/');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect('/');
    }

    public function buy(Product $product)
    {
        abort_unless($product->active, 404);
        return view('buy', compact('product'));
    }

    public function order(Request $r, Product $product)
    {
        abort_unless($product->active, 404);
        $data = $r->validate([
            'method' => 'required|in:bKash,Nagad',
            'trx_id' => 'required|alpha_num|max:30|unique:orders',
        ]);
        Order::create($data + [
            'user_id' => $r->user()->id,
            'product_id' => $product->id,
            'amount' => $product->price,
        ]);
        return redirect('/orders')->with('ok', 'অর্ডার জমা হয়েছে। পেমেন্ট যাচাইয়ের পর অ্যাক্সেস পাবেন।');
    }

    public function orders(Request $r)
    {
        $orders = Order::with('product')->where('user_id', $r->user()->id)->latest()->get();
        return view('orders', compact('orders'));
    }
}
