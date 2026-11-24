<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactGroup extends Model
{
    protected $table = 'contact_groups';
    protected $guarded = [];
    public $timestamps = false;

    public function contacts()
    {
        return $this->hasMany(Contact::class, 'contact_group_id');
    }
}