<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomAuth
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();
        
        if (!$token) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $parts = explode('|', $token);
        if (count($parts) !== 2) {
            return response()->json(['message' => 'Invalid token format'], 401);
        }

        $userId = $parts[0];
        $user = DB::table('users')->where('user_id', $userId)->first();

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        // ✅ Convert stdClass to array before merging
        $request->merge(['user' => (array) $user]);

        // ✅ Keep resolver for controllers that call $request->user()
        $request->setUserResolver(function () use ($user) {
            return (object) $user;
        });

        return $next($request);
    }
}
