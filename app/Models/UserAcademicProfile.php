<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $prefix_title
 * @property string|null $suffix_title
 * @property string|null $department
 * @property string|null $faculty
 * @property string|null $expertise
 * @property string|null $scopus_id
 * @property string|null $sinta_id
 * @property string|null $research_gate
 * @property string|null $linked_in
 * @property string|null $researcher_id
 * @property string|null $google_scholar_id
 * @property string|null $orchid_id
 * @property string|null $academia_edu_id
 * @property string|null $publon_id
 * @property string|null $garuda_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method BelongsTo<User> user()
 */
#[Guarded(['id'])]
class UserAcademicProfile extends Model
{
    use HasActivity;
    use HasFactory;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }

    /**
     * Get the user that owns the UserAcademicProfile
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
