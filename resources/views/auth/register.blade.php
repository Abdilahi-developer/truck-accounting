@extends('layouts.guest')
@section('title')Create account @endsection

@section('content')
<form method="POST" action="{{ route('register') }}" class="space-y-4">
    @csrf
    <h2 class="text-lg font-semibold">Create your account</h2>
    <p class="text-sm text-ink-muted -mt-2">First account created becomes the Owner</p>

    @if ($errors->any())
        <div class="rounded-lg bg-danger-bg text-danger text-sm p-3 border border-danger/30">
            {{ $errors->first() }}
        </div>
    @endif

    <div>
        <label class="label" for="name">Name</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" class="input" required autofocus autocomplete="name">
    </div>
    <div>
        <label class="label" for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" class="input" required autocomplete="email">
    </div>
    <div>
        <label class="label" for="password">Password</label>
        <input id="password" type="password" name="password" class="input" required autocomplete="new-password" minlength="8">
        <p class="hint">At least 8 characters</p>
    </div>
    <div>
        <label class="label" for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" class="input" required autocomplete="new-password">
    </div>
    <button type="submit" class="btn-primary w-full">Create account</button>
    <div class="text-center text-xs">
        <a href="{{ route('login') }}" class="text-ink-muted hover:underline">Already have an account? Log in</a>
    </div>
</form>
@endsection
