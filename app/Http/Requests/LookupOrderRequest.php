public function rules(): array
{
    return [
        'code' => ['nullable', 'string', 'max:32'],
        'student_id' => ['nullable', 'string', 'max:30'],
    ];
}