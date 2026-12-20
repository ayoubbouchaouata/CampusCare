<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Role;
use App\Models\Signalement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CampusCareApiTest extends TestCase
{
    use RefreshDatabase;

    private function role(string $slug): Role
    {
        return Role::create(['name' => ucfirst(str_replace('_', ' ', $slug)), 'slug' => $slug]);
    }

    private function userWithRole(string $slug): User
    {
        return User::factory()->create(['role_id' => $this->role($slug)->id, 'is_active' => true]);
    }

    private function category(): Category
    {
        return Category::create(['name' => 'Électricité', 'slug' => 'electricite', 'is_active' => true]);
    }

    public function test_authenticated_user_can_create_and_list_own_signalements(): void
    {
        $user = $this->userWithRole('user');
        $category = $this->category();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/signalements', [
            'category_id' => $category->id,
            'title' => 'Éclairage en panne',
            'description' => 'La lampe du couloir ne fonctionne plus.',
            'location' => 'Bâtiment A, étage 1',
        ])->assertCreated()->assertJsonPath('status', 'pending');

        $this->getJson('/api/v1/signalements')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Éclairage en panne');
    }

    public function test_user_cannot_view_another_users_signalement(): void
    {
        $owner = $this->userWithRole('user');
        $other = $this->userWithRole('user');
        $signalement = Signalement::create([
            'reference' => 'CC-TEST-0001',
            'user_id' => $owner->id,
            'category_id' => $this->category()->id,
            'title' => 'Demande privée',
            'description' => 'Contenu privé',
            'status' => 'pending',
            'priority' => 'normal',
        ]);

        Sanctum::actingAs($other);
        $this->getJson('/api/v1/signalements/'.$signalement->id)->assertForbidden();
        $this->getJson('/api/v1/signalements')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_technical_agent_only_sees_signalements_assigned_to_them(): void
    {
        $agent = $this->userWithRole('technical_agent');
        $owner = $this->userWithRole('user');
        $signalement = Signalement::create([
            'reference' => 'CC-TEST-0002',
            'user_id' => $owner->id,
            'category_id' => $this->category()->id,
            'title' => 'Panne réseau',
            'description' => 'Connexion indisponible.',
            'status' => 'assigned',
            'priority' => 'high',
        ]);

        \App\Models\Assignment::create([
            'signalement_id' => $signalement->id,
            'agent_id' => $agent->id,
            'assigned_by' => $owner->id,
            'assigned_at' => now(),
            'status' => 'active',
        ]);

        Sanctum::actingAs($agent);
        $this->getJson('/api/v1/signalements')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/signalements/'.$signalement->id)->assertOk();
    }
}
