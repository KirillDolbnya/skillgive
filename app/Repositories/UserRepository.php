<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        return User::firstOrCreate([
            'telegram_id' => $data['telegram_id'],
        ], $data);
    }

    public function getById(int $id): ?User
    {
        return User::query()->find($id);
    }

    public function getByIdWithServices(int $userId): ?User
    {
        return User::query()->with(['services' => fn (HasMany $query) => $query->with('category')])->find($userId);
    }
}
