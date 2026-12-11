@extends('layout')
@section('content')
<h1 class="text-2xl font-bold mb-4">আমার অর্ডার</h1>
@forelse($orders as $o)
    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-3">
        <strong>{{ $o->product->name }}</strong>, ৳{{ $o->amount }}
        <p>অবস্থা: {{ ['pending' => 'যাচাই চলছে', 'approved' => 'অনুমোদিত', 'rejected' => 'বাতিল'][$o->status] }}</p>
        @if($o->status === 'approved')
            <p class="mt-2 p-3 bg-emerald-50 rounded-lg whitespace-pre-line">{{ $o->access_note }}</p>
        @endif
    </div>
@empty
    <p>কোনো অর্ডার নেই। <a class="underline" href="/">প্যাকেজ দেখুন</a></p>
@endforelse
@endsection
