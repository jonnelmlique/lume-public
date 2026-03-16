@extends('layouts.app')

@section('title', 'Tools - Lume')

@section('content')
    <!-- Header -->
    <div class="mb-8 text-center">
        <h2 class="text-heading-1 text-neutral-900">Tools</h2>
        <p class="text-body text-neutral-600 mt-2">Choose a tool to get started</p>
    </div>

    <!-- Tools Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-4xl mx-auto">
        <!-- Notepad Tool -->
        <a href="{{ route('notes.index') }}" class="card hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 group">
            <div class="text-center py-8">
                <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-primary-100 flex items-center justify-center group-hover:bg-primary-600 transition-colors duration-300">
                    <svg class="w-10 h-10 text-primary-600 group-hover:text-white transition-colors duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </div>
                <h3 class="text-heading-2 text-neutral-900 mb-3 group-hover:text-primary-600 transition-colors duration-300">Notepad</h3>
                <p class="text-body text-neutral-600 mb-4">Create and manage your personal notes and reminders</p>
                <span class="inline-flex items-center text-primary-600 font-medium group-hover:gap-3 gap-2 transition-all duration-300">
                    Open Notepad
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </span>
            </div>
        </a>

        <!-- Contributions Tool -->
        <a href="{{ route('contributions.index') }}" class="card hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 group">
            <div class="text-center py-8">
                <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-blue-100 flex items-center justify-center group-hover:bg-blue-600 transition-colors duration-300">
                    <svg class="w-10 h-10 text-blue-600 group-hover:text-white transition-colors duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h3 class="text-heading-2 text-neutral-900 mb-3 group-hover:text-blue-600 transition-colors duration-300">Contributions</h3>
                <p class="text-body text-neutral-600 mb-4">Track your SSS, Pag-IBIG, and PhilHealth contributions</p>
                <span class="inline-flex items-center text-blue-600 font-medium group-hover:gap-3 gap-2 transition-all duration-300">
                    Open Contributions
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </span>
            </div>
        </a>
    </div>

    <!-- Quick Stats (Optional) -->
    <div class="mt-12 max-w-4xl mx-auto">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="card bg-gradient-to-br from-primary-50 to-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <div class="text-caption uppercase text-neutral-600 mb-1">Total Notes</div>
                        <div class="text-heading-2 text-neutral-900">{{ \App\Models\Note::where('user_id', auth()->id())->count() }}</div>
                    </div>
                    <div class="w-12 h-12 rounded-full bg-primary-100 flex items-center justify-center">
                        <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                    </div>
                </div>
            </div>

            <div class="card bg-gradient-to-br from-blue-50 to-white">
                <div class="flex items-center">
                    <div class="flex-1">
                        <div class="text-caption uppercase text-neutral-600 mb-1">Total Contributions</div>
                        <div class="text-heading-2 text-neutral-900">{{ \App\Models\Contribution::where('user_id', auth()->id())->count() }}</div>
                    </div>
                    <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
