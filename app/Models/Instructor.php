<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Instructor extends Model
{
    use HasFactory;

    protected $table = 'instructors';
    protected $primaryKey = 'instructor_id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['instructor_id','instructor_name','preferred_slots'];

    public function qualifiedCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'qualified_courses', 'instructor_id', 'course_id');
    }

    public function timetable(): HasMany
    {
        return $this->hasMany(Timetable::class, 'instructor_id', 'instructor_id');
    }
}
