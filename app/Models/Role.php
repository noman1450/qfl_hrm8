<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    protected $guard_name = 'web';
    
	
    protected $table 		= 'roles';
	protected $primaryKey	= 'id';
}

