<?php

namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function saveToken(Request $request)
    {
        $request->validate([
            'fcm_token' => 'required|string',
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $user = User::find($request->user_id);

        $user->fcm_token = $request->fcm_token;
        $user->save();

        return response()->json([
            'message' => 'FCM token saved successfully',
            'user_id' => $user->id,
            'token' => $user->fcm_token,
        ], 200);
    }


}
