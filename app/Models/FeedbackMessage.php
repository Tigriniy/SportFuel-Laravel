<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'name', 'email', 'phone', 'message'])]
class FeedbackMessage extends Model
{
    public const UPDATED_AT = null;
}
