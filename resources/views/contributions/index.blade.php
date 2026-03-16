@extends('layouts.app')

@section('title', 'Contributions - Lume')

@section('content')
    <!-- Header -->
    <div class="mb-6">
        <h2 class="text-heading-1 text-neutral-900">Contributions</h2>
        <p class="text-body-sm text-neutral-600 mt-1">Track your SSS, Pag-IBIG, and PhilHealth contributions</p>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="card">
            <div class="flex items-center justify-between mb-3">
                <div class="text-caption uppercase text-neutral-600">SSS</div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                    {{ $stats['sss'] }} contributions
                </span>
            </div>
            <div class="text-heading-2 text-neutral-900">{!! format_currency($totals['sss']) !!}</div>
            <div class="text-body-sm text-neutral-600 mt-1">Total contributed</div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between mb-3">
                <div class="text-caption uppercase text-neutral-600">Pag-IBIG</div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                    {{ $stats['pagibig'] }} contributions
                </span>
            </div>
            <div class="text-heading-2 text-neutral-900">{!! format_currency($totals['pagibig']) !!}</div>
            <div class="text-body-sm text-neutral-600 mt-1">Total contributed</div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between mb-3">
                <div class="text-caption uppercase text-neutral-600">PhilHealth</div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                    {{ $stats['philhealth'] }} contributions
                </span>
            </div>
            <div class="text-heading-2 text-neutral-900">{!! format_currency($totals['philhealth']) !!}</div>
            <div class="text-body-sm text-neutral-600 mt-1">Total contributed</div>
        </div>
    </div>

    <!-- Success Message -->
    @if(session('success'))
        <div class="alert-success mb-6">
            {{ session('success') }}
        </div>
    @endif

    <!-- Filters -->
    <div class="card mb-6">
        <div class="flex flex-wrap items-center gap-4">
            <!-- Type Filter -->
            <div class="flex items-center gap-2">
                <span class="text-body-sm font-medium text-neutral-700">Filter:</span>
                <a href="{{ route('contributions.index', ['type' => 'all', 'sort' => $currentSort]) }}" 
                   class="filter-chip {{ $currentType === 'all' ? 'active' : '' }}">
                    All ({{ $stats['total'] }})
                </a>
                <a href="{{ route('contributions.index', ['type' => 'sss', 'sort' => $currentSort]) }}" 
                   class="filter-chip {{ $currentType === 'sss' ? 'active' : '' }}">
                    SSS ({{ $stats['sss'] }})
                </a>
                <a href="{{ route('contributions.index', ['type' => 'pagibig', 'sort' => $currentSort]) }}" 
                   class="filter-chip {{ $currentType === 'pagibig' ? 'active' : '' }}">
                    Pag-IBIG ({{ $stats['pagibig'] }})
                </a>
                <a href="{{ route('contributions.index', ['type' => 'philhealth', 'sort' => $currentSort]) }}" 
                   class="filter-chip {{ $currentType === 'philhealth' ? 'active' : '' }}">
                    PhilHealth ({{ $stats['philhealth'] }})
                </a>
            </div>

            <!-- Sort Toggle -->
            <div class="ml-auto">
                <a href="{{ route('contributions.index', ['type' => $currentType, 'sort' => $currentSort === 'desc' ? 'asc' : 'desc']) }}"
                   class="btn-secondary">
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
    </div>

    <!-- Contributions List -->
    @if($contributions->isEmpty())
        <div class="card text-center py-12">
            <svg class="w-16 h-16 mx-auto text-neutral-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <h3 class="text-heading-3 text-neutral-900 mb-2">No contributions yet</h3>
            <p class="text-body text-neutral-600 mb-6">Start tracking your government contributions.</p>
            <a href="{{ route('contributions.create') }}" class="btn-primary inline-flex">
                Add Your First Contribution
            </a>
        </div>
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-neutral-50 border-b border-neutral-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-neutral-600 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-neutral-600 uppercase tracking-wider">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-neutral-600 uppercase tracking-wider">Description</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-neutral-600 uppercase tracking-wider">Amount</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-neutral-600 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-neutral-200">
                        @foreach($contributions as $contribution)
                            <tr class="hover:bg-neutral-50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-body text-neutral-900">
                                    {{ $contribution->contribution_date->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($contribution->type === 'sss')
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                            SSS
                                        </span>
                                    @elseif($contribution->type === 'pagibig')
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                            Pag-IBIG
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                            PhilHealth
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-body text-neutral-600">
                                    {{ $contribution->description ?: '—' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-body font-medium text-neutral-900">
                                    {!! format_currency($contribution->amount) !!}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('contributions.edit', $contribution->id) }}" 
                                           class="text-neutral-600 hover:text-neutral-900 transition-colors"
                                           title="Edit">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </a>
                                        <form action="{{ route('contributions.destroy', $contribution->id) }}" 
                                              method="POST" 
                                              class="inline"
                                              onsubmit="return confirm('Are you sure you want to delete this contribution?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    class="text-spending-600 hover:text-spending-700 transition-colors"
                                                    title="Delete">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        @if($contributions->hasPages())
            <div class="mt-6">
                {{ $contributions->links() }}
            </div>
        @endif
    @endif

    <!-- Floating Add Button -->
    <a href="{{ route('contributions.create') }}" 
       class="fixed bottom-28 md:bottom-24 right-6 md:right-8 w-16 h-16 bg-neutral-900 hover:bg-neutral-800 text-white rounded-full flex items-center justify-center text-3xl shadow-xl hover:scale-110 transition-all focus-ring z-[60]">
        +
    </a>
@endsection
