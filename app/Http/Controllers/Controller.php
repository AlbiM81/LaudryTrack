<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function currentLaundryOwnerId(Request $request): int
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $ownerId = $user->laundryOwnerId();
        abort_unless($ownerId !== null, 403, 'Akun ini belum terhubung ke pemilik laundry.');

        return $ownerId;
    }

    protected function ensureOwnedBy(Model $record, int $ownerId): void
    {
        abort_unless((int) $record->getAttribute('owner_id') === $ownerId, 404);
    }
}
