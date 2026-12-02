<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task
            && ($this->user()?->can('updateStatus', $task) ?? false);
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                'in:todo,in_progress,completed',
            ],
        ];
    }
}
