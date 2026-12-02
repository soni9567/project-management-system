<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\Support\Facades\DB;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task
            && ($this->user()?->can('update', $task) ?? false);
    }

    public function rules(): array
    {
        $task = $this->route('task');
        $user = $this->user();

        $isDeveloper = $user?->isDeveloper() ?? false;

        $projectId = $this->input(
            'project_id',
            $task?->project_id
        );

        return [
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'project_id' => $isDeveloper
                ? ['prohibited']
                : [
                    'sometimes',
                    'required',
                    'integer',
                    'exists:projects,id',
                ],

            'assigned_to' => $isDeveloper
                ? ['prohibited']
                : [
                    'sometimes',
                    'required',
                    'integer',
                    Rule::exists('users', 'id')
                        ->where('role', 'developer'),
                    Rule::exists('project_members', 'developer_id')
                        ->where('project_id', $projectId),
                ],

            'priority' => $isDeveloper
                ? ['prohibited']
                : [
                    'sometimes',
                    'required',
                    'in:low,medium,high',
                ],

            'due_date' => $isDeveloper
                ? ['prohibited']
                : [
                    'sometimes',
                    'required',
                    'date',
                ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $task = $this->route('task');

            if (!$task instanceof Task) {
                return;
            }

            $projectId = $this->input(
                'project_id',
                $task->project_id
            );

            $developerId = $this->input(
                'assigned_to',
                $task->assigned_to
            );

            $dueDate = $this->input(
                'due_date',
                $task->due_date->toDateString()
            );

            $project = Project::find($projectId);

            if (!$project) {
                return;
            }

            if (
                $validator->errors()->has('due_date') ||
                $validator->errors()->has('project_id')
            ) {
                return;
            }

            $date = strtotime($dueDate);
            $start = strtotime($project->start_date->toDateString());
            $end = strtotime($project->end_date->toDateString());

            if ($date === false || $date < $start || $date > $end) {
                $validator->errors()->add(
                    'due_date',
                    'Task due date must be within the project dates.'
                );
            }

            $isMember = DB::table('project_members')
                ->where('project_id', $projectId)
                ->where('developer_id', $developerId)
                ->exists();

            if (!$isMember) {
                $validator->errors()->add(
                    'assigned_to',
                    'Assigned developer must be a member of the selected project.'
                );
            }
        });
    }
}
