<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class NoteController extends Controller
{
    /**
     * Display note list
     */
    public function index(Request $request)
    {
        $userId = Auth::id();
        
        // Get base query for user's notes
        $query = Note::where('user_id', $userId);

        // Apply search filter
        if ($request->has('search') && $request->search) {
            $query->where(function($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('content', 'like', '%' . $request->search . '%');
            });
        }

        // Apply sorting
        $sortDirection = $request->input('sort', 'desc'); // newest first by default
        $query->orderBy('updated_at', $sortDirection)
              ->orderBy('id', $sortDirection);

        // Paginate results
        $notes = $query->paginate(12);

        // Get statistics
        $stats = [
            'total' => Note::where('user_id', $userId)->count(),
        ];

        return view('notes.index', [
            'notes' => $notes,
            'stats' => $stats,
            'currentSort' => $sortDirection,
            'searchQuery' => $request->input('search', ''),
        ]);
    }

    /**
     * Show note creation form
     */
    public function create()
    {
        return view('notes.create');
    }

    /**
     * Store a new note
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
        ], [
            'title.required' => 'Please enter a note title.',
            'title.max' => 'Title must not exceed 255 characters.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $noteData = [
                'user_id' => Auth::id(),
                'title' => $request->title,
                'content' => $request->content ?? '',
            ];

            Note::create($noteData);

            return redirect()
                ->route('notes.index')
                ->with('success', 'Note created successfully!');

        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withErrors(['error' => 'Failed to create note. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Show edit form for a note
     */
    public function edit($id)
    {
        $note = Note::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('notes.edit', compact('note'));
    }

    /**
     * Update a note
     */
    public function update(Request $request, $id)
    {
        $note = Note::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
        ], [
            'title.required' => 'Please enter a note title.',
            'title.max' => 'Title must not exceed 255 characters.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $note->update([
                'title' => $request->title,
                'content' => $request->content ?? '',
            ]);

            return redirect()
                ->route('notes.index')
                ->with('success', 'Note updated successfully!');

        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withErrors(['error' => 'Failed to update note. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Delete a note
     */
    public function destroy($id)
    {
        try {
            $note = Note::where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            $note->delete();

            return redirect()
                ->route('notes.index')
                ->with('success', 'Note deleted successfully!');

        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withErrors(['error' => 'Failed to delete note. Please try again.']);
        }
    }
}
