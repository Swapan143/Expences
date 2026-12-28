<?php

namespace App\Models;

use App\Enums\ConversationType;
use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use InvalidArgumentException;

#[Fillable(['type', 'pair_key'])]
class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ConversationType::class,
        ];
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('last_read_message_id')
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function lastMessage(): HasOne
    {
        return $this->hasOne(ChatMessage::class)->latestOfMany();
    }

    public static function team(): self
    {
        $conversation = static::query()->firstOrCreate(
            ['pair_key' => 'team'],
            ['type' => ConversationType::Team],
        );

        $conversation->participants()->syncWithoutDetaching(
            User::query()->active()->pluck('id'),
        );

        return $conversation;
    }

    public static function between(User $left, User $right): self
    {
        if ($left->is($right)) {
            throw new InvalidArgumentException('A direct chat needs two people.');
        }

        $ids = [$left->id, $right->id];
        sort($ids);
        $key = $ids[0].'-'.$ids[1];

        $conversation = static::query()->firstOrCreate(
            ['pair_key' => $key],
            ['type' => ConversationType::Direct],
        );

        $conversation->participants()->syncWithoutDetaching($ids);

        return $conversation;
    }

    public function includes(User $user): bool
    {
        if ($this->relationLoaded('participants')) {
            return $this->participants->contains('id', $user->id);
        }

        return $this->participants()->where('users.id', $user->id)->exists();
    }

    public function otherParticipant(User $user): ?User
    {
        $participants = $this->relationLoaded('participants')
            ? $this->participants
            : $this->participants()->get(['users.id', 'users.name', 'users.role', 'users.status']);

        return $participants->firstWhere('id', '!=', $user->id);
    }

    public function titleFor(User $user): string
    {
        if ($this->type === ConversationType::Team) {
            return 'Team chat';
        }

        return $this->otherParticipant($user)?->name ?? 'Chat';
    }

    public function unreadCountFor(User $user): int
    {
        $lastRead = (int) ($this->participants()
            ->where('users.id', $user->id)
            ->first()?->pivot?->last_read_message_id ?? 0);

        return $this->messages()
            ->where('user_id', '!=', $user->id)
            ->where('id', '>', $lastRead)
            ->count();
    }

    public function markReadFor(User $user): void
    {
        $latestId = $this->messages()->max('id');

        $this->participants()->updateExistingPivot($user->id, [
            'last_read_message_id' => $latestId,
        ]);
    }

    /**
     * @return array{id: int, body: string, user_id: int, user_name: string, user_role: string, mine: bool, created_at: string}
     */
    public function payload(ChatMessage $message, User $viewer): array
    {
        return [
            'id' => $message->id,
            'body' => $message->body,
            'user_id' => $message->user_id,
            'user_name' => $message->author?->name ?? 'Someone',
            'user_role' => $message->author?->role->label() ?? '',
            'mine' => (int) $message->user_id === (int) $viewer->id,
            'created_at' => $message->created_at?->format('d M Y H:i') ?? '',
        ];
    }
}
