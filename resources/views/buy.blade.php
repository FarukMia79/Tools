@extends('layout')
@section('content')
<form method="post" class="max-w-sm mx-auto space-y-3">
    @csrf
    <h1 class="text-2xl font-bold">{{ $product->name }}: ৳{{ $product->price }}</h1>
    <p>এই নম্বরে Send Money করে Transaction ID দিন: <strong>01XXXXXXXXX</strong></p>
    <select name="method"><option>bKash</option><option>Nagad</option></select>
    <input name="trx_id" placeholder="Transaction ID" value="{{ old('trx_id') }}" required>
    <button>অর্ডার জমা দিন</button>
</form>
@endsection
