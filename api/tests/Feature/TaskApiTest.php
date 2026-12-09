<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app['auth']->forgetGuards();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    public function test_task_lifecycle_and_owner_isolation(): void
    {
        $this->getJson('/api/tasks')->assertUnauthorized();
        $password = 'study-password-2026';
        $owner = $this->postJson('/api/register', [
            'name' => 'Student', 'email' => 'student@example.test', 'password' => $password,
        ])->assertCreated()->json('token');
        $guest = $this->postJson('/api/register', [
            'name' => 'Other', 'email' => 'other@example.test', 'password' => $password,
        ])->assertCreated()->json('token');
        $headers = ['Authorization' => 'Bearer '.$owner];
        $other = ['Authorization' => 'Bearer '.$guest];

        $this->getJson('/api/tasks', $headers)->assertJsonPath('summary.open', 0);
        $this->postJson('/api/tasks', ['due_on' => '2026-02-30'], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors(['title', 'due_on']);
        $id = $this->postJson('/api/tasks', ['title' => 'Read the chapter'], $headers)
            ->assertCreated()->assertJsonPath('done', false)->json('id');
        $this->getJson("/api/tasks/{$id}", $headers)->assertOk();
        $this->getJson('/api/tasks', $headers)->assertJsonPath('summary.open', 1);
        $this->getJson('/api/tasks', $other)->assertJsonCount(0, 'tasks.data');
        $this->getJson("/api/tasks/{$id}", $other)->assertNotFound();
        $this->patchJson("/api/tasks/{$id}", ['done' => true], $other)->assertNotFound();
        $this->deleteJson("/api/tasks/{$id}", [], $other)->assertNotFound();
        $this->patchJson("/api/tasks/{$id}", ['done' => true], $headers)->assertJsonPath('done', true);
        $this->getJson('/api/tasks', $headers)->assertJsonPath('summary.done', 1);
        $this->deleteJson("/api/tasks/{$id}", [], $headers)->assertNoContent();
        $this->getJson('/api/tasks', $headers)->assertJsonPath('summary.done', 0);
        $this->postJson('/api/logout', [], $headers)->assertNoContent();
        $this->getJson('/api/tasks', $headers)->assertUnauthorized();
        $this->postJson('/api/login', ['email' => 'student@example.test', 'password' => 'invalid'])
            ->assertUnauthorized();
        $this->postJson('/api/login', ['email' => 'student@example.test', 'password' => $password])
            ->assertOk()->assertJsonStructure(['token']);
    }
}
