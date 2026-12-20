<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A payroll department (for grouping staff and schedules). Not a cost centre and not linked to the GL. */
class Department extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];

    public function employees() { return $this->hasMany(Employee::class); }
}
