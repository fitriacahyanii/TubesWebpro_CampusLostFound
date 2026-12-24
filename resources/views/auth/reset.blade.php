@extends('layouts.app')
@section('title', 'Reset Password')
@section('content')
<x-page-title title="Reset Password" subtitle="Buat password baru" />
<form method="POST" action="{{ route('password.update') }}" class="panel mx-auto max-w-md space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <x-field label="Email" name="email" type="email" :value="$email" />
    <x-field label="Password baru" name="password" type="password" />
    <x-field label="Ulangi password" name="password_confirmation" type="password" />
    <button class="btn-primary w-full">Simpan password</button>
</form>
@endsection
