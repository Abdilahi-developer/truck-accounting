@extends('layouts.guest')
@section('title')Reset password @endsection

@section('content')
<form method="POST" action="{{ route('password.update') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <h2 class="text-lg font-semibold">Reset password</h2>

    @if ($errors->any())
        <div class="rounded-lg bg-danger-bg text-danger text-sm p-3 border border-danger/30">
            {{ $errors->first() }}
        </div>
    @endif

    <div>
        <label class="label" for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $email ?? '') }}" class="input" required>
    </div>
    <div>
        <label class="label" for="password">New password</label>
        <input id="password" type="password" name="password" class="input" required minlength="8" autofocus autocomplete="new-password">
    </div>
    <div>
        <label class="label" for="password_confirmation">Confirm new password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" class="input" required autocomplete="new-password">
    </div>
    <button type="submit" class="btn-primary w-full">Reset password</button>
</form>
@endsection
