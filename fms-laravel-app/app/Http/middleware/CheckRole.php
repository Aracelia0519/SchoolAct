<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $token = $request->bearerToken();
        if (!$token) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $parts = explode('|', $token);
        $userId = $parts[0];

        $user = DB::table('users')->where('user_id', $userId)->first();

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        if (!in_array($user->role, $roles)) {
            return response()->json(['message' => 'Access denied'], 403);
        }

        // Add user to request for easy access in controllers
        $request->merge(['user' => $user]);

        return $next($request);
    }
}