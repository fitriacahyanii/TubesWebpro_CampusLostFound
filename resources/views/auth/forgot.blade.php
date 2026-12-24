@extends('layouts.app')
@section('title', 'Lupa Password')
@section('content')
<x-page-title title="Lupa Password" subtitle="Kami kirim tautan reset ke email kamu" />
<form method="POST" action="{{ route('password.email') }}" class="panel mx-auto max-w-md space-y-4">
    @csrf
    <x-field label="Email" name="email" type="email" />
    <button class="btn-primary w-full">Kirim tautan</button>
</form>
@endsection
