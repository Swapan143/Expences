<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DiscussionReplyRequest;
use App\Http\Requests\Admin\DiscussionRequest;
use App\Models\Discussion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DiscussionController extends Controller
{
    /**
     * List discussion threads for admins and super admins.
     */
    public function index(): View
    {
        Gate::authorize('viewAny', Discussion::class);

        $discussions = Discussion::query()
            ->with(['author:id,name,role'])
            ->withCount('replies')
            ->latest('updated_at')
            ->paginate(10);

        return view('admin.discussions.index', [
            'discussions' => $discussions,
        ]);
    }

    /**
     * Show the form for a new thread.
     */
    public function create(): View
    {
        Gate::authorize('create', Discussion::class);

        return view('admin.discussions.create');
    }

    /**
     * Start a discussion thread.
     */
    public function store(DiscussionRequest $request): RedirectResponse
    {
        $discussion = Discussion::query()->create([
            'user_id' => $request->user()->id,
            'title' => $request->validated('title'),
            'body' => $request->validated('body'),
        ]);

        return redirect()
            ->route('admin.discussions.show', $discussion)
            ->with('status', 'Discussion started.');
    }

    /**
     * Show a thread and its replies.
     */
    public function show(Discussion $discussion): View
    {
        Gate::authorize('view', $discussion);

        $discussion->load([
            'author:id,name,role',
            'replies' => fn ($query) => $query->with('author:id,name,role')->oldest(),
        ]);

        return view('admin.discussions.show', [
            'discussion' => $discussion,
        ]);
    }

    /**
     * Reply to a thread.
     */
    public function reply(DiscussionReplyRequest $request, Discussion $discussion): RedirectResponse
    {
        $discussion->replies()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        $discussion->touch();

        return redirect()
            ->route('admin.discussions.show', $discussion)
            ->with('status', 'Reply posted.');
    }

    /**
     * Remove a thread the user owns, or any thread for a super admin.
     */
    public function destroy(Discussion $discussion): RedirectResponse
    {
        Gate::authorize('delete', $discussion);

        $title = $discussion->title;
        $discussion->delete();

        return redirect()
            ->route('admin.discussions.index')
            ->with('status', $title.' deleted.');
    }
}
