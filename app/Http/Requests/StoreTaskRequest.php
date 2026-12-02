<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'project_id' => [
                'required',
                'integer',
                'exists:projects,id',
            ],

            'assigned_to' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'developer'),

                Rule::exists('project_members', 'developer_id')
                    ->where('project_id', $this->input('project_id')),
            ],

            'priority' => [
                'sometimes',
                'in:low,medium,high',
            ],

            'status' => [
                'sometimes',
                'in:todo,in_progress,completed',
            ],

            'due_date' => [
                'required',
                'date',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (
                !$this->filled('project_id') ||
                !$this->filled('due_date')
            ) {
                return;
            }

            $project = Project::find($this->input('project_id'));

            if (!$project) {
                return;
            }

            $dueDate = strtotime($this->input('due_date'));
            $startDate = strtotime($project->start_date->toDateString());
            $endDate = strtotime($project->end_date->toDateString());

            if (
                $dueDate < $startDate ||
                $dueDate > $endDate
            ) {
                $validator->errors()->add(
                    'due_date',
                    'Task due date must be within the project start and end dates.'
                );
            }
        });
    }
}
