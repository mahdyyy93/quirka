<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property int $id
 */
class Role extends SpatieRole
{
    protected $fillable = [
        'name',
        'guard_name',
    ];

    /**
     * @return BelongsToMany<Model, $this>
     */
    public function assignedUsers(): BelongsToMany
    {
        return $this->users();
    }
}
