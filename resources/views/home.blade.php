
@extends('layouts.public')

@section('title', 'Home')

@section('content')




{{-- Hero --}}
<section class="relative isolate overflow-hidden bg-gradient-to-br from-[#e5f3ff] via-[#f2fbfd] to-[#ddf7ef]">
    <div class="pointer-events-none absolute -right-36 -top-40 h-[28rem] w-[28rem] rounded-full bg-white/40 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-48 left-1/3 h-[26rem] w-[26rem] rounded-full bg-cyan-100/40 blur-3xl"></div>

    <div class="relative mx-auto grid w-full max-w-6xl items-center gap-8 px-5 py-12 sm:px-8 md:grid-cols-2 md:gap-6 lg:min-h-[calc(100vh-60px)] lg:-translate-y-8 lg:px-0 lg:py-8">
        <div class="relative z-10 max-w-xl landing-fade-up">
            <p class="mb-5 inline-flex items-center gap-2 rounded-full border border-white/80 bg-white/75 px-4 py-2 text-xs font-semibold text-sky-900 shadow-sm">
                <x-icon name="shield" class="h-4 w-4 text-sky-700" />
                Protecting children, building healthier communities
            </p>

            <h1 class="text-4xl font-extrabold leading-[1.05] tracking-tight text-[#102d4c] sm:text-5xl xl:text-[3.35rem]">
                Protect Your Child's
                <br>
                Future with <span class="bg-gradient-to-r from-[#087fbd] to-[#23a997] bg-clip-text text-transparent">Timely</span>
                <br>
                <span class="bg-gradient-to-r from-[#087fbd] to-[#23a997] bg-clip-text text-transparent">Vaccination</span>
            </h1>

            <p class="mt-5 max-w-lg text-sm leading-6 text-slate-600 sm:text-base sm:leading-7">
                Ensure your child is protected against preventable diseases. Track schedules, find local sessions, and get expert guidance from health workers.
            </p>

            <ul class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-xs font-medium text-slate-600 sm:text-[13px] xl:flex-nowrap">
                <li class="inline-flex items-center gap-1.5">
                    <x-icon name="check" class="h-4 w-4 text-teal-700" />
                    Recommended vaccines
                </li>
                <li class="inline-flex items-center gap-1.5">
                    <x-icon name="check" class="h-4 w-4 text-teal-700" />
                    Community health workers
                </li>
                <li class="inline-flex items-center gap-1.5">
                    <x-icon name="check" class="h-4 w-4 text-teal-700" />
                    Digital immunization records
                </li>
            </ul>

            <div class="mt-7 flex flex-wrap gap-3">
                <a href="#vaccines" class="inline-flex items-center gap-2 rounded-full bg-[#078fbe] px-6 py-3 text-sm font-bold text-white shadow-md shadow-sky-900/20 transition hover:-translate-y-0.5 hover:bg-[#0676a7]">
                    Explore Vaccines
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
                <a href="#schedule" class="inline-flex items-center gap-2 rounded-full border border-sky-200 bg-white/70 px-6 py-3 text-sm font-bold text-sky-900 transition hover:bg-white">
                    <x-icon name="calendar-check" class="h-4 w-4" />
                    View Schedule
                </a>
            </div>

            <p class="mt-5 inline-flex items-center gap-2 text-xs text-slate-600">
                <span class="text-base leading-none text-amber-400" aria-hidden="true">★</span>
                Supporting families with childhood immunization
            </p>
        </div>

        <div class="relative mx-auto aspect-square w-full max-w-[540px] md:max-w-[500px] lg:max-w-[560px] landing-fade-up landing-fade-up-delayed">
            <div class="absolute right-[2%] top-[3%] h-[86%] w-[86%] rounded-full bg-[#a9e7df]/65"></div>
            <div class="absolute bottom-[1%] left-[1%] h-[84%] w-[84%] rounded-full border-[16px] border-white/55 bg-white/20 shadow-[0_24px_70px_rgba(27,107,133,0.15)] sm:border-[22px]"></div>
            <div class="absolute left-[7%] top-[7%] h-[78%] w-[78%] rounded-full border-[10px] border-white/80 sm:border-[14px]"></div>

            <div class="absolute left-[12%] top-[12%] z-10 aspect-square h-[76%] overflow-hidden rounded-full border-[9px] border-white bg-gradient-to-br from-[#e7f6fb] via-white to-[#dff5ee] shadow-[0_22px_55px_rgba(23,67,91,0.2)] sm:border-[12px]">
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_30%_25%,rgba(255,255,255,0.95),transparent_38%),linear-gradient(145deg,rgba(215,241,249,0.7),rgba(240,252,248,0.8))]"></div>
                <img
                    src="{{ asset('images/cbims/download.png') }}"
                    alt="A masked health worker gently vaccinating a smiling child"
                    class="absolute inset-0 h-full w-full object-cover object-[65%_50%]"
                >
            </div>

            <span class="absolute left-[9%] top-[17%] z-20 flex h-12 w-12 items-center justify-center rounded-2xl border border-white/80 bg-white/95 text-sky-700 shadow-lg shadow-sky-900/10 sm:h-14 sm:w-14">
                <x-icon name="shield" class="h-6 w-6 sm:h-7 sm:w-7" />
            </span>
            <span class="absolute right-[5%] top-[13%] z-20 flex h-9 w-9 items-center justify-center rounded-full bg-white/90 text-sky-500 shadow-sm" aria-hidden="true">
                <x-icon name="plus" class="h-5 w-5" />
            </span>
            <span class="absolute bottom-[11%] right-[4%] z-20 flex h-11 w-11 items-center justify-center rounded-full bg-[#65cbc3]/75 text-white shadow-sm" aria-hidden="true">
                <x-icon name="plus" class="h-6 w-6" />
            </span>
        </div>
    </div>
</section>


@php
    $scheduleMilestones = [
        [
            'age' => 'At Birth',
            'filter' => 'birth',
            'vaccines' => ['BCG', 'Hepatitis B'],
            'guideline' => 'Recommended at birth to provide early protection against tuberculosis and hepatitis B.',
        ],
        [
            'age' => '2 Months',
            'filter' => 'infant',
            'vaccines' => ['Pentavalent 1', 'OPV 1', 'PCV 1', 'Rotavirus 1'],
            'guideline' => 'First doses of routine infant vaccines to begin protection against several serious diseases.',
        ],
        [
            'age' => '4 Months',
            'filter' => 'infant',
            'vaccines' => ['Pentavalent 2', 'OPV 2', 'PCV 2', 'IPV', 'Rotavirus 2'],
            'guideline' => 'Follow-up doses strengthen protection. Inactivated polio vaccine is also given.',
        ],
        [
            'age' => '6 Months',
            'filter' => 'infant',
            'vaccines' => ['Pentavalent 3', 'OPV 3', 'PCV 3'],
            'guideline' => 'Third doses complete the primary series for these routine infant vaccines.',
        ],
        [
            'age' => '9 Months',
            'filter' => 'child',
            'vaccines' => ['MR 1', 'JE'],
            'guideline' => 'Protection against measles, rubella and Japanese encephalitis.',
        ],
        [
            'age' => '18 Months',
            'filter' => 'child',
            'vaccines' => ['Pentavalent 4', 'MR 2'],
            'guideline' => 'Booster and second doses help maintain protection during early childhood.',
        ],
    ];

    $scheduleAbbreviations = [
        'OPV' => 'Oral Polio Vaccine',
        'IPV' => 'Inactivated Polio Vaccine',
        'PCV' => 'Pneumococcal Conjugate Vaccine',
        'MR' => 'Measles-Rubella',
        'JE' => 'Japanese Encephalitis',
    ];
@endphp

{{-- Immunization Schedule --}}
<section
    id="schedule"
    class="scroll-mt-[60px] bg-[#f5faff]"
    x-data="{
        ageFilter: 'all',
        search: '',
        matches(filter, text) {
            const ageMatches = this.ageFilter === 'all' || this.ageFilter === filter;
            const term = this.search.trim().toLowerCase();

            return ageMatches && (!term || text.includes(term));
        }
    }"
>
    <div class="relative isolate overflow-hidden bg-gradient-to-r from-[#087aa4] via-[#179bb0] to-[#56c3bc] text-white">
        <div class="pointer-events-none absolute -right-24 -top-32 h-80 w-80 rounded-full bg-white/10 blur-3xl"></div>
        <div class="relative mx-auto max-w-4xl px-5 py-5 text-center sm:px-8 sm:py-6">

            <h2 class="text-3xl font-extrabold leading-tight tracking-tight sm:text-4xl">
                Myanmar National Immunization Guidelines
            </h2>
            <!-- <p class="mx-auto mt-3 max-w-2xl text-sm leading-7 text-white/85 sm:text-base">
                Recommended childhood vaccines and their appropriate ages. Use the filters to find a milestone or search for a vaccine.
            </p> -->
        </div>
    </div>

    <div class="px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
        <div class="mx-auto max-w-7xl">
            <div class="mb-7 text-center">
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-teal-700">Recommended schedule</p>
                <h3 class="mt-2 text-2xl font-extrabold tracking-tight text-[#123b68] sm:text-3xl">Vaccines by age</h3>
                <p class="mt-2 text-sm text-slate-500">Choose an age range or search by vaccine name.</p>
            </div>

            <!-- <div class="mx-auto mb-6 max-w-6xl rounded-2xl border border-sky-100 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap gap-2" role="group" aria-label="Filter schedule by age">
                        @foreach ([
                            'all' => 'All ages',
                            'birth' => 'At birth',
                            'infant' => '2–6 months',
                            'child' => '9–18 months',
                        ] as $filter => $label)
                            <button
                                type="button"
                                @click="ageFilter = @js($filter)"
                                :aria-pressed="ageFilter === @js($filter)"
                                :class="ageFilter === @js($filter) ? 'bg-sky-700 text-white shadow-sm' : 'bg-sky-50 text-sky-800 hover:bg-sky-100'"
                                class="rounded-full px-4 py-2 text-sm font-semibold transition"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>

                    <label class="relative block w-full lg:max-w-xs">
                        <span class="sr-only">Search vaccines</span>
                        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            type="search"
                            x-model.debounce.150ms="search"
                            placeholder="Search vaccines..."
                            class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-sky-400 focus:ring-2 focus:ring-sky-100"
                        >
                    </label>
                </div>
            </div> -->

            <div class="mx-auto max-w-6xl overflow-hidden rounded-2xl border border-sky-100 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[700px] border-collapse text-left">
                        <thead>
                            <tr class="bg-[#08649b] text-white">
                                <th scope="col" class="w-[20%] px-6 py-5 text-sm font-semibold">Age</th>
                                <th scope="col" class="w-[35%] px-6 py-5 text-sm font-semibold">Recommended Vaccines</th>
                                <th scope="col" class="w-[45%] px-6 py-5 text-sm font-semibold">Guideline</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($scheduleMilestones as $milestone)
                                @php
                                    $searchText = strtolower($milestone['age'].' '.implode(' ', $milestone['vaccines']).' '.$milestone['guideline']);
                                @endphp
                                <tr
                                    x-cloak
                                    x-show="matches(@js($milestone['filter']), @js($searchText))"
                                    class="transition hover:bg-sky-50/60"
                                >
                                    <th scope="row" class="px-6 py-5 align-top text-left font-semibold text-[#173d68]">
                                        {{ $milestone['age'] }}
                                    </th>
                                    <td class="px-6 py-5 align-top">
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($milestone['vaccines'] as $vaccine)
                                                <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">{{ $vaccine }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 text-sm leading-6 text-slate-600">{{ $milestone['guideline'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mx-auto mt-6 max-w-6xl rounded-2xl border border-sky-100 bg-white px-6 py-5 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="font-bold text-[#173d68]">HPV Vaccination Programme</h3>
                        <p class="mt-1 text-sm leading-6 text-slate-500">
                            HPV vaccination helps protect against human papillomavirus infections associated with cervical cancer.
                        </p>
                    </div>
                    <span class="shrink-0 rounded-lg bg-sky-50 px-4 py-2 text-sm font-semibold text-sky-700">
                        Girls · Programme eligible age
                    </span>
                </div>
            </div>

            <div class="mx-auto mt-6 max-w-6xl">
                <p class="text-xs leading-6 text-slate-400">
                    <strong class="text-slate-500">Abbreviations:</strong>
                    @foreach ($scheduleAbbreviations as $abbreviation => $meaning)
                        {{ $abbreviation }} – {{ $meaning }}@if (! $loop->last) · @endif
                    @endforeach
                </p>
                <p class="mt-4 text-xs leading-6 text-slate-400">
                    This guideline is based on published Myanmar national immunization information. Please consult your local health worker for the latest official guidance.
                </p>
            </div>
        </div>
    </div>
</section>


{{-- Health Education --}}
<section id="health-education" class="scroll-mt-[60px] bg-white px-4 pt-8 pb-10 sm:px-6 lg:flex lg:min-h-screen lg:items-start lg:px-8 lg:pt-8 lg:pb-12">

    <div class="mx-auto w-full max-w-7xl">

        {{-- Section Heading --}}
        <div class="text-center">
            <h2 class="text-2xl font-extrabold tracking-tight text-[#123b68] lg:text-3xl">
                Health Education
            </h2>

            <p class="mt-2 text-sm text-slate-500">
                Get helpful tips and reliable information for your child's health.
            </p>
        </div>

        {{-- Education Cards --}}
<div class="mt-8 grid gap-5 md:grid-cols-3">

    @forelse ($articles as $article)

        <article class="overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-md">

            {{-- Article Image --}}
            @if ($article->media->isNotEmpty())
                <img
                    src="{{ route('health-education.image', $article->getKey()) }}"
                    alt="{{ $article->title }}"
                    class="h-40 w-full object-cover lg:h-48"
                >
            @else
                <div class="flex h-40 items-center justify-center bg-sky-50 text-sky-600 lg:h-48">
                    <x-icon name="book-open" class="h-12 w-12" />
                </div>
            @endif

            <div class="p-5">

                {{-- Category --}}
                <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">
                    {{ $article->category?->label ?? 'Health Education' }}
                </span>

                {{-- Title --}}
                <h3 class="mt-4 text-base font-bold text-[#173d68]">
                    {{ $article->title }}
                </h3>

                {{-- Article Preview --}}
                <p class="mt-2 text-sm leading-6 text-slate-500">
                    {{ \Illuminate\Support\Str::limit(strip_tags($article->body ?? ''), 120) }}
                </p>

                {{-- Read More --}}
                <a
                    href="{{ route('health-education.show', $article->getKey()) }}"
                    class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-sky-700"
                >
                    Read More
                    <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>

            </div>
        </article>

    @empty

        <div class="col-span-full rounded-xl border border-sky-100 bg-sky-50 p-8 text-center">
            <x-icon name="book-open" class="mx-auto h-10 w-10 text-sky-500" />

            <p class="mt-3 font-semibold text-[#173d68]">
                No health education articles available yet.
            </p>

            <p class="mt-1 text-sm text-slate-500">
                Please check back later for helpful health information.
            </p>
        </div>

    @endforelse

</div>

    </div>
</section>


{{-- Vaccine Information --}}
<section id="vaccines" class="scroll-mt-[60px] bg-gradient-to-b from-[#eaf6ff] to-[#f5faff] px-4 pt-8 pb-16 sm:px-6 lg:px-8">

    <div class="mx-auto w-full max-w-7xl">

        {{-- Section Heading --}}
        <div class="mb-12 text-center">

            <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-[#123b68] sm:text-4xl">
                Childhood Vaccine Information
            </h2>

            <p class="mx-auto mt-4 max-w-2xl text-base leading-7 text-slate-500">
                Discover how childhood vaccines protect children from serious
                infectious diseases and support a healthier future.
            </p>
        </div>

        {{-- Vaccine Data --}}
        @php
            $vaccines = [
                [
                    'icon' => 'syringe',
                    'title' => 'BCG Vaccine',
                    'protection' => 'Tuberculosis (TB)',
                    'description' => 'Helps protect children against severe forms of tuberculosis, particularly those affecting young children.',
                ],
                [
                    'icon' => 'shield',
                    'title' => 'Hepatitis B',
                    'protection' => 'Hepatitis B infection',
                    'description' => 'Protects against the hepatitis B virus, which can cause liver infection and long-term liver disease.',
                ],
                [
                    'icon' => 'syringe',
                    'title' => 'Pentavalent Vaccine',
                    'protection' => 'Five serious diseases',
                    'description' => 'Provides protection against diphtheria, pertussis, tetanus, hepatitis B and Hib disease.',
                ],
                [
                    'icon' => 'virus',
                    'title' => 'HPV Vaccine',
                    'protection' => 'Human papillomavirus',
                    'description' => 'Helps prevent HPV infections that can lead to certain cancers later in life.',
                ],
                [
                    'icon' => 'lungs',
                    'title' => 'Pneumococcal Vaccine',
                    'protection' => 'Pneumonia and meningitis',
                    'description' => 'Helps protect children against serious infections caused by pneumococcal bacteria.',
                ],
                [
                    'icon' => 'heart',
                    'title' => 'Measles Vaccine',
                    'protection' => 'Measles infection',
                    'description' => 'Protects against measles, a highly contagious disease that can cause serious complications.',
                ],
            ];
        @endphp

        {{-- Vaccine Cards --}}
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">

            @foreach ($vaccines as $vaccine)

                <article class="group rounded-2xl border border-sky-100 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-sky-200 hover:shadow-lg">

                    {{-- Icon and Vaccine Name --}}
                    <div class="flex items-center gap-4">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 transition group-hover:bg-sky-100">
                            <x-icon :name="$vaccine['icon']" class="h-7 w-7" />
                        </div>

                        <h3 class="text-lg font-bold leading-6 text-[#173d68]">
                            {{ $vaccine['title'] }}
                        </h3>
                    </div>

                    {{-- Protection --}}
                    <div class="mt-6">
                        <p class="text-xs font-bold uppercase tracking-wider text-sky-600">
                            Protection
                        </p>

                        <p class="mt-2 text-sm font-semibold text-[#234c77]">
                            {{ $vaccine['protection'] }}
                        </p>
                    </div>

                    {{-- Description --}}
                    <p class="mt-3 text-sm leading-7 text-slate-500">
                        {{ $vaccine['description'] }}
                    </p>

                </article>

            @endforeach

        </div>

        {{-- Note --}}
        <p class="mt-8 text-center text-sm leading-6 text-slate-500">
            Vaccine timing and doses should follow the recommended immunization schedule
            provided by your local healthcare provider.
        </p>

    </div>
</section>





{{-- About Us --}}
<section id="about" class="scroll-mt-[60px] bg-gradient-to-b from-[#eaf6ff] to-[#f5faff] px-4 pt-8 pb-16 sm:px-6 lg:px-8">

    <div class="mx-auto w-full max-w-7xl">

        {{-- Section Heading --}}
        <div class="mb-12 text-center">


            <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-[#123b68] sm:text-4xl">
                About CBIMS
            </h2>

            <p class="mx-auto mt-4 max-w-2xl text-base leading-7 text-slate-500">
                Supporting childhood immunization through accessible
                information, community awareness, and digital resources.
            </p>

        </div>


        {{-- What is CBIMS? --}}
        <div class="mb-14 rounded-2xl border border-sky-100 bg-white p-7 shadow-sm sm:p-9">

            <div class="mb-5 flex items-center gap-4">

                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                    <x-icon name="clipboard-list" class="h-7 w-7" />
                </div>

                <h3 class="text-xl font-bold text-[#173d68] sm:text-2xl">
                    What is CBIMS?
                </h3>

            </div>

            <div class="grid gap-6 text-sm leading-7 text-slate-500 sm:text-base lg:grid-cols-2">

                <div class="space-y-4">

                    <p>
                        The Community-Based Immunization Management System
                        (CBIMS) is a digital platform designed to support
                        childhood immunization activities and strengthen
                        community-based healthcare services.
                    </p>

                    <p>
                        CBIMS aims to make reliable immunization information
                        more accessible to parents, caregivers, and healthcare
                        workers by providing a centralized platform for
                        vaccination schedules, vaccine information, health
                        education, and community immunization resources.
                    </p>

                </div>

                <div class="space-y-4">

                    <p>
                        Through digital tools and accessible information,
                        CBIMS helps parents stay informed about their
                        children's vaccinations, supports healthcare workers
                        in community immunization activities, and promotes
                        better communication between families and health services.
                    </p>

                    <p>
                        By improving access to information and encouraging
                        community participation, CBIMS contributes to raising
                        awareness of childhood immunization and building a
                        healthier future for every child.
                    </p>

                </div>

            </div>

        </div>


        

{{-- Mission and Vision --}}
<div class="mb-14">

    {{-- Section Heading --}}
    <div class="mb-8 text-center">
        <h3 class="mt-3 text-2xl font-extrabold text-[#123b68] sm:text-3xl">
                    Our Purposes
                </h3>

    </div>

    {{-- Mission and Vision Cards --}}
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">

        {{-- Mission --}}
        <article class="group rounded-2xl border border-sky-100 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-sky-200 hover:shadow-lg sm:p-8">

            <div class="flex items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 transition group-hover:bg-sky-100">
                    <x-icon name="clipboard-list" class="h-7 w-7" />
                </div>

                <h4 class="text-xl font-bold text-[#173d68]">
                    Our Mission
                </h4>
            </div>

            <p class="mt-5 text-sm leading-7 text-slate-500 sm:text-base">
                To support childhood immunization by providing reliable
                information and accessible community resources.
            </p>

        </article>

        {{-- Vision --}}
        <article class="group rounded-2xl border border-sky-100 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-sky-200 hover:shadow-lg sm:p-8">

            <div class="flex items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 transition group-hover:bg-sky-100">
                    <x-icon name="heart" class="h-7 w-7" />
                </div>

                <h4 class="text-xl font-bold text-[#173d68]">
                    Our Vision
                </h4>
            </div>

            <p class="mt-5 text-sm leading-7 text-slate-500 sm:text-base">
                A healthier community where every child can benefit
                from timely and appropriate immunization.
            </p>

        </article>

    </div>

</div>




        {{-- Our Objectives --}}
        <div class="mb-14">

            <div class="mb-8 text-center">

                

                <h3 class="mt-3 text-2xl font-extrabold text-[#123b68] sm:text-3xl">
                    Our Objectives
                </h3>

                <p class="mx-auto mt-4 max-w-2xl text-base leading-7 text-slate-500">
                    Our objectives focus on improving awareness,
                    supporting families, and strengthening access
                    to immunization information.
                </p>

            </div>


            {{-- Three equal columns on desktop --}}
            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">

                {{-- Objective 1 --}}
                <article class="group h-full rounded-2xl border border-sky-100 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-sky-200 hover:shadow-lg">

                    <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-xl bg-sky-50 text-sky-600 transition group-hover:bg-sky-100">
                        <x-icon name="shield" class="h-7 w-7" />
                    </div>

                    <h4 class="text-lg font-bold text-[#173d68]">
                        Improve Awareness
                    </h4>

                    <p class="mt-3 text-sm leading-7 text-slate-500">
                        Provide clear information about childhood
                        vaccines and their benefits.
                    </p>

                </article>


                {{-- Objective 2 --}}
                <article class="group h-full rounded-2xl border border-sky-100 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-sky-200 hover:shadow-lg">

                    <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-xl bg-sky-50 text-sky-600 transition group-hover:bg-sky-100">
                        <x-icon name="heart" class="h-7 w-7" />
                    </div>

                    <h4 class="text-lg font-bold text-[#173d68]">
                        Support Families
                    </h4>

                    <p class="mt-3 text-sm leading-7 text-slate-500">
                        Help parents access vaccination schedules,
                        vaccine information, and health center details.
                    </p>

                </article>


                {{-- Objective 3 --}}
                <article class="group h-full rounded-2xl border border-sky-100 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-sky-200 hover:shadow-lg">

                    <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-xl bg-sky-50 text-sky-600 transition group-hover:bg-sky-100">
                        <x-icon name="calendar-check" class="h-7 w-7" />
                    </div>

                    <h4 class="text-lg font-bold text-[#173d68]">
                        Community Access
                    </h4>

                    <p class="mt-3 text-sm leading-7 text-slate-500">
                        Promote community-based access to immunization
                        information and resources.
                    </p>

                </article>

            </div>

        </div>


        {{-- How CBIMS Works --}}
        <div>

            <div class="mb-8 text-center">

               

                <h3 class="mt-3 text-2xl font-extrabold text-[#123b68] sm:text-3xl">
                    How CBIMS Works
                </h3>

                <p class="mx-auto mt-4 max-w-2xl text-base leading-7 text-slate-500">
                    The system supports different users in community
                    immunization activities.
                </p>

            </div>


            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">

                {{-- Parent --}}
                <article class="group rounded-2xl border border-sky-100 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-sky-200 hover:shadow-lg">

                    <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-xl bg-sky-50 text-sky-600 transition group-hover:bg-sky-100">
                        <x-icon name="heart" class="h-7 w-7" />
                    </div>

                    <h4 class="text-lg font-bold text-[#173d68]">
                        Parent
                    </h4>

                    <p class="mt-3 text-sm leading-7 text-slate-500">
                        Access public information and manage their
                        children's information after logging in.
                    </p>

                </article>


                {{-- Health Worker --}}
                <article class="group rounded-2xl border border-sky-100 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-sky-200 hover:shadow-lg">

                    <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-xl bg-sky-50 text-sky-600 transition group-hover:bg-sky-100">
                        <x-icon name="shield" class="h-7 w-7" />
                    </div>

                    <h4 class="text-lg font-bold text-[#173d68]">
                        Health Worker
                    </h4>

                    <p class="mt-3 text-sm leading-7 text-slate-500">
                        Support child verification and community
                        vaccination activities.
                    </p>

                </article>


                {{-- Administrator --}}
                <article class="group rounded-2xl border border-sky-100 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-sky-200 hover:shadow-lg">

                    <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-xl bg-sky-50 text-sky-600 transition group-hover:bg-sky-100">
                        <x-icon name="clipboard-list" class="h-7 w-7" />
                    </div>

                    <h4 class="text-lg font-bold text-[#173d68]">
                        Administrator
                    </h4>

                    <p class="mt-3 text-sm leading-7 text-slate-500">
                        Manage system information and administrative
                        activities to support the platform.
                    </p>

                </article>

            </div>

        </div>

    </div>
</section>




{{-- Contact Section --}}
<section
    id="contact"
    class="scroll-mt-[60px] bg-[#f2f8fc]"
    x-data="{
        locationStatus: 'Choose “Use my current location” to center the map.',
        locationCoordinates: null,
        mapUrl: '',
        mapLink: '',
        locate() {
            if (!navigator.geolocation) {
                this.locationStatus = 'Location services are not supported by this browser.';
                return;
            }

            this.locationStatus = 'Requesting permission to find your location…';
            navigator.geolocation.getCurrentPosition(
                ({ coords }) => {
                    const latitude = coords.latitude;
                    const longitude = coords.longitude;
                    const delta = 0.015;
                    const bounds = [
                        longitude - delta,
                        latitude - delta,
                        longitude + delta,
                        latitude + delta,
                    ].join(',');
                    const marker = `${latitude},${longitude}`;

                    this.locationCoordinates = { latitude, longitude };
                    this.mapUrl = `https://www.openstreetmap.org/export/embed.html?bbox=${encodeURIComponent(bounds)}&layer=mapnik&marker=${encodeURIComponent(marker)}`;
                    this.mapLink = `https://www.openstreetmap.org/?mlat=${latitude}&mlon=${longitude}#map=16/${latitude}/${longitude}`;
                    this.locationStatus = 'Map centered on your current location.';
                },
                (error) => {
                    this.locationStatus = error.code === 1
                        ? 'Location permission was denied. Allow location access in your browser and try again.'
                        : error.code === 3
                            ? 'The location request timed out. Please try again.'
                            : 'Your location could not be determined. Check your device location services and try again.';
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
            );
        }
    }"
>
    {{-- Contact hero --}}
    <div class="relative isolate overflow-hidden bg-gradient-to-r from-[#0785b9] via-[#48b7c6] to-[#83d5c3] text-white">
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_15%_120%,rgba(255,255,255,0.22),transparent_45%)]"></div>
        <div class="mx-auto grid max-w-7xl items-center gap-8 px-4 py-8 sm:px-6 md:grid-cols-[1.2fr_0.8fr] lg:px-8">
            <div class="max-w-2xl">
                <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Get in Touch with CBIMS</h1>
                <p class="mt-3 max-w-2xl text-sm leading-6 text-white/95 sm:text-base">
                    Have questions about childhood immunizations, schedules, or need help from a health worker?
                    We are here to support your family’s health journey.
                </p>

                <div class="mt-5 grid gap-3 sm:grid-cols-3">
                    <a href="tel:+95912345678" class="flex min-h-[76px] items-center gap-3 rounded-xl border border-white/40 bg-white/90 px-4 py-3 text-slate-800 shadow-sm transition hover:bg-white">
                        <x-icon name="phone" class="h-5 w-5 shrink-0 text-sky-700" />
                        <span class="min-w-0">
                            <span class="block text-xs text-slate-600">General Helpline</span>
                            <span class="block text-sm font-bold">+95 9 1234 5678</span>
                            <span class="block text-[11px] text-slate-500">Mon - Fri, 8 AM - 5 PM</span>
                        </span>
                    </a>

                    <a href="mailto:support@cbims.org" class="flex min-h-[76px] items-center gap-3 rounded-xl border border-white/40 bg-white/90 px-4 py-3 text-slate-800 shadow-sm transition hover:bg-white">
                        <x-icon name="mail" class="h-5 w-5 shrink-0 text-sky-700" />
                        <span class="min-w-0">
                            <span class="block text-xs text-slate-600">Email Support</span>
                            <span class="block break-words text-sm font-bold">support@cbims.org</span>
                            <span class="block text-[11px] text-slate-500">Response within 24 hours</span>
                        </span>
                    </a>

                    <button type="button" @click="locate()" class="flex min-h-[76px] items-center gap-3 rounded-xl border border-white/40 bg-white/90 px-4 py-3 text-left text-slate-800 shadow-sm transition hover:bg-white">
                        <x-icon name="map-pin" class="h-5 w-5 shrink-0 text-sky-700" />
                        <span class="min-w-0">
                            <span class="block text-xs text-slate-600">Current Location</span>
                            <span class="block text-sm font-bold" x-text="locationCoordinates ? `${locationCoordinates.latitude.toFixed(5)}, ${locationCoordinates.longitude.toFixed(5)}` : 'Tap to locate'"></span>
                            <span class="block text-[11px] text-slate-500">Uses your browser location</span>
                        </span>
                    </button>
                </div>
            </div>

            <div class="relative hidden h-40 overflow-hidden rounded-2xl md:block lg:h-44">
                <img
                    src="{{ asset('images/cbims/hero-vaccination.png') }}"
                    alt="A health worker caring for a child"
                    class="h-full w-full object-cover object-center"
                >
                <div class="absolute inset-0 bg-gradient-to-r from-[#48b7c6]/30 to-transparent"></div>
            </div>
        </div>
    </div>

    {{-- FAQs and current location --}}
    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 sm:px-6 lg:grid-cols-[1.05fr_0.95fr] lg:px-8">
        <section aria-labelledby="contact-faq-heading">
            <div class="mb-4">
                <h2 id="contact-faq-heading" class="flex items-center gap-2 text-xl font-bold text-[#173d68]">
                    <x-icon name="help-circle" class="h-5 w-5 text-sky-700" />
                    Frequently Asked Questions &amp; Guides
                </h2>
                <p class="mt-1 text-sm text-slate-500">Quick answers to common immunization questions</p>
            </div>

            <div class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white px-4 shadow-sm">
                <details open class="group py-3">
                    <summary class="flex cursor-pointer list-none items-start justify-between gap-3 text-sm font-semibold text-slate-800">
                        <span>What vaccines does my child need at birth?</span>
                        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-slate-500 transition group-open:rotate-180" />
                    </summary>
                    <p class="mt-2 pr-6 text-xs leading-5 text-slate-600">BCG and hepatitis B vaccines are generally given at birth. Ask your health worker about the current national schedule for your child.</p>
                </details>

                <details class="group py-3">
                    <summary class="flex cursor-pointer list-none items-start justify-between gap-3 text-sm font-semibold text-slate-800">
                        <span>How do I reschedule a missed vaccination session?</span>
                        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-slate-500 transition group-open:rotate-180" />
                    </summary>
                    <p class="mt-2 pr-6 text-xs leading-5 text-slate-600">Contact your assigned village health worker or visit your nearest community health center to arrange a catch-up dose.</p>
                </details>

                <details class="group py-3">
                    <summary class="flex cursor-pointer list-none items-start justify-between gap-3 text-sm font-semibold text-slate-800">
                        <span>How can I find my assigned village health worker?</span>
                        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-slate-500 transition group-open:rotate-180" />
                    </summary>
                    <p class="mt-2 pr-6 text-xs leading-5 text-slate-600">Your assigned health worker may be listed in your dashboard. You can also ask at your local village tract council or community health center.</p>
                </details>

                <details class="group py-3">
                    <summary class="flex cursor-pointer list-none items-start justify-between gap-3 text-sm font-semibold text-slate-800">
                        <span>What should I do if my child has a fever after vaccination?</span>
                        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-slate-500 transition group-open:rotate-180" />
                    </summary>
                    <p class="mt-2 pr-6 text-xs leading-5 text-slate-600">Mild fever or redness at the injection site can occur. Contact a health worker if symptoms are severe, persist, or concern you.</p>
                </details>

                <details class="group py-3">
                    <summary class="flex cursor-pointer list-none items-start justify-between gap-3 text-sm font-semibold text-slate-800">
                        <span>Are immunization records available online?</span>
                        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-slate-500 transition group-open:rotate-180" />
                    </summary>
                    <p class="mt-2 pr-6 text-xs leading-5 text-slate-600">Parents and guardians can view their child’s available digital immunization records through the CBIMS portal.</p>
                </details>
            </div>
        </section>

        <section aria-labelledby="contact-location-heading">
            <div class="mb-4">
                <h2 id="contact-location-heading" class="flex items-center gap-2 text-xl font-bold text-[#173d68]">
                    <x-icon name="map-pin" class="h-5 w-5 text-sky-700" />
                    Location &amp; Community Health Centers
                </h2>
                <p class="mt-1 text-sm text-slate-500">Find your current location and explore the surrounding area</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 px-1 pb-3">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800">Your Current Location</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Allow location access to center the map</p>
                    </div>
                    <button
                        type="button"
                        @click="locate()"
                        class="inline-flex items-center gap-2 rounded-lg bg-sky-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-sky-800 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2"
                    >
                        <x-icon name="map-pin" class="h-4 w-4" />
                        Use my current location
                    </button>
                </div>

                <div class="relative min-h-48 overflow-hidden rounded-lg bg-gradient-to-br from-sky-100 via-emerald-50 to-teal-100">
                    <iframe
                        x-cloak
                        x-show="mapUrl"
                        :src="mapUrl"
                        class="absolute inset-0 h-full w-full border-0"
                        loading="lazy"
                        title="Map centered on your current location"
                    ></iframe>
                    <div x-cloak x-show="!mapUrl" class="flex min-h-48 flex-col items-center justify-center px-6 text-center">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-white/80 text-sky-700 shadow-sm">
                            <x-icon name="map" class="h-6 w-6" />
                        </span>
                        <p class="mt-2 text-sm font-semibold text-slate-700">Your map will appear here</p>
                        <p class="mt-1 max-w-xs text-xs leading-5 text-slate-600">Your location is only requested when you choose to use it.</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 px-1 pt-3">
                    <p class="flex items-center gap-1.5 text-xs text-slate-600" role="status" aria-live="polite">
                        <x-icon name="map-pin" class="h-4 w-4 shrink-0 text-sky-700" />
                        <span x-text="locationStatus"></span>
                    </p>
                    <a
                        x-cloak
                        x-show="mapLink"
                        :href="mapLink"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-semibold text-sky-800 hover:bg-sky-50"
                    >
                        <x-icon name="map" class="h-4 w-4" />
                        Open map
                    </a>
                </div>
            </div>
        </section>
    </div>
</section>





@endsection
