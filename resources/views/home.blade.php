@extends('layout')

@section('hero')
<section class="hero">
    <div class="wrap">
        <h1>প্রিমিয়াম টুলের সাবস্ক্রিপশন, সহজ পেমেন্টে</h1>
        <p>প্যাকেজ বাছুন, bKash বা Nagad-এ টাকা পাঠান, যাচাই শেষে আপনার অ্যাকাউন্টেই অ্যাক্সেস পান।</p>
        <a href="#packages" class="btn sun">প্যাকেজ দেখুন</a>
    </div>
</section>
@endsection

@section('content')
<div class="steps">
    <div><strong>১. প্যাকেজ বাছুন</strong><p>অ্যাকাউন্ট খুলে পছন্দের টুল নিন।</p></div>
    <div><strong>২. টাকা পাঠান</strong><p>bKash বা Nagad-এর Transaction ID জমা দিন।</p></div>
    <div><strong>৩. অ্যাক্সেস নিন</strong><p>অনুমোদনের পর "আমার অর্ডার" পেজে দেখুন।</p></div>
</div>

<h2 id="packages" class="text-2xl font-bold mt-12">আমাদের প্যাকেজ</h2>
<div class="shop">
    @forelse($products as $p)
        <article class="pass">
            <div class="pass-head">{{ $p->name }}</div>
            <div class="pass-body">
                <p>{{ $p->description }}</p>
                <p class="mt-2 text-sm text-slate-500">মেয়াদ {{ $p->days }} দিন</p>
            </div>
            <div class="pass-foot">
                <strong class="text-2xl">৳{{ $p->price }}</strong>
                <a class="btn" href="/buy/{{ $p->id }}">কিনুন</a>
            </div>
        </article>
    @empty
        <p>এখনও কোনো প্যাকেজ নেই। অ্যাডমিন পেজ থেকে প্রোডাক্ট যোগ করুন।</p>
    @endforelse
</div>
@endsection
