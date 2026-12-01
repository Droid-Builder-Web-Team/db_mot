<?php

namespace Tests\Feature;

use App\Http\Controllers\SocialController;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Mockery;
use Tests\TestCase;

class SocialLoginTest extends TestCase
{
    public function testCallbackRedirectsToLoginOnInvalidStateException(): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException());

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $controller = new SocialController();
        $response = $controller->callback('google');

        $this->assertTrue($response->isRedirect(url('/login')));
    }

    public function testCallbackRedirectsToLoginOnGenericProviderFailure(): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andThrow(new \RuntimeException('OAuth cancelled'));

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $controller = new SocialController();
        $response = $controller->callback('google');

        $this->assertTrue($response->isRedirect(url('/login')));
    }

    public function testParseNameHandlesStandardTwoWordName(): void
    {
        $controller = new SocialController();
        $info = (object) ['name' => 'Luke Skywalker', 'nickname' => null, 'email' => 'luke@example.com'];

        $this->assertSame(['Luke', 'Skywalker'], $controller->parseName($info));
    }

    public function testParseNameHandlesMultiWordSurname(): void
    {
        $controller = new SocialController();
        $info = (object) ['name' => '  John   van der Berg  ', 'nickname' => null, 'email' => 'john@example.com'];

        $this->assertSame(['John', 'van der Berg'], $controller->parseName($info));
    }

    public function testParseNameHandlesSingleWordName(): void
    {
        $controller = new SocialController();
        $info = (object) ['name' => 'R2D2', 'nickname' => null, 'email' => 'r2@example.com'];

        $this->assertSame(['R2D2', ''], $controller->parseName($info));
    }

    public function testParseNameFallsBackToNicknameThenEmailWhenNameIsNull(): void
    {
        $controller = new SocialController();

        $withNickname = (object) ['name' => null, 'nickname' => 'astrobuilder', 'email' => 'a@example.com'];
        $this->assertSame(['astrobuilder', ''], $controller->parseName($withNickname));

        $emailOnly = (object) ['name' => '', 'nickname' => '', 'email' => 'droid.fan@example.com'];
        $this->assertSame(['droid.fan', ''], $controller->parseName($emailOnly));

        $allEmpty = (object) ['name' => null, 'nickname' => null, 'email' => null];
        $this->assertSame(['', ''], $controller->parseName($allEmpty));
    }
}
