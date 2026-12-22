<?php

namespace App\Modules\Moderation\Http\Requests;

use App\Modules\Moderation\Enums\ReportReason;
use App\Modules\Moderation\Models\Report;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// Issue #12: checks the report form for a listing, a listing photo or a request.
class ReportItemRequest extends FormRequest
{
    // Only if ReportPolicy::create says this person can report this item.
    public function authorize(): bool
    {
        return $this->user()->can('create', [Report::class, $this->item()]);
    }

    // A reason from the list, and an optional short note.
    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    // One report per person per item. If they've already reported it, say so.
    // (The database has a unique index as well, in case two forms are sent at once.)
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $item = $this->item();

                $already = Report::query()
                    ->where('user_id', $this->user()->id)
                    ->where('reportable_type', $item->getMorphClass())
                    ->where('reportable_id', $item->getKey())
                    ->exists();

                if ($already) {
                    $validator->errors()->add('reason', 'You\'ve already reported this. A moderator will look at it.');
                }
            },
        ];
    }

    // Plainer messages.
    public function messages(): array
    {
        return [
            'reason.required' => 'Choose a reason.',
            'reason.enum' => 'Choose a reason from the list.',
            'note.max' => 'Keep the note to 500 characters or fewer.',
        ];
    }

    // The item being reported. A photo address also has the listing in it,
    // so the photo is checked first.
    public function item(): Model
    {
        return $this->route('photo') ?? $this->route('foodRequest') ?? $this->route('listing');
    }
}
