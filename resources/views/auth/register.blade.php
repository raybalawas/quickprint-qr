@extends('layouts.app', ['title' => 'Register - QuickPrint QR'])

@section('content')
<main class="flex min-h-screen items-center justify-center p-4">
    <section class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl">
        <h1 class="text-3xl font-bold text-indigo-700">Register your shop</h1>
        <p class="mt-2 text-slate-600">Create your QuickPrint QR account.</p>

        @if ($errors->any())
            <div class="mt-5 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
            @csrf
            <label class="block">
                <span class="text-sm font-medium">Owner name</span>
                <input name="name" value="{{ old('name') }}" required class="mt-1 w-full rounded-lg border p-3">
            </label>
            <label class="block">
                <span class="text-sm font-medium">Shop name</span>
                <input name="shop_name" value="{{ old('shop_name') }}" required class="mt-1 w-full rounded-lg border p-3">
            </label>
            <label class="block">
                <span class="text-sm font-medium">Email</span>
                <input name="email" type="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-lg border p-3">
            </label>
            <label class="block">
                <span class="text-sm font-medium">Password</span>
                <input name="password" type="password" required class="mt-1 w-full rounded-lg border p-3">
            </label>
            <label class="block">
                <span class="text-sm font-medium">Confirm password</span>
                <input name="password_confirmation" type="password" required class="mt-1 w-full rounded-lg border p-3">
            </label>
            <button class="w-full rounded-lg bg-indigo-600 p-3 font-semibold text-white hover:bg-indigo-700">
                Create account
            </button>
        </form>
    </section>
</main>
@endsection
