<?php

namespace Tests\Fixtures\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The smallest possible tenant-owned model, used to test tenancy itself.
 */
#[Fillable(['body', 'parent_id'])]
class Note extends Model
{
    use BelongsToTenant;

    protected $table = 'test_notes';

    /**
     * @return BelongsTo<Note, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }
}
