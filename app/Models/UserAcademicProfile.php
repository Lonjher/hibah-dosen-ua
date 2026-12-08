<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property int $user_id
 *
 */
class UserAcademicProfile extends Model
{
    use HasActivity;
    use HasFactory;

    // WAJIB: Gunakan properti ini, hapus #[Fillable] atau #[Guarded] dari atas class
    protected $fillable = [
        'user_id', 'prefix_title', 'suffix_title', 'department',
        'faculty', 'expertise', 'scopus_id', 'sinta_id',
        'research_gate', 'linked_in', 'researcher_id',
        'google_scholar_id', 'orchid_id', 'academia_edu_id',
        'publon_id', 'garuda_id',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
