<?php

namespace App\Livewire\Profile;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Laravel\Jetstream\Http\Livewire\UpdateProfileInformationForm as JetstreamForm;

class UpdateProfileInformationForm extends JetstreamForm
{
    /**
     * Save only the picked photo; the rest of the form is neither validated nor saved.
     *
     * @return string|null error message, null when saved
     */
    public function saveProfilePhoto(): ?string
    {
        $photo = $this->photo;
        // a rejected file must not stay behind and break the next save of the form
        $this->reset('photo');

        $validator = Validator::make(
            ['photo' => $photo],
            ['photo' => ['required', 'mimes:jpg,jpeg,png', 'max:1024']],
            [],
            ['photo' => 'عکس پروفایل'],
        );
        if ($validator->fails()) {
            return $validator->errors()->first('photo');
        }

        Auth::user()->updateProfilePhoto($photo);

        return null;
    }
}
