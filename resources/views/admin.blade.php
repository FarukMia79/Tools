@extends('layout')
@section('content')
<h1 class="text-2xl font-bold mb-4">অ্যাডমিন ড্যাশবোর্ড</h1>
<p class="mb-6">অপেক্ষমাণ অর্ডার: <strong>{{ $pending }}</strong>। মোট বিক্রি: <strong>৳{{ $sales }}</strong></p>

<h2 class="text-xl font-bold mb-2">অর্ডার</h2>
@foreach($orders as $o)
    <form method="post" action="/admin/orders/{{ $o->id }}" class="bg-white border border-slate-200 rounded-xl p-4 mb-3 space-y-2">
        @csrf
        <p><strong>{{ $o->product->name }}</strong>, ৳{{ $o->amount }}, {{ $o->user->email }}<br>{{ $o->method }} {{ $o->trx_id }} ({{ $o->status }})</p>
        <textarea name="access_note" placeholder="ইনভাইট লিংক বা অ্যাক্সেসের নির্দেশনা">{{ $o->access_note }}</textarea>
        <button name="status" value="approved">অনুমোদন</button>
        <button name="status" value="rejected">বাতিল</button>
    </form>
@endforeach
{{ $orders->links() }}

<h2 class="text-xl font-bold mt-8 mb-2">প্রোডাক্ট</h2>
@foreach($products->push(new \App\Models\Product(['days' => 30, 'active' => true])) as $p)
    <form method="post" action="/admin/products/{{ $p->id }}" class="grid gap-2 md:grid-cols-6 items-center mb-3">
        @csrf
        <input name="name" value="{{ $p->name }}" placeholder="নতুন প্রোডাক্টের নাম" required>
        <input name="description" value="{{ $p->description }}" placeholder="বিবরণ" class="md:col-span-2">
        <input type="number" name="price" value="{{ $p->price }}" placeholder="দাম" required>
        <input type="number" name="days" value="{{ $p->days }}" placeholder="দিন" required>
        <div class="flex gap-2 items-center">
            <label><input type="checkbox" name="active" value="1" @checked($p->active)> চালু</label>
            <button>সেভ</button>
        </div>
    </form>
@endforeach
@endsection
