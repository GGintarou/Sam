<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $summary = Cache::remember("tasks.summary.{$user->id}", 30, fn () => [
            'open' => $user->tasks()->where('done', false)->count(),
            'done' => $user->tasks()->where('done', true)->count(),
        ]);

        return response()->json([
            'summary' => $summary,
            'tasks' => $user->tasks()->orderByDesc('id')->simplePaginate(20),
        ]);
    }

    public function store(Request $request)
    {
        $task = $request->user()->tasks()->create($this->validated($request));
        $this->invalidate($request);

        return response()->json($task->refresh(), 201);
    }

    public function show(Request $request, int $task)
    {
        return $this->ownedTask($request, $task);
    }

    public function update(Request $request, int $task)
    {
        $model = $this->ownedTask($request, $task);
        $model->update($this->validated($request, partial: true));
        $this->invalidate($request);

        return $model;
    }

    public function destroy(Request $request, int $task)
    {
        $this->ownedTask($request, $task)->delete();
        $this->invalidate($request);

        return response()->noContent();
    }

    private function ownedTask(Request $request, int $id): Task
    {
        return $request->user()->tasks()->findOrFail($id);
    }

    private function validated(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'title' => [...($partial ? ['sometimes'] : []), 'required', 'string', 'max:120'],
            'due_on' => ['nullable', 'date_format:Y-m-d'],
            'done' => ['boolean'],
        ]);
    }

    private function invalidate(Request $request): void
    {
        Cache::forget("tasks.summary.{$request->user()->id}");
    }
}
