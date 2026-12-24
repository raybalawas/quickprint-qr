@extends('layouts.app', ['title' => 'Print Dashboard - QuickPrint QR'])

@section('content')
<main class="mx-auto max-w-7xl p-4 md:p-8" x-data="printDashboard()">
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-indigo-600">Live print dashboard</p>
            <h1 class="text-3xl font-bold">{{ $shop->shop_name }}</h1>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="rounded-lg border px-4 py-2">Sign out</button>
        </form>
    </header>

    <section class="mt-8 grid gap-6 lg:grid-cols-[360px_1fr]">
        <article class="rounded-2xl bg-white p-6 shadow">
            <h2 class="text-xl font-bold">Customer QR code</h2>
            <p class="mt-2 text-sm text-slate-600">Customers scan this code to send a document.</p>
            <img src="{{ route('dashboard.qr') }}" alt="QuickPrint QR code" class="mx-auto mt-5 w-full max-w-[300px]">
            <a href="{{ route('dashboard.qr') }}" class="mt-5 block rounded-lg bg-indigo-600 p-3 text-center font-semibold text-white">
                Download QR
            </a>
            <p class="mt-4 break-all rounded-lg bg-slate-100 p-3 text-xs">{{ $scanUrl }}</p>
        </article>

        <article class="rounded-2xl bg-white p-6 shadow">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-bold">Incoming print queue</h2>
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">Live</span>
            </div>
            <p x-show="jobs.length === 0" class="mt-8 rounded-xl bg-slate-50 p-8 text-center text-slate-500">
                Waiting for a customer document...
            </p>
            <div class="mt-5 space-y-3">
                <template x-for="job in jobs" :key="job.token">
                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border p-4">
                        <div>
                            <p class="font-semibold" x-text="job.document_type === 'pdf' ? 'PDF document' : 'Formatted image'"></p>
                            <p class="text-xs text-slate-500" x-text="job.received_at"></p>
                        </div>
                        <div class="flex gap-2">
                            <button @click="dismiss(job)" class="rounded-lg border px-4 py-2">Dismiss</button>
                            <button @click="printJob(job)" class="rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white">
                                Print
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </article>
    </section>
</main>
@endsection

@push('scripts')
<script>
window.printDashboard = function () {
    return {
        jobs: [],
        init() {
            window.Echo.private('shop.{{ $shop->shop_uuid }}')
                .listen('.DocumentReceived', (event) => {
                    this.jobs.unshift(event);
                });
        },
        printJob(job) {
            const url = @json(url('/dashboard/prints')) + '/' + job.token + '/' + job.log_id + '/print';
            window.open(url, '_blank', 'noopener');
            this.jobs = this.jobs.filter((item) => item.token !== job.token);
        },
        async dismiss(job) {
            const url = @json(url('/api/prints')) + '/' + job.token + '/' + job.log_id + '/dismiss';
            await window.axios.post(url);
            this.jobs = this.jobs.filter((item) => item.token !== job.token);
        },
    };
};
</script>
@endpush
