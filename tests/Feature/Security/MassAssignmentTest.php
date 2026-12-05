<?php

namespace Tests\Feature\Security;

use App\Models\auther;
use App\Models\book;
use App\Models\book_issue;
use App\Models\category;
use App\Models\publisher;
use App\Models\settings;
use App\Models\student;
use Tests\TestCase;

/** Hardening: every model declares an explicit allow-list instead of $guarded = []. */
class MassAssignmentTest extends TestCase
{
    public function test_models_use_explicit_fillable()
    {
        foreach ([auther::class, book::class, book_issue::class, category::class,
                  publisher::class, settings::class, student::class] as $class) {
            $model = new $class;
            $this->assertNotEmpty($model->getFillable(), "$class has no \$fillable");
            $this->assertFalse($model->isFillable('id'), "$class allows mass-assigning id");
        }
    }
}
