<?php

namespace App\Http\Controllers;

use App\Http\Requests\EliminarSuscripcionPushRequest;
use App\Http\Requests\GuardarSuscripcionPushRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class PushSubscriptionController extends Controller
{
    /**
     * Store or update a push subscription for the authenticated user.
     */
    public function store(GuardarSuscripcionPushRequest $request): JsonResponse
    {
        $datos = $request->validated();

        /** @var User $user */
        $user = $request->user();
        $user->updatePushSubscription(
            $datos['endpoint'],
            $datos['keys']['p256dh'],
            $datos['keys']['auth'],
            $datos['content_encoding'] ?? 'aes128gcm',
        );

        return response()->json([
            'success' => true,
            'message' => 'Suscripción guardada correctamente.',
        ]);
    }

    /**
     * Remove a push subscription for the authenticated user.
     */
    public function destroy(EliminarSuscripcionPushRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->deletePushSubscription($request->validated('endpoint'));

        return response()->json([
            'success' => true,
            'message' => 'Suscripción eliminada correctamente.',
        ]);
    }
}
