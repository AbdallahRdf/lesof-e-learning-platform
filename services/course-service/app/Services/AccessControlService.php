<?php

namespace App\Services;

use App\Models\Course;
use Illuminate\Auth\GenericUser;

class AccessControlService
{
    public function canAccessCourse(GenericUser $user, Course $course)
    {

    }
}