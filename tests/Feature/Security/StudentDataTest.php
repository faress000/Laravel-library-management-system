<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentDataTest extends TestCase
{
    use RefreshDatabase;

    /** IDOR-like data bug: show/{id} must return THAT student, not the first row. */
    public function test_show_returns_the_requested_student()
    {
        $this->librarian();
        $first = $this->student(['name' => 'First Student']);
        $second = $this->student(['name' => 'Second Student']);

        $this->getJson('/student/show/' . $second->id)
            ->assertOk()
            ->assertJsonFragment(['name' => 'Second Student'])
            ->assertJsonMissing(['name' => 'First Student']);
    }

    public function test_show_unknown_student_is_404_not_500()
    {
        $this->librarian();
        $this->getJson('/student/show/999')->assertNotFound();
    }

    /** Stored XSS: the student modal must not inject student fields as HTML. */
    public function test_student_modal_builds_dom_with_text_not_html()
    {
        $this->librarian();
        $this->student(['name' => '<img src=x onerror=alert(1)>']);

        $html = $this->get('/students')->assertOk()->getContent();
        // escaped in the table
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $html);
        // and the JS must not concatenate student fields into .html()
        $this->assertStringNotContainsString("+student['name']+", $html);
    }
}
