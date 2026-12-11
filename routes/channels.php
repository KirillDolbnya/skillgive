<?php

use App\Broadcasting\ChatChannel;
use App\Broadcasting\UserChatChannel;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('User.{userId}', UserChatChannel::class);
Broadcast::channel('Chat.{chatId}', ChatChannel::class);
