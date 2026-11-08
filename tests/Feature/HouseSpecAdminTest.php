<?php

namespace Tests\Feature;

use App\Models\Spec;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HouseSpecAdminTest extends TestCase
{
    use RefreshDatabase;

    private function mk(string $uname, bool $admin = false): User
    {
        $u = User::create([
            'name' => $uname, 'email' => $uname.'@t.local',
            'password' => bcrypt('password123'), 'username' => $uname,
        ]);
        if ($admin) {
            $u->is_admin = true;
            $u->save();
        }

        return $u;
    }

    public function test_admin_may_edit_house_specs_but_not_other_users_specs(): void
    {
        $admin = $this->mk('adminuser', admin: true);
        $house = $this->mk(config('specs.house_username')); // the @specs account
        $real  = $this->mk('realuser');

        $houseSpec = Spec::create(['user_id' => $house->id, 'title' => 'Old Fashioned', 'slug' => 'of-'.uniqid(), 'is_public' => true]);
        $realSpec  = Spec::create(['user_id' => $real->id, 'title' => 'Their Drink', 'slug' => 'td-'.uniqid(), 'is_public' => true]);

        // admin → can manage the house account's spec
        $this->actingAs($admin)->get(route('specs.edit', $houseSpec))->assertOk();
        // admin → cannot manage a real user's spec
        $this->actingAs($admin)->get(route('specs.edit', $realSpec))->assertForbidden();
        // the real owner → can still manage their own
        $this->actingAs($real)->get(route('specs.edit', $realSpec))->assertOk();
        // a non-admin, non-owner → cannot manage the house spec
        $this->actingAs($real)->get(route('specs.edit', $houseSpec))->assertForbidden();
    }
}
