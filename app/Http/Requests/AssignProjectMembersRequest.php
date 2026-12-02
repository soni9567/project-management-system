<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignProjectMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            'manageMembers',
            $this->route('project')
        ) ?? false;
    }

    public function rules(): array
    {
        return [
            'developer_ids' => [
                'required',
                'array',
                'min:1',
                'max:100',
            ],

            'developer_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')
                    ->where('role', 'developer'),
            ],
        ];
    }
}
