<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $d = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $d['email'])->first();

        if (!$user || !Hash::check($d['password'], $user->password)) {
            return response()->json(['error' => 'Credenciales inválidas'], 401);
        }
        return response()->json(['token' => $user->createToken('api')->plainTextToken, 'rol' => $user->rol]);
    }
}