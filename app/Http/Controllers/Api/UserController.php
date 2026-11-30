<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuthUserRequest;
use App\UseCases\Auth\SignIn\SignIn;
use App\UseCases\Auth\SignIn\SignInInput;
use Illuminate\Http\JsonResponse;
use SergiX44\Nutgram\Exception\InvalidDataException;
use SergiX44\Nutgram\Nutgram;

class UserController extends Controller
{
    public function auth(AuthUserRequest $request, Nutgram $bot, SignIn $signIn): JsonResponse
    {
        try {
            $webappData = $bot->validateWebAppData($request->string('initData')->toString());
        } catch (InvalidDataException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 401);
        }

        if ((time() - $webappData->auth_date->getTimestamp()) > 86400) {
            return response()->json([
                'message' => 'Данные авторизации Telegram устарели.',
            ], 401);
        }

        if ($webappData->user === null) {
            return response()->json([
                'message' => 'User not found',
            ], 422);
        }

        $input = new SignInInput($webappData->user->first_name ?? null, $webappData->user->id);

        $output = ($signIn)($input);

        return response()->json([
            'id' => $output->id,
            'telegram_id' => $output->telegramId,
            'name' => $output->name ?? 'Пользователь #'.$output->id,
            'token' => $output->token,
        ]);
    }
}
