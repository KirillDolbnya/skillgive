<?php

namespace App\Repositories;

use App\Dto\BotSettings\StartMessageDto;
use App\Enums\BotSettingKeyEnum;
use App\Enums\CacheKeyEnum;
use App\Models\BotSetting;
use Illuminate\Support\Facades\Cache;

class BotSettingRepository
{
    public function getValue(BotSettingKeyEnum $key): StartMessageDto
    {
        $data = BotSetting::query()->find($key->value)->value ?? [];

        return StartMessageDto::fromArray($data);
    }

    public function setValue(BotSettingKeyEnum $key, StartMessageDto $startMessageDto): void
    {
        BotSetting::query()->updateOrCreate(
            ['key' => $key->value],
            ['value' => $startMessageDto->toArray()],
        );
    }

    public function forgetImageCache(): void
    {
        Cache::forget(CacheKeyEnum::PhotoId->value);
    }

    public function setCache(CacheKeyEnum $key, string $value): void
    {
        Cache::forever($key->value, $value);
    }

    public function getCache(CacheKeyEnum $key): mixed
    {
        return Cache::get($key->value);
    }
}
