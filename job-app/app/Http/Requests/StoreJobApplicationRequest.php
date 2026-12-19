<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJobApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The route is already behind `auth` + `role:job-seeker`.
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'resume_option' => ['required', Rule::in(['existing', 'new'])],

            // Only the user's own, non-deleted resumes are valid choices.
            'existing_resume_id' => [
                'exclude_unless:resume_option,existing',
                'required',
                'uuid',
                Rule::exists('resumes', 'id')
                    ->where('user_id', $this->user()->id)
                    ->whereNull('deleted_at'),
            ],

            'resume' => [
                'exclude_unless:resume_option,new',
                'required',
                'file',
                'mimes:pdf',
                'max:5120', // kilobytes = 5 MB
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'resume_option.required' => 'Please choose a resume option.',
            'existing_resume_id.required' => 'Please select one of your saved resumes.',
            'existing_resume_id.uuid' => 'The selected resume is invalid.',
            'existing_resume_id.exists' => 'The selected resume is invalid.',
            'resume.required' => 'Please upload your resume as a PDF.',
            'resume.file' => 'The resume upload failed. Please try again.',
            'resume.uploaded' => 'The resume upload failed. Please try again.',
            'resume.mimes' => 'Your resume must be a PDF file.',
            'resume.max' => 'Your resume must not be larger than 5 MB.',
        ];
    }
}
