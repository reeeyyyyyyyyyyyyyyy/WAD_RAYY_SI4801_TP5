<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\User;

class AuthController extends Controller
{

    public function register(Request $request)
    {
        /**
         * ==========1===========
         * Validasi data registrasi yang masuk
         */
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'message' => 'validation error',
                'errors' => $validator->errors()
            ], 422);
        }


        /**
         * =========2===========
         * Buat user baru dan generate token API, atur masa berlaku token 1 jam
         */
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // buat token dan set expired 1 jam
        $tokenResult = $user->createToken('api-token');
        if (isset($tokenResult->accessToken)) {
            $tokenResult->accessToken->expires_at = now()->addHour();
            $tokenResult->accessToken->save();
        }

        $token = $tokenResult->plainTextToken;


        /**
         * =========3===========
         * Kembalikan response sukses dengan data $user dan $token
         */
        return response()->json([
            'message' => 'register success',
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in_minutes' => 60,
        ], 201);

    }


    public function login(Request $request)
    {
        /**
         * =========4===========
         * Validasi data login yang masuk
         */
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'message' => 'invalid credentials'
            ], 401);
        }
         $user = Auth::user();

        /**
         * =========5===========
         * Generate token API untuk user yang terautentikasi
         * Atur token agar expired dalam 1 jam
         */
        $tokenResult = $user->createToken('api-token');
        if (isset($tokenResult->accessToken)) {
            $tokenResult->accessToken->expires_at = now()->addHour();
            $tokenResult->accessToken->save();
        }
        $token = $tokenResult->plainTextToken;

        /**
         * =========6===========
         * Kembalikan response sukses dengan data $user dan $token
         */
        return response()->json([
            'message' => 'login success',
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in_minutes' => 60,
        ], 200);


    }

    public function logout(Request $request)
    {
        /**
         * =========7===========
         * Invalidate token yang digunakan untuk autentikasi request saat ini
         */
        $user = $request->user();
        if ($user && $request->bearerToken()) {
            // delete current access token
            $current = $user->currentAccessToken();
            if ($current) {
                $current->delete();
            }
        }

        /**
         * =========8===========
         * Kembalikan response sukses
         */
        return response()->json([
            'message' => 'logout success'
        ], 200);

    }
}
