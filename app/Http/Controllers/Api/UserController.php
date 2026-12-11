<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ServiceNotFoundException;
use App\Exceptions\UserNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Requests\AuthUserRequest;
use App\Http\Requests\UserUpdateRequest;
use App\UseCases\Auth\SignIn\SignIn;
use App\UseCases\Auth\SignIn\SignInInput;
use App\UseCases\Chat\QueryMyList\QueryMyListChat;
use App\UseCases\Service\QueryMyDetail\QueryMyDetailService;
use App\UseCases\Service\QueryMyDetail\QueryMyDetailServiceInput;
use App\UseCases\Service\QueryMyList\QueryMyListService;
use App\UseCases\User\Block\BlockUser;
use App\UseCases\User\Block\BlockUserInput;
use App\UseCases\User\QueryDetail\QueryDetailUser;
use App\UseCases\User\QueryDetail\QueryDetailUserInput;
use App\UseCases\User\Unblock\UnblockUser;
use App\UseCases\User\Unblock\UnblockUserInput;
use App\UseCases\User\Update\UpdateUser;
use App\UseCases\User\Update\UpdateUserInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use SergiX44\Nutgram\Exception\InvalidDataException;
use SergiX44\Nutgram\Nutgram;

class UserController extends Controller
{
    /**
     * @throws \Throwable
     */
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

        $cleanName = preg_replace('/^[\s\p{Z}\p{C}\x{2800}]+|[\s\p{Z}\p{C}\x{2800}]+$/u', '', $webappData->user->first_name);
        $name = filled($cleanName) ? $cleanName : null;

        $input = new SignInInput($name, $webappData->user->id);

        $output = ($signIn)($input);

        return response()->json([
            'id' => $output->id,
            'telegram_id' => $output->telegramId,
            'name' => $output->name,
            'token' => $output->token,
        ]);
    }

    public function update(UserUpdateRequest $request, UpdateUser $updateUser): JsonResponse
    {
        $input = new UpdateUserInput(
            $request->filled('name') ? $request->string('name')->toString() : null,
            $request->filled('description') ? $request->string('description')->toString() : null,
            $request->has('description')
        );

        $output = ($updateUser)($input);

        return response()->json([
            'id' => $output->id,
            'name' => $output->name,
            'description' => $output->description,
        ]);
    }

    public function services(QueryMyListService $queryMyListService): JsonResponse
    {
        $output = ($queryMyListService)();

        return response()->json([
            'data' => $output->services,
        ]);
    }

    /**
     * @throws ServiceNotFoundException
     */
    public function showService(Request $request, QueryMyDetailService $queryMyDetailService): JsonResponse
    {
        $input = new QueryMyDetailServiceInput((int) $request->route('serviceId'));

        $output = ($queryMyDetailService)($input);

        return response()->json([
            'id' => $output->id,
            'title' => $output->title,
            'description' => $output->description,
            'price' => $output->price,
            'is_locked' => $output->isLocked,
            'category' => $output->category,
            'images' => $output->images,
        ]);
    }

    /**
     * @throws UserNotFoundException
     */
    public function show(Request $request, QueryDetailUser $queryDetailUser): JsonResponse
    {
        $input = new QueryDetailUserInput((int) $request->route('userId'));

        $output = ($queryDetailUser)($input);

        return response()->json([
            'id' => $output->id,
            'name' => $output->name,
            'description' => $output->description,
            'services' => $output->services,
        ]);
    }

    public function chats(QueryMyListChat $queryMyListChat): JsonResponse
    {
        $output = ($queryMyListChat)();

        return response()->json([
            'data' => $output->chats,
        ]);
    }

    /**
     * @throws \Throwable
     */
    public function block(Request $request, BlockUser $blockUser): JsonResponse
    {
        $input = new BlockUserInput((int) $request->route('userId'));

        $output = ($blockUser)($input);

        return response()->json([
            'blocker_id' => $output->blockerId,
            'blocked_id' => $output->blockedId,
            'is_blocked' => $output->isBlocked,
        ]);
    }

    /**
     * @throws \Throwable
     */
    public function unblock(Request $request, UnblockUser $unblockUser): Response
    {
        $input = new UnblockUserInput((int) $request->route('userId'));

        ($unblockUser)($input);

        return response()->noContent();
    }
}
