<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Jetstream\Http\Livewire\UpdateProfileInformationForm;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileInformationTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_profile_information_is_available(): void
    {
        $this->actingAs($user = User::factory()->create());

        $component = Livewire::test(UpdateProfileInformationForm::class);

        $this->assertEquals($user->name, $component->state['name']);
        $this->assertEquals($user->email, $component->state['email']);
    }

    public function test_profile_information_can_be_updated(): void
    {
        $this->actingAs($user = User::factory()->create());

        Livewire::test(UpdateProfileInformationForm::class)
            ->set('state', ['name' => 'Test Name', 'email' => 'test@example.com'])
            ->call('updateProfileInformation');

        $this->assertEquals('Test Name', $user->fresh()->name);
        $this->assertEquals('test@example.com', $user->fresh()->email);
    }

    public function test_profile_can_be_saved_without_an_email_field(): void
    {
        // a stored address that no longer passes validation must not block the save either
        $this->actingAs($user = User::factory()->create(['email' => 'not-an-address']));

        foreach ([['name' => 'First'], ['name' => 'Second', 'email' => 'not-an-address']] as $state) {
            Livewire::test(UpdateProfileInformationForm::class)
                ->set('state', $state)
                ->call('updateProfileInformation')
                ->assertHasNoErrors();

            $this->assertEquals($state['name'], $user->fresh()->name);
            $this->assertEquals('not-an-address', $user->fresh()->email);
        }
    }
}
