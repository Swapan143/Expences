<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ConversationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChatMessageRequest;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChatController extends Controller
{
    /**
     * Open team chat, or a selected conversation.
     */
    public function index(Request $request, ?Conversation $conversation = null): View
    {
        Gate::authorize('viewAny', Conversation::class);

        $user = $request->user();
        $team = Conversation::team();
        $conversation ??= $team;

        $conversation->load(['participants:id,name,role,status']);

        Gate::authorize('view', $conversation);

        $messages = $conversation->messages()
            ->with('author:id,name,role')
            ->oldest('id')
            ->limit(200)
            ->get();

        $conversation->markReadFor($user);

        return view('admin.chat.index', [
            'conversation' => $conversation,
            'messages' => $messages,
            'people' => $this->sidebar($user, $team, $conversation),
        ]);
    }

    /**
     * Open or create a direct chat with another employee.
     */
    public function with(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        abort_if($actor->is($user) || ! $user->isActive(), 404);

        $conversation = Conversation::between($actor, $user);

        return redirect()->route('admin.chat.show', $conversation);
    }

    /**
     * Post a chat message.
     */
    public function store(ChatMessageRequest $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $message = $conversation->messages()->create([
            'user_id' => $user->id,
            'body' => $request->validated('body'),
        ]);

        $conversation->touch();
        $message->load('author:id,name,role');
        $conversation->markReadFor($user);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $conversation->payload($message, $user),
            ]);
        }

        return redirect()->route('admin.chat.show', $conversation);
    }

    /**
     * Return messages posted after a given id.
     */
    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);

        $after = max(0, $request->integer('after'));
        $user = $request->user();

        $messages = $conversation->messages()
            ->with('author:id,name,role')
            ->where('id', '>', $after)
            ->oldest('id')
            ->limit(50)
            ->get();

        if ($messages->isNotEmpty()) {
            $conversation->markReadFor($user);
        }

        return response()->json([
            'messages' => $messages
                ->map(fn ($message) => $conversation->payload($message, $user))
                ->values(),
        ]);
    }

    /**
     * @return list<array{user: User, conversation: ?Conversation, unread: int, active: bool}>
     */
    private function sidebar(User $user, Conversation $team, Conversation $current): array
    {
        $directs = Conversation::query()
            ->where('type', ConversationType::Direct)
            ->whereHas('participants', fn ($query) => $query->where('users.id', $user->id))
            ->with([
                'participants:id,name,role,status',
                'lastMessage',
            ])
            ->get()
            ->keyBy(fn (Conversation $conversation): int => (int) $conversation->otherParticipant($user)?->id);

        $people = [
            [
                'user' => null,
                'label' => 'Team chat',
                'conversation' => $team,
                'unread' => $team->unreadCountFor($user),
                'active' => $current->is($team),
            ],
        ];

        User::query()
            ->active()
            ->whereKeyNot($user->id)
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'status'])
            ->each(function (User $person) use (&$people, $directs, $current, $user): void {
                $conversation = $directs->get($person->id);

                $people[] = [
                    'user' => $person,
                    'label' => $person->name,
                    'conversation' => $conversation,
                    'unread' => $conversation instanceof Conversation ? $conversation->unreadCountFor($user) : 0,
                    'active' => $conversation instanceof Conversation && $current->is($conversation),
                ];
            });

        return $people;
    }
}
