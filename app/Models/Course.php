<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory;

    protected $table = 'courses';
    protected $primaryKey = 'course_id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['course_id','course_name','credits','course_type'];

    public function qualifiedInstructors(): BelongsToMany
    {
        return $this->belongsToMany(Instructor::class, 'qualified_courses', 'course_id', 'instructor_id');
    }

    public function timetable(): HasMany
    {
        return $this->hasMany(Timetable::class, 'course_id', 'course_id');
    }
}
