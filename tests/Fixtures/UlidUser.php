<?php

namespace Sehsah\FilamentRememberTable\Tests\Fixtures;

use Illuminate\Database\Eloquent\Concerns\HasUlids;

class UlidUser extends User
{
    use HasUlids;

    protected $table = 'ulid_users';
}
