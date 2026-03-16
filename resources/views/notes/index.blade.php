@extends('layouts.app')

@section('title', 'Notepad - Lume')

@section('content')
    <!-- Header with Gradient Background -->
    <div class="bg-gradient-to-r from-primary-600 to-primary-700 -mx-6 -mt-6 mb-8 px-6 py-8 rounded-b-3xl shadow-lg">
        <div>
            <h2 class="text-3xl font-bold text-white flex items-center gap-3">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Notepad</span>
            </h2>
            <p class="text-primary-100 mt-2">Your personal notes and reminders</p>
        </div>
        
        <!-- Stats in Header -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
            <div class="bg-white bg-opacity-20 backdrop-blur-sm rounded-xl p-4 border border-white border-opacity-30">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-white bg-opacity-30 rounded-lg flex items-center justify-center mr-4">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-2xl font-bold text-white">{{ $stats['total'] }}</div>
                        <div class="text-primary-100 text-sm">Total Notes</div>
                    </div>
                </div>
            </div>
            <div class="bg-white bg-opacity-20 backdrop-blur-sm rounded-xl p-4 border border-white border-opacity-30">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-white bg-opacity-30 rounded-lg flex items-center justify-center mr-4">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-2xl font-bold text-white">{{ $notes->count() }}</div>
                        <div class="text-primary-100 text-sm">This Page</div>
                    </div>
                </div>
            </div>
            <div class="bg-white bg-opacity-20 backdrop-blur-sm rounded-xl p-4 border border-white border-opacity-30">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-white bg-opacity-30 rounded-lg flex items-center justify-center mr-4">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-2xl font-bold text-white">Recent</div>
                        <div class="text-primary-100 text-sm">Last updated</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Success Message -->
    @if(session('success'))
        <div class="alert-success mb-6">
            {{ session('success') }}
        </div>
    @endif

    <!-- Search and Filters -->
    <div class="bg-white rounded-2xl shadow-sm border border-neutral-100 p-6 mb-8">
        <div class="flex flex-wrap items-center gap-4">
            <!-- Search -->
            <form method="GET" action="{{ route('notes.index') }}" class="flex-1 min-w-[300px]">
                <div class="relative">
                    <svg class="absolute left-4 top-1/2 transform -translate-y-1/2 w-5 h-5 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ $searchQuery }}"
                        placeholder="Search your notes..." 
                        class="w-full pl-12 pr-4 py-3 border border-neutral-200 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all"
                    />
                </div>
                <input type="hidden" name="sort" value="{{ $currentSort }}">
            </form>

            <!-- Sort Toggle -->
            <a href="{{ route('notes.index', ['search' => $searchQuery, 'sort' => $currentSort === 'desc' ? 'asc' : 'desc']) }}"
               class="btn-secondary whitespace-nowrap">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    @if($currentSort === 'desc')
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12" />
                    @else
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h13M3 8h9m-9 4h9m5-4v12m0 0l-4-4m4 4l4-4" />
                    @endif
                </svg>
                {{ $currentSort === 'desc' ? 'Newest First' : 'Oldest First' }}
            </a>
        </div>
    </div>

    <!-- Notes Grid -->
    @if($notes->isEmpty())
        <div class="bg-gradient-to-br from-neutral-50 to-white rounded-3xl border-2 border-dashed border-neutral-200 text-center py-16 px-6">
            <div class="max-w-md mx-auto">
                <div class="w-24 h-24 bg-gradient-to-br from-primary-100 to-primary-200 rounded-full flex items-center justify-center mx-auto mb-6">
                    <svg class="w-12 h-12 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h3 class="text-2xl font-bold text-neutral-900 mb-3">No notes yet</h3>
                <p class="text-neutral-600 mb-8 text-lg">Start creating notes to keep track of your thoughts, ideas, and reminders.</p>
                <p class="text-neutral-500 text-sm">Click the <span class="inline-flex items-center justify-center w-8 h-8 bg-neutral-900 text-white rounded-full text-lg mx-1">+</span> button to create your first note</p>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
            @php
                $colors = [
                    ['bg' => 'bg-yellow-50', 'border' => 'border-yellow-200', 'accent' => 'bg-yellow-400'],
                    ['bg' => 'bg-blue-50', 'border' => 'border-blue-200', 'accent' => 'bg-blue-400'],
                    ['bg' => 'bg-green-50', 'border' => 'border-green-200', 'accent' => 'bg-green-400'],
                    ['bg' => 'bg-purple-50', 'border' => 'border-purple-200', 'accent' => 'bg-purple-400'],
                    ['bg' => 'bg-pink-50', 'border' => 'border-pink-200', 'accent' => 'bg-pink-400'],
                    ['bg' => 'bg-orange-50', 'border' => 'border-orange-200', 'accent' => 'bg-orange-400'],
                ];
            @endphp
            @foreach($notes as $index => $note)
                @php $color = $colors[$index % count($colors)]; @endphp
                <div class="group relative {{ $color['bg'] }} border-2 {{ $color['border'] }} rounded-2xl p-6 hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
                    <!-- Color Accent Bar -->
                    <div class="{{ $color['accent'] }} h-1 w-16 rounded-full mb-4"></div>
                    
                    <a href="{{ route('notes.edit', $note->id) }}" class="block">
                        <h3 class="text-xl font-bold text-neutral-900 mb-3 group-hover:text-primary-600 transition-colors line-clamp-2">
                            {{ $note->title }}
                        </h3>
                        <p class="text-neutral-700 mb-4 line-clamp-4 leading-relaxed">
                            {{ $note->content ? $note->content : 'No content' }}
                        </p>
                        <div class="flex items-center text-sm text-neutral-500 mb-4">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            {{ $note->updated_at->diffForHumans() }}
                        </div>
                    </a>
                    
                    <div class="flex items-center gap-2 pt-4 border-t border-neutral-200">
                        <a href="{{ route('notes.edit', $note->id) }}" class="flex-1 bg-white hover:bg-neutral-50 text-neutral-700 px-4 py-2 rounded-lg font-medium transition-all inline-flex items-center justify-center shadow-sm">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            Edit
                        </a>
                        <form method="POST" action="{{ route('notes.destroy', $note->id) }}" onsubmit="return confirm('Are you sure you want to delete this note?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="bg-white hover:bg-red-50 text-red-600 p-2 rounded-lg transition-all shadow-sm">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="mt-8">
            {{ $notes->links() }}
        </div>
    @endif

    <!-- Floating Add Button -->
    <a href="{{ route('notes.create') }}" 
       class="fixed bottom-28 md:bottom-24 right-6 md:right-8 w-16 h-16 bg-neutral-900 hover:bg-neutral-800 text-white rounded-full flex items-center justify-center text-3xl shadow-xl hover:scale-110 transition-all focus-ring z-[60]">
        +
    </a>
@endsection
