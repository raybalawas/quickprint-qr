@extends('layouts.app', ['title' => 'Super Admin - QuickPrint QR'])

@section('content')
<main class="mx-auto max-w-6xl p-4 md:p-8">
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-indigo-600">Super Admin</p>
            <h1 class="text-3xl font-bold">Shop management</h1>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="rounded-lg border px-4 py-2">Sign out</button>
        </form>
    </header>

    @if (session('status'))
        <div class="mt-5 rounded-lg bg-emerald-50 p-3 text-emerald-800">{{ session('status') }}</div>
    @endif

    <section class="mt-8 overflow-hidden rounded-xl bg-white shadow">
        <table class="w-full text-left">
            <thead class="bg-slate-50 text-sm uppercase text-slate-500">
                <tr>
                    <th class="p-4">Shop</th>
                    <th class="p-4">Status</th>
                    <th class="p-4">Received</th>
                    <th class="p-4">Printed</th>
                    <th class="p-4">Total</th>
                    <th class="p-4">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($shops as $shop)
                    <tr class="border-t">
                        <td class="p-4">
                            <div class="font-semibold">{{ $shop->shop_name }}</div>
                            <div class="text-sm text-slate-500">{{ $shop->email }}</div>
                        </td>
                        <td class="p-4">
                            <span class="{{ $shop->is_active ? 'text-emerald-700' : 'text-red-700' }}">
                                {{ $shop->is_active ? 'Active' : 'Suspended' }}
                            </span>
                        </td>
                        <td class="p-4">{{ $shop->received_jobs }}</td>
                        <td class="p-4">{{ $shop->printed_jobs }}</td>
                        <td class="p-4">{{ $shop->total_jobs }}</td>
                        <td class="p-4">
                            <form method="POST" action="{{ route('admin.shops.toggle', $shop) }}">
                                @csrf
                                <button class="rounded-lg border px-3 py-2 text-sm">
                                    {{ $shop->is_active ? 'Suspend' : 'Activate' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <div class="mt-6">{{ $shops->links() }}</div>
</main>
@endsection
