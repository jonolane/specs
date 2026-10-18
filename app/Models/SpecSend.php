<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpecSend extends Model
{
    protected $fillable = ['sender_id', 'recipient_id', 'spec_id', 'note'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient()
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function spec()
    {
        return $this->belongsTo(Spec::class);
    }
}
