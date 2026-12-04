<?php

namespace Tests\Unit;

use App\Http\Controllers\admin\EducationController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class EduTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic unit test example.
     *
     * @return void
     */
    public function test_example()
    {
        $this->assertTrue(true);
    }

    /**
     * A basic unit test example.
     *
     * @return void
     */
    public function testEduInsert()
    {
        $user = User::create([
            'firstName' => 'Test',
            'lastName' => 'Owner',
            'email' => 'edu-owner@example.test',
            'password' => bcrypt('test-password'),
        ]);
        $this->actingAs($user);
        $request = Request::create('/education/store', 'POST',[
            'title' => 'title',
            'details' => 'details',
            'country' => 'country',
            'city' => 'city',
            'startDate' => '2020-01-01',
            'endDate' => '2024-01-01',
            'isActive' => 'isActive',
            'isShown' => 'isShown',
            'user_id' => $user->id,
            'collageName' => 'collageName',
            'degree' => 'degree',
            'department' => 'department',
            'gpa' => 'gpa',
        ]);
        $controller = new EducationController();
        $response = $controller->store($request);
        $this->assertEquals(302, $response->getStatusCode());
        $this->assertDatabaseHas('education', ['collageName' => 'collageName', 'degree' => 'degree']);
        //$this->assertTrue(true);
    }
}
