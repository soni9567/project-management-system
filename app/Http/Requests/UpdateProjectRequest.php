<?php
namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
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

            'start_date' => [
                'sometimes',
                'required',
                'date',
            ],

            'end_date' => [
                'sometimes',
                'required',
                'date',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $project = $this->route('project');

            if (!$project instanceof Project) {
                return;
            }

            $startDate = $this->input(
                'start_date',
                $project->start_date->toDateString()
            );

            $endDate = $this->input(
                'end_date',
                $project->end_date->toDateString()
            );

            if (
                strtotime($startDate) &&
                strtotime($endDate) &&
                strtotime($endDate) < strtotime($startDate)
            ) {
                $validator->errors()->add(
                    'end_date',
                    'End date cannot be before start date.'
                );
            }
        });
    }
}
