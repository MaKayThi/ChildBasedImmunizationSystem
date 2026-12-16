@extends('layouts.public')

@section('title', 'Notifications')

@section('content')
<div class="space-y-6">
    <header>
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-sky-700">Parent Portal</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Notifications</h1>
        <p class="mt-1 text-sm text-slate-500">Messages sent about your children's vaccination care.</p>
    </header>

    <section class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @forelse ($notifications as $notification)
            <article class="flex gap-4 px-5 py-5 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sky-50 text-sky-700"><x-icon name="mail" class="h-5 w-5" /></span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 class="text-sm font-bold text-slate-900">{{ $notification->title_snapshot ?: 'Vaccination update' }}</h2>
                        <time class="text-xs text-slate-400">{{ $notification->sent_at?->format('d M Y, g:i A') }}</time>
                    </div>
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $notification->message_snapshot }}</p>
                </div>
            </article>
        @empty
            <div class="px-6 py-12 text-center text-sm text-slate-500">No sent notifications yet.</div>
        @endforelse
        @if ($notifications->hasPages())
            <div class="px-5 py-4 sm:px-6">{{ $notifications->links() }}</div>
        @endif
    </section>
</div>
@endsection
