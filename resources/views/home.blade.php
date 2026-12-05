
@extends('layouts.public')

@section('title', 'Home')

@section('content')




{{-- Hero --}}
<section class="relative overflow-hidden bg-gradient-to-r from-[#e7f5ff] via-[#e0f2ff] to-[#d8efff]">

    <div class="mx-auto grid w-full max-w-7xl items-center gap-6 px-5 py-10 sm:px-8 md:grid-cols-[1fr_1fr] md:gap-4 lg:min-h-[calc(100vh-72px)] lg:px-12 lg:py-0">

        {{-- Hero Content --}}
        <div class="relative z-10 max-w-xl self-center lg:-translate-y-16 lg:py-10">

            <p class="mb-4 inline-flex items-center gap-2 rounded-full bg-white/75 px-4 py-2 text-xs font-semibold text-sky-800 shadow-sm">
                <span class="h-2 w-2 rounded-full bg-sky-600"></span>
                Protecting children, building healthier communities
            </p>

            <h1 class="text-3xl font-extrabold leading-[1.12] tracking-tight text-[#123b68] sm:text-4xl lg:text-5xl xl:text-[3.5rem]">
                Protect Your Child's
                <br>
                Future with Vaccination
            </h1>

            <p class="mt-5 max-w-lg text-sm leading-7 text-slate-600 sm:text-base">
                Vaccination helps protect your child from serious diseases, keeps them healthy, and builds a healthier community.
            </p>

            {{-- Buttons --}}
            <div class="mt-7 flex flex-wrap gap-3">

                <a href="#vaccines"
                   class="inline-flex items-center gap-2 rounded-full bg-[#0878bd] px-6 py-3 text-sm font-bold text-white shadow-md transition hover:bg-[#075f99]">
                    Explore Vaccines
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>

                <a href="#schedule"
                   class="inline-flex items-center rounded-full border border-sky-200 bg-white/90 px-6 py-3 text-sm font-bold text-sky-700 transition hover:bg-white">
                    View Schedule
                </a>

            </div>

        </div>

        {{-- Hero Image --}}
        <div class="relative flex min-h-[320px] items-center justify-center md:min-h-[450px] lg:min-h-0 lg:h-full lg:justify-end">

            {{-- Decorative Circle --}}
            <div class="absolute right-4 top-1/2 h-[260px] w-[260px] -translate-y-1/2 rounded-full bg-white/40 sm:h-[340px] sm:w-[340px] lg:right-0 lg:h-[440px] lg:w-[440px] xl:h-[500px] xl:w-[500px]">
            </div>

            {{-- Image --}}
            <img
                src="{{ asset('images/cbims/download.png') }}"
                alt="Healthcare worker giving a child a vaccination"
                class="relative z-10 h-auto w-full max-w-xl object-contain object-bottom md:max-h-[480px] lg:max-h-[min(70vh,580px)] lg:w-auto lg:max-w-none lg:-translate-y-16"
            >

        </div>

    </div>

</section>




{{-- Myanmar National Immunization Guidelines --}}
<section id="schedule" class="scroll-mt-[72px] bg-[#f5faff] px-4 pt-8 pb-16 sm:px-6 lg:px-8">

    <div class="mx-auto max-w-7xl">

        {{-- Heading --}}
        <div class="mb-10 text-center">
            <h2 class="text-3xl font-extrabold tracking-tight text-[#123b68] sm:text-4xl">
                Myanmar National Immunization Guidelines
            </h2>

            <p class="mt-3 text-sm leading-6 text-slate-500 sm:text-base">
                Recommended childhood vaccines and their appropriate ages.
            </p>
        </div>

        {{-- Guideline Table --}}
        <div class="mx-auto max-w-6xl overflow-hidden rounded-2xl border border-sky-100 bg-white shadow-sm">

            <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] border-collapse text-left">

                    {{-- Table Header --}}
                    <thead>
                        <tr class="bg-[#08649b] text-white">
                            <th class="w-[20%] px-6 py-5 text-sm font-semibold">
                                Age
                            </th>

                            <th class="w-[35%] px-6 py-5 text-sm font-semibold">
                                Recommended Vaccines
                            </th>

                            <th class="w-[45%] px-6 py-5 text-sm font-semibold">
                                Guideline
                            </th>
                        </tr>
                    </thead>

                    {{-- Table Body --}}
                    <tbody class="divide-y divide-slate-100">

                        {{-- Birth --}}
                        <tr class="transition hover:bg-sky-50/60">
                            <td class="px-6 py-5 align-top">
                                <span class="font-semibold text-[#173d68]">
                                    At Birth
                                </span>
                            </td>

                            <td class="px-6 py-5 align-top">
                                <div class="flex flex-wrap gap-2">
                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        BCG
                                    </span>

                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        Hepatitis B
                                    </span>
                                </div>
                            </td>

                            <td class="px-6 py-5 text-sm leading-6 text-slate-600">
                                Recommended at birth to provide early protection against tuberculosis and hepatitis B.
                            </td>
                        </tr>

                        {{-- 2 Months --}}
                        <tr class="transition hover:bg-sky-50/60">
                            <td class="px-6 py-5 align-top">
                                <span class="font-semibold text-[#173d68]">
                                    2 Months
                                </span>
                            </td>

                            <td class="px-6 py-5 align-top">
                                <div class="flex flex-wrap gap-2">
                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        Pentavalent 1
                                    </span>

                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        OPV 1
                                    </span>

                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        PCV 1
                                    </span>

                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        Rotavirus 1
                                    </span>
                                </div>
                            </td>

                            <td class="px-6 py-5 text-sm leading-6 text-slate-600">
                                First doses of routine infant vaccines to begin protection against several serious diseases.
                            </td>
                        </tr>

                        {{-- 4 Months --}}
                        <tr class="transition hover:bg-sky-50/60">
                            <td class="px-6 py-5 align-top">
                                <span class="font-semibold text-[#173d68]">
                                    4 Months
                                </span>
                            </td>

                            <td class="px-6 py-5 align-top">
                                <div class="flex flex-wrap gap-2">
                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        Pentavalent 2
                                    </span>

                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        OPV 2
                                    </span>

                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        PCV 2
                                    </span>

                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        IPV
                                    </span>

                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        Rotavirus 2
                                    </span>
                                </div>
                            </td>

                            <td class="px-6 py-5 text-sm leading-6 text-slate-600">
                                Follow-up doses strengthen protection. Inactivated polio vaccine is also given.
                            </td>
                        </tr>

                        {{-- 6 Months --}}
                        <tr class="transition hover:bg-sky-50/60">
                            <td class="px-6 py-5 align-top">
                                <span class="font-semibold text-[#173d68]">
                                    6 Months
                                </span>
                            </td>

                            <td class="px-6 py-5 align-top">
                                <div class="flex flex-wrap gap-2">
                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        Pentavalent 3
                                    </span>

                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        OPV 3
                                    </span>

                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        PCV 3
                                    </span>
                                </div>
                            </td>

                            <td class="px-6 py-5 text-sm leading-6 text-slate-600">
                                Third doses complete the primary series for these routine infant vaccines.
                            </td>
                        </tr>

                        {{-- 9 Months --}}
                        <tr class="transition hover:bg-sky-50/60">
                            <td class="px-6 py-5 align-top">
                                <span class="font-semibold text-[#173d68]">
                                    9 Months
                                </span>
                            </td>

                            <td class="px-6 py-5 align-top">
                                <div class="flex flex-wrap gap-2">
                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        MR 1
                                    </span>

                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        JE
                                    </span>
                                </div>
                            </td>

                            <td class="px-6 py-5 text-sm leading-6 text-slate-600">
                                Protection against measles, rubella and Japanese encephalitis.
                            </td>
                        </tr>

                        {{-- 18 Months --}}
                        <tr class="transition hover:bg-sky-50/60">
                            <td class="px-6 py-5 align-top">
                                <span class="font-semibold text-[#173d68]">
                                    18 Months
                                </span>
                            </td>

                            <td class="px-6 py-5 align-top">
                                <div class="flex flex-wrap gap-2">
                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        Pentavalent 4
                                    </span>

                                    <span class="rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700">
                                        MR 2
                                    </span>
                                </div>
                            </td>

                            <td class="px-6 py-5 text-sm leading-6 text-slate-600">
                                Booster and second doses help maintain protection during early childhood.
                            </td>
                        </tr>

                    </tbody>
                </table>
            </div>
        </div>

        {{-- HPV Information --}}
        <div class="mx-auto mt-6 max-w-6xl rounded-2xl border border-sky-100 bg-white px-6 py-5 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="font-bold text-[#173d68]">
                        HPV Vaccination Programme
                    </h3>

                    <p class="mt-1 text-sm leading-6 text-slate-500">
                        HPV vaccination helps protect against human papillomavirus
                        infections associated with cervical cancer.
                    </p>
                </div>

                <span class="shrink-0 rounded-lg bg-sky-50 px-4 py-2 text-sm font-semibold text-sky-700">
                    Girls · Programme eligible age
                </span>
            </div>
        </div>

        {{-- Abbreviations --}}
        <div class="mx-auto mt-6 max-w-6xl">
            <p class="text-xs leading-6 text-slate-400">
                <strong class="text-slate-500">Abbreviations:</strong>
                OPV – Oral Polio Vaccine · IPV – Inactivated Polio Vaccine ·
                PCV – Pneumococcal Conjugate Vaccine ·
                MR – Measles-Rubella · JE – Japanese Encephalitis
            </p>
        </div>

        {{-- Note --}}
        <p class="mx-auto mt-5 max-w-6xl text-xs leading-6 text-slate-400">
            This guideline is based on published Myanmar national immunization information.
            Please consult your local health worker for the latest official guidance.
        </p>

    </div>
</section>


{{-- Health Education --}}
<section id="health-education" class="scroll-mt-[72px] bg-white px-4 pt-8 pb-10 sm:px-6 lg:flex lg:min-h-screen lg:items-start lg:px-8 lg:pt-8 lg:pb-12">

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

            {{-- Vaccination --}}
            <article class="overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-md">

                <img
                    src="{{ asset('images/cbims/education-vaccination.svg') }}"
                    alt="Baby receiving a vaccination"
                    class="h-40 w-full object-cover lg:h-48"
                >

                <div class="p-5">
                    <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">
                        Vaccination
                    </span>

                    <h3 class="mt-4 text-base font-bold text-[#173d68]">
                        Why Vaccination Matters
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        Vaccines help protect your child from serious diseases.
                    </p>

                    <a href="#vaccines" class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-sky-700">
                        Read More
                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                </div>
            </article>

            {{-- Healthy Living --}}
            <article class="overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-md">

                <img
                    src="{{ asset('images/cbims/education-healthy-living.svg') }}"
                    alt="Fresh fruits and healthy food"
                    class="h-40 w-full object-cover lg:h-48"
                >

                <div class="p-5">
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                        Healthy Living
                    </span>

                    <h3 class="mt-4 text-base font-bold text-[#173d68]">
                        Keeping Your Child Healthy
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        Simple tips for a stronger and healthier child.
                    </p>

                    <a href="#health-education" class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-sky-700">
                        Read More
                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                </div>
            </article>

            {{-- Vaccine Safety --}}
            <article class="overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-md">

                <img
                    src="{{ asset('images/cbims/education-vaccine-safety.svg') }}"
                    alt="Vaccine syringe and teddy bear"
                    class="h-40 w-full object-cover lg:h-48"
                >

                <div class="p-5">
                    <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">
                        Vaccine Safety
                    </span>

                    <h3 class="mt-4 text-base font-bold text-[#173d68]">
                        Understanding Vaccine Side Effects
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        Learn about common side effects and when to seek help.
                    </p>

                    <a href="#vaccines" class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-sky-700">
                        Read More
                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                </div>
            </article>

        </div>

        {{-- View All Articles --}}
        <div class="mt-7 text-center">
            <a href="#health-education" class="inline-flex items-center gap-2 rounded-full bg-[#0878bd] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#075f99]">
                View All Articles
                <x-icon name="arrow-right" class="h-3.5 w-3.5" />
            </a>
        </div>

    </div>
</section>


{{-- Vaccine Information --}}
<section id="vaccines" class="scroll-mt-[72px] bg-gradient-to-b from-[#eaf6ff] to-[#f5faff] px-4 pt-8 pb-16 sm:px-6 lg:px-8">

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
<section id="about" class="scroll-mt-[72px] bg-gradient-to-b from-[#eaf6ff] to-[#f5faff] px-4 pt-8 pb-16 sm:px-6 lg:px-8">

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
<section id="contact" class="scroll-mt-[72px] bg-gradient-to-b from-[#eaf6ff] to-[#f5faff] px-4 pt-8 pb-16 sm:px-6 lg:px-8">

    <div class="mx-auto w-full max-w-7xl">

        {{-- Section Heading --}}
        <div class="mb-10 text-center">
            <p class="text-sm font-bold uppercase tracking-wider text-sky-600">
                Contact Us
            </p>

            <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-[#123b68] sm:text-4xl">
                Get in Touch
            </h2>

            <p class="mx-auto mt-4 max-w-2xl text-base leading-7 text-slate-500">
                Have questions or feedback about childhood immunization?
                Send us a message. We would love to hear from you.
            </p>
        </div>

        {{-- Centered Contact Form --}}
        <div class="mx-auto max-w-2xl">

            <div class="rounded-2xl border border-sky-100 bg-white p-6 shadow-sm sm:p-10">

                <div class="mb-8 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-50 text-sky-600">
                        <x-icon name="heart" class="h-7 w-7" />
                    </div>

                    <h3 class="mt-4 text-2xl font-bold text-[#173d68]">
                        Send Us a Message
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        Please complete the form below.
                    </p>
                </div>

                <form class="space-y-5">

                    {{-- Name --}}
                    <div>
                        <label for="contact-name" class="mb-2 block text-sm font-semibold text-[#234c77]">
                            Your Name
                        </label>

                        <input
                            type="text"
                            id="contact-name"
                            name="name"
                            placeholder="Enter your name"
                            class="w-full rounded-xl border border-sky-100 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-sky-400 focus:bg-white focus:ring-2 focus:ring-sky-100"
                        >
                    </div>

                    {{-- Email --}}
                    <div>
                        <label for="contact-email" class="mb-2 block text-sm font-semibold text-[#234c77]">
                            Email Address
                        </label>

                        <input
                            type="email"
                            id="contact-email"
                            name="email"
                            placeholder="Enter your email address"
                            class="w-full rounded-xl border border-sky-100 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-sky-400 focus:bg-white focus:ring-2 focus:ring-sky-100"
                        >
                    </div>

                    {{-- Subject --}}
                    <div>
                        <label for="contact-subject" class="mb-2 block text-sm font-semibold text-[#234c77]">
                            Subject
                        </label>

                        <input
                            type="text"
                            id="contact-subject"
                            name="subject"
                            placeholder="Enter message subject"
                            class="w-full rounded-xl border border-sky-100 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-sky-400 focus:bg-white focus:ring-2 focus:ring-sky-100"
                        >
                    </div>

                    {{-- Message --}}
                    <div>
                        <label for="contact-message" class="mb-2 block text-sm font-semibold text-[#234c77]">
                            Message
                        </label>

                        <textarea
                            id="contact-message"
                            name="message"
                            rows="5"
                            placeholder="Write your message here..."
                            class="w-full resize-none rounded-xl border border-sky-100 bg-slate-50 px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-sky-400 focus:bg-white focus:ring-2 focus:ring-sky-100"
                        ></textarea>
                    </div>

                    {{-- Submit Button --}}
                    <button
                        type="button"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-sky-600 px-6 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-sky-700"
                    >
                        Send Message
                        <x-icon name="arrow-right" class="h-5 w-5" />
                    </button>

                    <p class="text-center text-xs text-slate-400">
                        Message submission will be enabled after backend integration.
                    </p>

                </form>

            </div>

        </div>

    </div>
</section>





@endsection
