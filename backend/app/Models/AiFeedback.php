<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiFeedback extends Model
{
    protected $fillable = ['user_id', 'ai_message_id', 'ai_generation_id', 'rating', 'category', 'note'];
}
