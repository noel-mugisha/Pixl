<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;

it('issues a five-day wildcard token and returns the authenticated user', function () {
    $user = User::factory()->create(['email' => 'morgan@example.com']);
    $this->travelTo('2026-12-29 12:00:00');

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'morgan@example.com',
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'token',
            'token_type',
            'expires_at',
            'user' => ['id', 'email', 'email_verified_at'],
        ])
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('expires_at', '2027-01-03T12:00:00+00:00')
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.email', $user->email)
        ->assertJsonMissingPath('user.password');

    $plainTextToken = $response->json('token');
    $accessToken = $user->tokens()->firstOrFail();

    expect($plainTextToken)->toBeString()->not->toBeEmpty()
        ->and($accessToken->abilities)->toBe(['*'])
        ->and($accessToken->expires_at->toIso8601String())
        ->toBe('2027-01-03T12:00:00+00:00');

    $this->withToken($plainTextToken)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('user.email', $user->email);
});

it('returns 401 when the email or password is incorrect', function (string $email, string $password) {
    User::factory()->create(['email' => 'morgan@example.com']);

    $this->postJson('/api/v1/auth/login', [
        'email' => $email,
        'password' => $password,
    ])
        ->assertUnauthorized()
        ->assertJsonPath('code', 'INVALID_CREDENTIALS')
        ->assertJsonPath('detail', 'Invalid email or password.');

    $this->assertDatabaseCount('personal_access_tokens', 0);
})->with([
    'incorrect password' => ['morgan@example.com', 'incorrect-password'],
    'unknown email' => ['unknown@example.com', 'password'],
]);

it('returns validation errors when login credentials are missing', function () {
    $this->postJson('/api/v1/auth/login')
        ->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'The email field is required.')
        ->assertJsonPath('errors.password.0', 'The password field is required.');
});

it('rejects invalid email and password shapes', function (array $credentials, string $field, string $message) {
    $this->postJson('/api/v1/auth/login', $credentials)
        ->assertUnprocessable()
        ->assertJsonPath("errors.{$field}.0", $message);
})->with([
    'invalid email' => [
        ['email' => 'not-an-email', 'password' => 'password'],
        'email',
        'The email field must be a valid email address.',
    ],
    'non-string password' => [
        ['email' => 'morgan@example.com', 'password' => ['password']],
        'password',
        'The password field must be a string.',
    ],
]);

it('requires authentication for application routes but keeps health public', function () {
    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertJsonPath('status', 'ok');

    $this->getJson('/api/v1/profile/unknown-profile')
        ->assertUnauthorized()
        ->assertJsonPath('code', 'AUTHENTICATION_REQUIRED');

    $this->getJson('/api/user')->assertUnauthorized();
});

it('revokes only the token used to log out', function () {
    $user = User::factory()->create(['email' => 'morgan@example.com']);
    $loginResponse = $this->postJson('/api/v1/auth/login', [
        'email' => 'morgan@example.com',
        'password' => 'password',
    ]);
    $currentToken = $loginResponse->json('token');
    $otherToken = $user->createToken('other-device')->plainTextToken;

    $this->withToken($currentToken)
        ->postJson('/api/v1/auth/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Logged out successfully.');

    $this->assertDatabaseCount('personal_access_tokens', 1);

    Auth::forgetGuards();
    $this->withToken($currentToken)
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();

    Auth::forgetGuards();
    $this->withToken($otherToken)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('user.email', $user->email);
});

it('rejects a token after its five-day expiration', function () {
    User::factory()->create(['email' => 'morgan@example.com']);
    $this->travelTo('2026-12-29 12:00:00');

    $token = $this->postJson('/api/v1/auth/login', [
        'email' => 'morgan@example.com',
        'password' => 'password',
    ])->json('token');

    $this->travelTo('2027-01-03 12:00:01');

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized()
        ->assertJsonPath('code', 'TOKEN_EXPIRED');
});

it('limits login attempts by email and IP address', function () {
    User::factory()->create(['email' => 'morgan@example.com']);

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'morgan@example.com',
            'password' => 'incorrect-password',
        ])->assertUnauthorized();
    }

    $this->postJson('/api/v1/auth/login', [
        'email' => 'morgan@example.com',
        'password' => 'incorrect-password',
    ])
        ->assertTooManyRequests()
        ->assertJsonPath('code', 'TOO_MANY_REQUESTS');
});
