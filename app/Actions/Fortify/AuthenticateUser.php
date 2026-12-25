<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Fortify\Http\Requests\LoginRequest;

class AuthenticateUser
{
    public function __invoke(LoginRequest $request): ?User
    {
        $user = User::where('email', $request->input('email'))->first();

        if (! $user) {
            return null;
        }

        $plainPassword = (string) $request->input('password');
        $pepper = (string) config('app.pepper');

        // Utenti registrati con salt & pepper
        if (! empty($user->salt)) {
            $passwordWithSaltPepper = $plainPassword . $user->salt . $pepper;

            return Hash::check($passwordWithSaltPepper, $user->password) ? $user : null;
        }

        // Utenti già esistenti nel DB (senza salt): verifica il vecchio hash
        // e migra automaticamente al nuovo formato con salt & pepper
        if (Hash::check($plainPassword, $user->password)) {
            $newSalt = Str::random(32);
            $user->salt = $newSalt;
            $user->password = Hash::make($plainPassword . $newSalt . $pepper);
            $user->save();

            return $user;
        }

        return null;
    }
}
