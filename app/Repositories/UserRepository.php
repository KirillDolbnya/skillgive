<?php

namespace App\Repositories;

use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class UserRepository
{
    /**
     * @param array{
     *     telegram_id: int,
     *     name?: string,
     * } $data
     */
    public function firstOrCreate(array $data): User
    {
        return User::query()->firstOrCreate([
            'telegram_id' => $data['telegram_id'],
        ], $data);
    }

    public function updateName(User $user, string $name): User
    {
        $user->update([
            'name' => $name,
        ]);

        return $user;
    }

    /**
     * @param  array{name?: string, description?: string|null}  $data
     */
    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user;
    }

    public function getById(int $id): ?User
    {
        return User::query()->find($id);
    }

    public function getByIdWithServices(int $userId, ?int $currentUserId = null): ?User
    {
        return User::query()
            ->with([
                'services' => function (HasMany $query) use ($currentUserId) {
                    $query->with('category')
                        ->when($currentUserId !== null, function (Builder $q) use ($currentUserId) {
                            $q->with([
                                'serviceResponses' => fn (HasMany $r) => $r->where('user_id', $currentUserId),
                            ]);
                        });
                },
            ])
            ->find($userId);
    }

    public function blockUser(int $blockerId, int $blockedId): UserBlock
    {
        return UserBlock::query()->firstOrCreate([
            'blocker_id' => $blockerId,
            'blocked_id' => $blockedId,
        ]);
    }

    public function unblockUser(int $blockerId, int $blockedId): bool
    {
        $delete = UserBlock::query()->where('blocker_id', $blockerId)->where('blocked_id', $blockedId)->delete();

        return $delete > 0;
    }

    /**
     * @return Collection<int, UserBlock>
     */
    public function isBlock(int $meId, int $companionId): Collection
    {
        return UserBlock::query()->where(function (Builder $q) use ($meId, $companionId) {
            $q->where('blocker_id', $meId)
                ->where('blocked_id', $companionId);
        })->orWhere(function (Builder $q) use ($meId, $companionId) {
            $q->where('blocker_id', $companionId)
                ->where('blocked_id', $meId);
        })->get();
    }
}
