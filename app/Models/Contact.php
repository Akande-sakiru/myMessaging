<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    protected $guarded = [];
    protected $table = 'contacts';

    protected $with = ['group'];

    public function group()
    {
        return $this->belongsTo(Group::class, 'group_id');
    }
}
