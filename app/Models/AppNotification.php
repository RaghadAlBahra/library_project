<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
#[Fillable(['title','user_id','body','type','read_at'])]
class AppNotification extends Model
{
public function user(){
    return $this->belongsTo(User::class);
}
}
