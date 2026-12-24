@extends('layouts.app', ['title' => 'Login - QuickPrint QR'])

@section('content')
<main class="flex min-h-screen items-center justify-center p-4">
    <section class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl">
        <h1 class="text-3xl font-bold text-indigo-700">QuickPrint QR</h1>
        <p class="mt-2 text-slate-600">Sign in to your shop or admin account.</p>

        @if ($errors->any())
            <div class="mt-5 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
            @csrf
            <label class="block">
                <span class="text-sm font-medium">Email</span>
                <input name="email" type="email" value="{{ old('email') }}" required
                       class="mt-1 w-full rounded-lg border border-slate-300 p-3">
            </label>
            <label class="block">
                <span class="text-sm font-medium">Password</span>
                <input name="password" type="password" required
                       class="mt-1 w-full rounded-lg border border-slate-300 p-3">
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input name="remember" type="checkbox" value="1">
                Remember me
            </label>
            <button class="w-full rounded-lg bg-indigo-600 p-3 font-semibold text-white hover:bg-indigo-700">
                Sign in
            </button>
        </form>

        <p class="mt-6 text-center text-sm">
            New print shop?
            <a href="{{ route('register') }}" class="font-semibold text-indigo-600">Register</a>
        </p>
    </section>
</main>
@endsection
