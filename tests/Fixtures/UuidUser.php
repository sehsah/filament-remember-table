<?php

namespace Sehsah\FilamentRememberTable\Tests\Fixtures;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class UuidUser extends User
{
    use HasUuids;

    protected $table = 'uuid_users';
}
