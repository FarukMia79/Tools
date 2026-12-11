@extends('layout')
@section('content')
<form method="post" class="max-w-sm mx-auto space-y-3">
    @csrf
    <h1 class="text-2xl font-bold">{{ $mode === 'login' ? 'লগইন' : 'রেজিস্ট্রেশন' }}</h1>
    @if($mode === 'register')<input name="name" placeholder="নাম" value="{{ old('name') }}" required>@endif
    <input type="email" name="email" placeholder="ইমেইল" value="{{ old('email') }}" required>
    <input type="password" name="password" placeholder="পাসওয়ার্ড" required>
    @if($mode === 'register')<input type="password" name="password_confirmation" placeholder="পাসওয়ার্ড আবার লিখুন" required>@endif
    <button>{{ $mode === 'login' ? 'লগইন করুন' : 'অ্যাকাউন্ট খুলুন' }}</button>
</form>
@endsection
