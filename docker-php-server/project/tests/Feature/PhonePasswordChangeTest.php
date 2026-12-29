<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\AuthController;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\CreatesApplication;

class PhonePasswordChangeTest extends TestCase
{
    use CreatesApplication;

    public function test_mobile_password_change_rejects_own_phone_without_saving(): void
    {
        $user = new class extends User {
            public bool $saved = false;

            public function save(array $options = [])
            {
                $this->saved = true;

                return true;
            }
        };
        $user->phone_number = '081-234-5678';
        $user->password = Hash::make('existing-password');
        $request = Request::create('/api/profile/change-password', 'POST', [
            'current_password' => 'existing-password',
            'password' => '0812345678',
            'password_confirmation' => '0812345678',
        ]);
        $request->setUserResolver(static fn () => $user);

        $response = app(AuthController::class)->changePassword($request);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertArrayHasKey('password', $response->getData(true)['errors']);
        $this->assertFalse($user->saved);
        $this->assertTrue(Hash::check('existing-password', $user->password));
    }
}
