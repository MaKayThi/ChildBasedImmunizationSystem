@extends('layouts.public')

@section('title', 'Notifications')

@section('content')
<div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
    <header class="flex flex-col gap-5 rounded-3xl border border-sky-100 bg-gradient-to-br from-sky-50 via-white to-blue-50 p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-7">
        <div class="flex items-start gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white text-sky-700 shadow-sm ring-1 ring-sky-100">
                <x-icon name="bell" class="h-6 w-6" />
            </span>
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-sky-700">Parent Portal</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Notifications</h1>
                <p class="mt-1 text-sm text-slate-600">Updates about vaccination sessions and your children's care.</p>
            </div>
        </div>
        <span class="inline-flex w-fit items-center rounded-full border border-sky-100 bg-white px-3 py-1.5 text-sm font-semibold text-slate-700">
            {{ $notifications->total() }} {{ \Illuminate\Support\Str::plural('notification', $notifications->total()) }}
        </span>
    </header>

    @if ($notifications->isEmpty())
        <section class="rounded-3xl border border-slate-200 bg-white px-6 py-12 text-center shadow-sm sm:py-16">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-50 text-sky-700">
                <x-icon name="bell" class="h-7 w-7" />
            </span>
            <h2 class="mt-4 text-lg font-bold text-slate-900">All caught up</h2>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">
                There are no notifications yet. We'll show updates here when a vaccination session is scheduled for your verified ward.
            </p>
            <a href="{{ route('parent.vaccination-sessions.index') }}" class="mt-5 inline-flex items-center rounded-full bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-800">
                View vaccination sessions
            </a>
        </section>
    @else
        <section class="space-y-3" aria-label="Your notifications">
            @foreach ($notifications as $notification)
                <article id="notification-{{ $notification->notification_id }}" class="flex gap-4 rounded-2xl border p-4 shadow-sm transition sm:gap-5 sm:p-5 {{ $notification->read_at ? 'border-slate-200 bg-white' : 'border-sky-200 bg-sky-50/30' }}">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                        <x-icon name="mail" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-sm font-bold leading-6 text-slate-900">
                                    {{ $notification->title_snapshot ?: 'Vaccination update' }}
                                </h2>
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $notification->read_at ? 'bg-slate-100 text-slate-500' : 'bg-sky-100 text-sky-700' }}">
                                    {{ $notification->read_at ? 'Read' : 'New' }}
                                </span>
                            </div>
                            <time datetime="{{ $notification->sent_at?->toIso8601String() }}" class="shrink-0 text-xs font-medium text-slate-500">
                                {{ $notification->sent_at?->format('d M Y, g:i A') }}
                            </time>
                        </div>
                        <p class="mt-1 text-sm leading-6 text-slate-600">{{ $notification->message_snapshot }}</p>
                        <div class="mt-4 flex flex-wrap items-center gap-3">
                            @if ($notification->session_id)
                                <a
                                    href="{{ route('parent.vaccination-sessions.index') }}#session-{{ $notification->session_id }}"
                                    class="inline-flex items-center rounded-full border border-sky-200 bg-white px-3.5 py-2 text-xs font-semibold text-sky-700 transition hover:bg-sky-50"
                                >
                                    View session
                                </a>
                            @endif

                            @if (! $notification->read_at)
                                <form method="POST" action="{{ route('parent.notifications.read', ['notification' => $notification]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="inline-flex items-center rounded-full bg-sky-700 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-sky-800 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2"
                                    >
                                        Mark as read
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </section>

        @if ($notifications->hasPages())
            <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm sm:px-5">
                {{ $notifications->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
