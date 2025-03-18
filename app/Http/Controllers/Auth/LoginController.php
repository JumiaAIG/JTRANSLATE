<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Jumia\AclModule\Models\AclModuleApi;
use Laravel\Socialite\Facades\Socialite;
use ReflectionException;

class LoginController extends Controller
{
    /**
     * Redirect the user to the Acl Module authentication page.
     *
     * @return \Symfony\Component\HttpFoundation\RedirectResponse
     */
    public function redirectToProvider(): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        return Socialite::driver('aclModule')->redirect();
    }

    /**
     * Obtain the user information from Acl Module.
     *
     * @return RedirectResponse
     * @throws ReflectionException|ConnectionException
     */
    public function handleProviderCallback(): RedirectResponse
    {
        $aclUser = Socialite::driver('aclModule')->user();

        $name = explode(' ', $aclUser->name);

        $user = User::updateOrCreate(
            ['email' => $aclUser->email],
            [
                'name' => current($name) . ' ' . end($name),
                'email' => $aclUser->email,
                'acl_id' => $aclUser->id,
                'avatar' => $aclUser->avatar,
            ]
        );

        AclModuleApi::getPermissionsForUser($aclUser->token, $user);

        Auth::login($user, true);

        return Redirect::to('/');
    }
}
