<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre_completo' => 'required|string|min:1|max:100',
            'dni' => 'required|digits:8',
            'fecha_nacimiento' => 'required|date|before:today',
            'telefono' => 'required',
            'email' => 'required|email|min:10|max:100',
            'password' => 'required|string|min:8|confirmed',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        
        $existUserByEmail = User::where('dni', $request->dni)->first();
        if ($existUserByEmail) {
            return response()->json(['message' => 'El dni ya está registrado.'], 409);
        }

        $existUserByEmail = User::where('email', $request->email)->first();
        if ($existUserByEmail) {
            return response()->json(['message' => 'El email ya está registrado.'], 409);
        }

        User::create([
            'nombre_completo' => $request->nombre_completo,
            'dni' => $request->dni,
            'fecha_nacimiento' => $request->fecha_nacimiento,
            'telefono' => $request->telefono,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'role' => 'customer'
        ]);

        return response()->json(['message' => 'Usuario registrado con éxito.'], 201);
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|min:10|max:100',
            'password' => 'required|string|min:8',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'error' => $validator->errors()], 422);
        }

        $credentials = $request->only('email', 'password');

        try {
            $token = JWTAuth::attempt($credentials);
            $user = JWTAuth::user();

            if (!$token) {
                return response()->json(['message' => 'Credenciales inválidas.'], 401);
            }

            return response()->json([
                'token' => $token, 
                'user' => $user->only('nombre_completo', 'dni', 'fecha_nacimiento', 'telefono', 'email', 'role')
            ], 200);
        } catch (JWTException $e) {
            return response()->json(['error' => 'No se pudo generar el token.', $e], 500);
        }
    }

    public function getUser()
    {
        $user = JWTAuth::user();
        return response()->json($user, 200);
    }

    public function logout()
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
            return response()->json(['message' => 'Sesión cerrada con éxito.'], 200);
        } catch (JWTException $e) {
            return response()->json(['error' => 'No se pudo cerrar la sesión.'], 500);
        }
    }
}
