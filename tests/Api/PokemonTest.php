<?php
namespace App\Tests\Api;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;

class PokemonTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;

    private function getCollectionMembers(array $data): array
    {
        // normalize effect whether hydra is used or not
        if (isset($data['hydra:member']) && is_array($data['hydra:member'])) {
            return $data['hydra:member'];
        }
        // JSON-LD
        if (isset($data['member']) && is_array($data['member'])) {
            return $data['member'];
        }
        return array_is_list($data) ? $data : [];
    }

    public function test_get_collection_returns_200_and_expected_fields_for_each_pokemon(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/pokemons', ['json' => [
            'headers' => ['Content-Type' => 'application/json'],
            'name' => 'Salameche',
            'officialPokemonId' => 4,
            'hp' => 80,
            'types' => ['Feu'],
        ]]);
        $this->assertResponseStatusCodeSame(201);

        $client->request('POST', '/api/pokemons', ['json' => [
            'headers' => ['Content-Type' => 'application/json'],
            'name' => 'Carapuce',
            'officialPokemonId' => 7,
            'hp' => 75,
            'types' => ['Eau'],
        ]]);
        $this->assertResponseStatusCodeSame(201);

        $response = $client->request('GET', '/api/pokemons');
        $this->assertResponseIsSuccessful();

        $data = $response->toArray();
        $members = $this->getCollectionMembers($data);
        $this->assertGreaterThanOrEqual(2, count($members));

        // assert that all key field are there
        $first = $members[0];
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('name', $first);
        $this->assertArrayHasKey('officialPokemonId', $first);
        $this->assertArrayHasKey('imageUrl', $first);
        $this->assertArrayHasKey('hp', $first);
        $this->assertArrayHasKey('types', $first);
    }

    public function test_get_item_returns_200_and_exposes_expected_fields(): void
    {
        $client = static::createClient();

        $res = $client->request('POST', '/api/pokemons', ['json' => [
            'name' => 'Bulbizarre',
            'officialPokemonId' => 1,
            'hp' => 120,
            'types' => ['Plante'],
        ]]);
        $this->assertResponseStatusCodeSame(201);
        $created = $res->toArray();
        $iri = $created['@id'] ?? '/api/pokemons/'.$created['id'];

        $response = $client->request('GET', $iri);
        $this->assertResponseIsSuccessful();
        $data = $response->toArray();

        // assert that all key field are there
        $this->assertSame('Bulbizarre', $data['name']);
        $this->assertSame(1, $data['officialPokemonId']);
        $this->assertArrayHasKey('imageUrl', $data);
        $this->assertArrayHasKey('hp', $data);
        $this->assertArrayHasKey('types', $data);
    }

    public function test_post_pokemon_with_valid_payload_returns_201_and_sets_imageUrl_containing_official_id(): void
    {
        $client = static::createClient();

        $res = $client->request('POST', '/api/pokemons', ['json' => [
            'name' => 'Pikachu',
            'officialPokemonId' => 25,
            'hp' => 100,
            'types' => ['Electrik'],
        ]]);
        $this->assertResponseStatusCodeSame(201);
        $data = $res->toArray();
        $this->assertArrayHasKey('imageUrl', $data);
        $this->assertStringContainsString('25', $data['imageUrl']);
    }

    public function test_post_rejects_invalid_name_hp_and_types_with_422_validation_errors(): void
    {
        $client = static::createClient();

        // name too short
        $client->request('POST', '/api/pokemons', ['json' => [
            'name' => 'Pi',
            'officialPokemonId' => 10,
            'hp' => 50,
            'types' => ['Feu'],
        ]]);
        $this->assertResponseStatusCodeSame(422);

        // non positive hp
        $client->request('POST', '/api/pokemons', ['json' => [
            'name' => 'ValidName',
            'officialPokemonId' => 11,
            'hp' => 0,
            'types' => ['Eau'],
        ]]);
        $this->assertResponseStatusCodeSame(422);

        // invalid type
        $client->request('POST', '/api/pokemons', ['json' => [
            'name' => 'ValidName',
            'officialPokemonId' => 12,
            'hp' => 60,
            'types' => ['InvalideType'],
        ]]);
        $this->assertResponseStatusCodeSame(422);
    }

    public function test_post_ignores_client_provided_imageUrl_and_uses_processor_value(): void
    {
        $client = static::createClient();

        $res = $client->request('POST', '/api/pokemons', ['json' => [
            'name' => 'Rondoudou',
            'officialPokemonId' => 39,
            'hp' => 90,
            'types' => ['Fée'],
            'imageUrl' => 'should-be-ignored',
        ]]);
        $this->assertResponseStatusCodeSame(201);
        $data = $res->toArray();
        $this->assertArrayHasKey('imageUrl', $data);
        $this->assertStringContainsString('39', $data['imageUrl']);
        $this->assertNotSame('should-be-ignored', $data['imageUrl']);
    }

    public function test_patch_updates_fields_and_recomputes_imageUrl_when_official_id_changes(): void
    {
        $client = static::createClient();

        $res = $client->request('POST', '/api/pokemons', ['json' => [
            'name' => 'Evoli',
            'officialPokemonId' => 133,
            'hp' => 95,
            'types' => ['Normal'],
        ]]);
        $this->assertResponseStatusCodeSame(201);
        $created = $res->toArray();
        $iri = $created['@id'] ?? '/api/pokemons/'.$created['id'];
        $oldImage = $created['imageUrl'] ?? '';

        // Change name and officialPokemonId (should update imageUrl)
        $res = $client->request('PATCH', $iri, [
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => [
                'name' => 'Evoli-Updated',
                'officialPokemonId' => 134,
            ],
        ]);
        $this->assertResponseIsSuccessful();
        $updated = $res->toArray();
        $this->assertSame('Evoli-Updated', $updated['name']);
        $this->assertSame(134, $updated['officialPokemonId']);
        $this->assertArrayHasKey('imageUrl', $updated);
        $this->assertStringContainsString('134', $updated['imageUrl']);
        $this->assertNotSame($oldImage, $updated['imageUrl']);

        // Try to directyl change imageUrl should be ignored
        $res = $client->request('PATCH', $iri, [
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => [
                'imageUrl' => 'client-value-ignored'
            ],
        ]);
        $this->assertResponseIsSuccessful();
        $patched = $res->toArray();
        $this->assertNotSame('client-value-ignored', $patched['imageUrl']);
        $this->assertStringContainsString('134', $patched['imageUrl']);
    }

    public function test_patch_rejects_invalid_values_with_422_validation_errors(): void
    {
        $client = static::createClient();

        $res = $client->request('POST', '/api/pokemons', ['json' => [
            'name' => 'Mew',
            'officialPokemonId' => 151,
            'hp' => 110,
            'types' => ['Psy'],
        ]]);
        $this->assertResponseStatusCodeSame(201);
        $created = $res->toArray();
        $iri = $created['@id'] ?? '/api/pokemons/'.$created['id'];

        // name too short
        $client->request('PATCH', $iri, [
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => ['name' => 'Me'],
        ]);
        $this->assertResponseStatusCodeSame(422);

        // invalid type
        $client->request('PATCH', $iri, [
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => ['types' => ['UnknownType']],
        ]);
        $this->assertResponseStatusCodeSame(422);

        // non positive hp
        $client->request('PATCH', $iri, [
            'headers' => ['Content-Type' => 'application/merge-patch+json'],
            'json' => ['hp' => 0],
        ]);
        $this->assertResponseStatusCodeSame(422);
    }

    public function test_delete_returns_204_and_subsequent_get_returns_404(): void
    {
        $client = static::createClient();

        $res = $client->request('POST', '/api/pokemons', ['json' => [
            'name' => 'Onix',
            'officialPokemonId' => 95,
            'hp' => 120,
            'types' => ['Roche'],
        ]]);
        $this->assertResponseStatusCodeSame(201);
        $created = $res->toArray();
        $iri = $created['@id'] ?? '/api/pokemons/'.$created['id'];

        $client->request('DELETE', $iri);
        $this->assertResponseStatusCodeSame(204);

        $client->request('GET', $iri);
        $this->assertResponseStatusCodeSame(404);
    }
}
