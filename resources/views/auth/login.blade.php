@extends('layouts.guest')
@section('title')Log in @endsection

@section('content')
<form method="POST" action="{{ route('login') }}" class="space-y-4">
    @csrf
    <h2 class="text-lg font-semibold">Welcome back</h2>
    <p class="text-sm text-ink-muted -mt-2">Sign in to your dispatch account</p>

    @if ($errors->any())
        <div class="rounded-lg bg-danger-bg text-danger text-sm p-3 border border-danger/30">
            {{ $errors->first() }}
        </div>
    @endif

    <div>
        <label class="label" for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" class="input @error('email') input-error @enderror" required autofocus autocomplete="email">
    </div>
    <div>
        <label class="label" for="password">Password</label>
        <input id="password" type="password" name="password" class="input @error('password') input-error @enderror" required autocomplete="current-password">
    </div>
    <label class="flex items-center gap-2 text-sm text-ink-muted">
        <input type="checkbox" name="remember" class="rounded border-border"> Remember me
    </label>
    <button type="submit" class="btn-primary w-full">Log in</button>
    <div class="flex items-center justify-between text-xs">
        <a href="{{ route('password.request') }}" class="text-brand-700 dark:text-brand-300 hover:underline">Forgot password?</a>
        <a href="{{ route('register') }}" class="text-ink-muted hover:underline">Create account</a>
    </div>
</form>
@endsection
