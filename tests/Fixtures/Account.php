<?php

namespace Fronx\OneTimeCodes\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    protected $table = 'accounts';

    /** @var list<string> */
    protected $fillable = ['email'];
}
