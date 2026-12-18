<?php

namespace CapitalSafi\Breezy\Tests\Fixtures;

use CapitalSafi\Breezy\Contracts\TwoFactorAuthenticatable;
use CapitalSafi\Breezy\Traits\TwoFactorAuthenticatable as TwoFactorAuthenticatableTrait;
use Illuminate\Foundation\Auth\User as Authenticatable;

class TestUser extends Authenticatable implements TwoFactorAuthenticatable
{
    use TwoFactorAuthenticatableTrait;

    protected $table = 'users';

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'email', 'password', 'requiere_2fa'];

    protected function casts(): array
    {
        return [
            'requiere_2fa' => 'boolean',
        ];
    }

    /**
     * @var list<string>
     */
    protected $hidden = ['password', 'remember_token'];
}
