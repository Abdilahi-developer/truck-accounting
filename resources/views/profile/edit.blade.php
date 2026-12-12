@extends('layouts.app')
@section('content')
<div class="space-y-4 max-w-2xl mx-auto">
    <h1 class="text-xl font-semibold tracking-tight">Profile</h1>
    <form method="POST" action="{{ route('profile.update') }}" class="surface-card p-5 space-y-3">
        @csrf @method('PATCH')
        <div><label class="label">Name</label><input name="name" value="{{ $user->name }}" class="input"></div>
        <div><label class="label">Email</label><input name="email" value="{{ $user->email }}" class="input"></div>
        <div class="flex justify-end"><button class="btn-primary btn-sm">Save</button></div>
    </form>
</div>
@endsection
