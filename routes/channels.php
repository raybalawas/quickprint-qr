<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('shop.{shopUuid}', function (User $user, string $shopUuid): bool {
    return $user->isShopOwner()
        && $user->isActive()
        && hash_equals((string) $user->shop_uuid, $shopUuid);
});
