<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvitationTranslation extends Model
{
    protected $fillable = ['invitation_id', 'locale', 'source_hash', 'source', 'translation'];
}
