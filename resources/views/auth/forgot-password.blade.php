@extends('layouts.guest')
@section('title')Forgot password @endsection

@section('content')
<form method="POST" action="{{ route('password.email') }}" class="space-y-4">
    @csrf
    <h2 class="text-lg font-semibold">Forgot password</h2>
    <p class="text-sm text-ink-muted -mt-2">We'll email you a password reset link</p>

    @if (session('status'))
        <div class="rounded-lg bg-ok-bg text-ok text-sm p-3 border border-ok/30">{{ session('status') }}</div>
    @endif

    @error('email')
        <div class="rounded-lg bg-danger-bg text-danger text-sm p-3 border border-danger/30">{{ $message }}</div>
    @enderror

    <div>
        <label class="label" for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" class="input" required autofocus>
    </div>
    <button type="submit" class="btn-primary w-full">Send reset link</button>
    <div class="text-center text-xs">
        <a href="{{ route('login') }}" class="text-ink-muted hover:underline">Back to log in</a>
    </div>
</form>
@endsection
