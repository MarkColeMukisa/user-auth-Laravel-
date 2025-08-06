<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request){
        // validate
        $validateUser = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8'
        ]);
        // hash the password
        $validateUser['password'] = Hash::make($validateUser['password']);
        // create the user
        $user = User::create($validateUser);
        // genereate a token
        $token = $user->createToken('auth_token')->plainTextToken;
        // generate a json response
        if($user){
            return response()->json([
                'message' => 'User registered successfully!',
                'data' => $user,
                'token' => $token
            ], 200);
        } else{
            return response()->json([
                'message' => 'Failed to create User!',
            ], 500);
        }
    }

    public function login(Request $request){
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        //check if user exists and password is correct
        // Fetches the user from the database by email.
        $user = User::where('email', $request->email)->first();

        if(!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // create token for the user
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login Successful!',
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',
        ], 200);
    }
}
