<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use BelongsToOrganization;
}
