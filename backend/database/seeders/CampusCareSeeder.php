<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CampusCareSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $roles = [
            ['name' => 'Étudiant / Enseignant', 'slug' => 'user', 'description' => 'Créer et suivre ses signalements.'],
            ['name' => 'Administrateur', 'slug' => 'admin', 'description' => 'Qualifier, prioriser et affecter les signalements.'],
            ['name' => 'Agent technique', 'slug' => 'technical_agent', 'description' => 'Traiter les demandes affectées et documenter les interventions.'],
            ['name' => 'Responsable / Direction', 'slug' => 'manager', 'description' => 'Consulter les indicateurs et les statistiques globales.'],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['slug' => $role['slug']],
                [...$role, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        $categories = [
            ['name' => 'Électricité', 'description' => 'Pannes électriques et éclairage.'],
            ['name' => 'Plomberie', 'description' => 'Fuites, sanitaires et alimentation en eau.'],
            ['name' => 'Informatique', 'description' => 'Matériel informatique, réseau et logiciels.'],
            ['name' => 'Mobilier et équipements', 'description' => 'Tables, chaises et équipements des locaux.'],
            ['name' => 'Propreté', 'description' => 'Nettoyage et gestion des déchets.'],
            ['name' => 'Sécurité', 'description' => 'Problèmes liés à la sécurité des espaces.'],
            ['name' => 'Bâtiment et infrastructure', 'description' => 'Locaux, portes, fenêtres et infrastructures.'],
        ];

        foreach ($categories as $category) {
            $slug = Str::slug($category['name']);
            DB::table('categories')->updateOrInsert(
                ['slug' => $slug],
                [
                    ...$category,
                    'slug' => $slug,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
