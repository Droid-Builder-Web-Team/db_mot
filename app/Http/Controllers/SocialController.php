<?php

/**
 * Socialite Login Controller
 * php version 7.4
 *
 * @category Controller
 * @package  Controllers
 * @author   Darren Poulson <darren.poulson@gmail.com>
 * @license  https://opensource.org/licenses/MIT MIT License
 * @link     https://portal.droidbuilders.uk/
 */

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Validator;
use Redirect;
use Response;
use File;
use Socialite;
use App\User;
use App\Notifications\NewUser;
use Laravel\Socialite\Two\InvalidStateException;

/**
 * Achievements
 *
 * @category Class
 * @package  Controllers
 * @author   Darren Poulson <darren.poulson@gmail.com>
 * @license  https://opensource.org/licenses/MIT MIT License
 * @link     https://portal.droidbuilders.uk/
 */
class SocialController extends Controller
{
    /**
     * Redirect to socialite provider
     *
     * @param mixed $provider Name of the provider
     *
     * @return void
     */
    public function redirect($provider)
    {
        return Socialite::driver($provider)->redirect();
    }

    /**
     * Callback function for provider
     *
     * @param mixed $provider Name of provider
     *
     * @return void
     */
    public function callback($provider)
    {
        try {
            $getInfo = Socialite::driver($provider)->user();
        } catch (InvalidStateException $e) {
            flash()->addError('Social login session expired or was cancelled. Please try again.');
            return redirect()->to('/login');
        } catch (\Throwable $e) {
            \Log::warning('Socialite callback failed', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);
            flash()->addError('Social login failed. Please try again.');
            return redirect()->to('/login');
        }

        if ($getInfo->email == null) {
            flash()->addError('You must have an email registered with the account');
            return redirect()->to('/login');
        }

        $user = $this->createUser($getInfo, $provider);

        if ($user->active == "on") {
            try {
                $login = \Auth::login($user);
            } catch (\Throwable $e) {
                flash()->addError('Login error: ' . $e->getMessage());
            }
        } else {
            flash()->addError('Account inactive');
            return redirect()->to('/login');
        }

        flash()->addSuccess('Logging in');
        return redirect()->to('/user');
    }

    /**
     * Create User if they don't exist
     *
     * @param mixed $getInfo  Information provided by social provider
     * @param mixed $provider Name of provider
     *
     * @return void
     */
    public function createUser($getInfo, $provider)
    {

        $user = User::where('email', $getInfo->email)->first();

        if (!$user) {
            $id = User::generateID(60);
            $cal = User::generateID(60);
            list($forename, $surname) = $this->parseName($getInfo);
            $user = User::create(
                [
                'forename'            => $forename,
                'surname'             => $surname,
                'email_verified_at'   => now(),
                'email'               => $getInfo->email,
                'badge_id'            => $id,
                'calendar_id'         => $cal,
                'active'              => 'on',
                ]
            );
            $qr = User::generateQR($id, $user->id);
            $admins = User::whereHas(
                "roles",
                function ($q) {
                    $q->where("name", "Super Admin");
                }
            )->get();
            foreach ($admins as $admin) {
                $admin->notify(new NewUser($user));
            }
        }

        $user->update(
            [
            'last_login' => now(),
            'last_login_from' => \Request::ip(),
            'last_login_type' => $provider
            ]
        );
        return $user;
    }

    /**
     * Parse forename and surname safely from social profile info.
     *
     * @param mixed $getInfo Information provided by social provider
     *
     * @return array
     */
    public function parseName($getInfo): array
    {
        $rawName = trim((string) ($getInfo->name ?? ''));
        if ($rawName === '') {
            $rawName = trim((string) ($getInfo->nickname ?? ''));
        }
        if ($rawName === '' && !empty($getInfo->email)) {
            $rawName = strstr((string) $getInfo->email, '@', true) ?: (string) $getInfo->email;
        }

        if ($rawName === '') {
            return ['', ''];
        }

        $parts = preg_split('/\s+/', $rawName, 2);

        return [
            $parts[0] ?? '',
            $parts[1] ?? '',
        ];
    }
}
