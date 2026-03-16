@extends('layouts.app')

@section('title', 'Edit Note - Lume')

@section('content')
    <!-- Header with Gradient -->
    <div class="bg-gradient-to-r from-primary-600 to-primary-700 -mx-6 -mt-6 mb-8 px-6 py-8 rounded-b-3xl shadow-lg">
        <a href="{{ route('notes.index') }}" class="text-white hover:text-primary-100 font-medium mb-4 inline-flex items-center transition-colors">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Notes
        </a>
        <h2 class="text-3xl font-bold text-white mt-2">✏️ Edit Note</h2>
        <p class="text-primary-100 mt-2">Update your note</p>
    </div>

    <!-- Error Messages -->
    @if ($errors->any())
        <div class="alert-error mb-6">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Note Form -->
    <div class="bg-white rounded-2xl shadow-lg border border-neutral-100 p-8 max-w-3xl mx-auto">
        <form method="POST" action="{{ route('notes.update', $note->id) }}">
            @csrf
            @method('PUT')

            <!-- Title -->
            <div class="mb-6">
                <label for="title" class="block text-sm font-semibold text-neutral-700 mb-2">
                    Title <span class="text-red-600">*</span>
                </label>
                <input 
                    type="text" 
                    id="title" 
                    name="title" 
                    value="{{ old('title', $note->title) }}" 
                    class="w-full px-4 py-3 border-2 @error('title') border-red-300 @else border-neutral-200 @enderror rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all text-lg font-medium"
                    placeholder="Enter a catchy title..."
                    required
                    autofocus
                >
                @error('title')
                    <p class="text-red-600 text-sm mt-2 flex items-center">
                        <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <!-- Content -->
            <div class="mb-6">
                <label for="content" class="block text-sm font-semibold text-neutral-700 mb-2">
                    Content
                </label>
                <textarea 
                    id="content" 
                    name="content" 
                    rows="14"
                    class="w-full px-4 py-3 border-2 @error('content') border-red-300 @else border-neutral-200 @enderror rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all resize-none"
                    placeholder="Write your note content here..."
                >{{ old('content', $note->content) }}</textarea>
                @error('content')
                    <p class="text-red-600 text-sm mt-2 flex items-center">
                        <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <!-- Metadata -->
            <div class="mb-6 p-4 bg-gradient-to-br from-neutral-50 to-neutral-100 rounded-xl border border-neutral-200">
                <div class="flex items-center gap-6 text-sm text-neutral-600">
                    <div class="flex items-center">
                        <svg class="w-4 h-4 mr-2 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Created {{ $note->created_at->format('M d, Y') }}</span>
                    </div>
                    <div class="flex items-center">
                        <svg class="w-4 h-4 mr-2 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Updated {{ $note->updated_at->diffForHumans() }}</span>
                    </div>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white px-8 py-3 rounded-xl font-semibold shadow-md hover:shadow-lg transition-all duration-200 inline-flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Save Changes
                    </button>
                    <a href="{{ route('notes.index') }}" class="bg-neutral-100 hover:bg-neutral-200 text-neutral-700 px-8 py-3 rounded-xl font-semibold transition-all duration-200">
                        Cancel
                    </a>
                </div>

                <!-- Delete Button -->
                <form method="POST" action="{{ route('notes.destroy', $note->id) }}" onsubmit="return confirm('Are you sure you want to delete this note? This action cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-xl font-semibold shadow-md hover:shadow-lg transition-all duration-200 inline-flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Delete
                    </button>
                </form>
            </div>
        </form>
    </div>
@endsection
