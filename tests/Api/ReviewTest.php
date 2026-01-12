<?php
namespace App\Tests\Api;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\Tests\Util\JwtHelper;

/**
 * Integration tests for the Review subresources.
 *
 * Subresources:
 *  - /api/users/{idUser}/reviews (POST, GET collection, item GET/PATCH/DELETE)
 *  - /api/pokemons/{idPokemon}/reviews (GET collection, item GET/DELETE)
 */
class ReviewTest extends ApiTestCase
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

    private function createUserAndReturnData($client, string $login, string $plain, string $email): array
    {
        $res = $client->request('POST', '/api/users', ['json' => [
            'login'         => $login,
            'plainPassword' => $plain,
            'emailAddress'  => $email,
        ]]);
        $this->assertResponseStatusCodeSame(201);
        return $res->toArray();
    }

    private function createPokemonAndReturnData($client, string $name, int $officialId, int $hp, array $types): array
    {
        $res = $client->request('POST', '/api/pokemons', ['json' => [
            'name'               => $name,
            'officialPokemonId'  => $officialId,
            'hp'                 => $hp,
            'types'              => $types,
        ]]);
        $this->assertResponseStatusCodeSame(201);
        return $res->toArray();
    }

    public function test_get_reviews_by_user_returns_200_and_exposes_subject_fields_and_not_reviewer(): void
    {
        $client = static::createClient();

        // Seed user and pokemon
        $user    = $this->createUserAndReturnData($client, 'u_reader', 'ValidP4ssword', 'reader@example.com');
        $pokemon = $this->createPokemonAndReturnData($client, 'Salameche', 4, 80, ['Feu']);

        // Create one review under user subresource
        $client->request('POST', '/api/users/'.$user['id'].'/reviews', [
            'json' => [
                'subject' => $pokemon['@id'] ?? '/api/pokemons/'.$pokemon['id'],
                'score'   => 7,
                'message' => 'Good pokemon',
            ],
        ]);
        $this->assertResponseStatusCodeSame(201);

        // GET user reviews collection
        $response = $client->request('GET', '/api/users/'.$user['id'].'/reviews');
        $this->assertResponseIsSuccessful();
        $data    = $response->toArray();
        $members = $this->getCollectionMembers($data);
        $this->assertGreaterThanOrEqual(1, count($members));

        $first = $members[0];
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('score', $first);
        $this->assertArrayHasKey('message', $first);
        // Normalization should expose 'subject' (pokemon) part, not 'reviewer'
        $this->assertArrayHasKey('subject', $first);
        $this->assertArrayNotHasKey('reviewer', $first);
    }

    public function test_get_reviews_by_pokemon_returns_200_and_exposes_reviewer_fields_and_not_subject(): void
    {
        $client = static::createClient();

        $user    = $this->createUserAndReturnData($client, 'u_reader2', 'ValidP4ssword', 'reader2@example.com');
        $pokemon = $this->createPokemonAndReturnData($client, 'Carapuce', 7, 75, ['Eau']);

        // Create a review under user subresource
        $client->request('POST', '/api/users/'.$user['id'].'/reviews', [
            'json' => [
                'subject' => $pokemon['@id'] ?? '/api/pokemons/'.$pokemon['id'],
                'score'   => 8,
                'message' => 'Solid water type',
            ],
        ]);
        $this->assertResponseStatusCodeSame(201);

        // GET pokemon reviews collection
        $response = $client->request('GET', '/api/pokemons/'.$pokemon['id'].'/reviews');
        $this->assertResponseIsSuccessful();
        $data    = $response->toArray();
        $members = $this->getCollectionMembers($data);
        $this->assertGreaterThanOrEqual(1, count($members));

        $first = $members[0];
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('score', $first);
        $this->assertArrayHasKey('message', $first);
        // Normalization should expose 'reviewer' (user) part, not 'subject'
        $this->assertArrayHasKey('reviewer', $first);
        $this->assertArrayNotHasKey('subject', $first);
    }

    public function test_post_review_under_user_subresource_with_valid_payload_returns_201_and_links_reviewer_and_subject(): void
    {
        $client = static::createClient();

        // Seed user and obtain JWT
        $user  = $this->createUserAndReturnData($client, 'u_poster', 'ValidP4ssword', 'poster@example.com');
        $token = JwtHelper::obtainToken($client, 'u_poster', 'ValidP4ssword');

        // Seed pokemon
        $pokemon = $this->createPokemonAndReturnData($client, 'Bulbizarre', 1, 120, ['Plante']);

        // POST review under /users/{idUser}/reviews with subject IRI
        $response = $client->request('POST', '/api/users/'.$user['id'].'/reviews', [
            'headers' => [
                'Authorization' => 'Bearer '.$token,
            ],
            'json' => [
                'subject' => $pokemon['@id'] ?? '/api/pokemons/'.$pokemon['id'],
                'score'   => 9,
                'message' => 'Excellent starter',
            ],
        ]);
        $this->assertResponseStatusCodeSame(201);
        $created = $response->toArray();

        $this->assertArrayHasKey('id', $created);
        $this->assertArrayHasKey('score', $created);
        $this->assertArrayHasKey('message', $created);
        // In user subresource, subject should be present
        $this->assertArrayHasKey('subject', $created);
    }

    public function test_post_review_validation_errors_return_422_for_score_message_and_missing_subject(): void
    {
        $client = static::createClient();

        $user   = $this->createUserAndReturnData($client, 'u_validator', 'ValidP4ssword', 'validator@example.com');
        $token  = JwtHelper::obtainToken($client, 'u_validator', 'ValidP4ssword');
        $pokemon = $this->createPokemonAndReturnData($client, 'Rondoudou', 39, 90, ['Fée']);

        $subjectIri = $pokemon['@id'] ?? '/api/pokemons/'.$pokemon['id'];

        // Score below range
        $client->request('POST', '/api/users/'.$user['id'].'/reviews', [
            'headers' => ['Authorization' => 'Bearer '.$token],
            'json' => [
                'subject' => $subjectIri,
                'score'   => -1,
                'message' => 'Too low score',
            ],
        ]);
        $this->assertResponseStatusCodeSame(422);

        // Score above range
        $client->request('POST', '/api/users/'.$user['id'].'/reviews', [
            'headers' => ['Authorization' => 'Bearer '.$token],
            'json' => [
                'subject' => $subjectIri,
                'score'   => 11,
                'message' => 'Too high score',
            ],
        ]);
        $this->assertResponseStatusCodeSame(422);

        // Message too short
        $client->request('POST', '/api/users/'.$user['id'].'/reviews', [
            'headers' => ['Authorization' => 'Bearer '.$token],
            'json' => [
                'subject' => $subjectIri,
                'score'   => 5,
                'message' => 'bad',
            ],
        ]);
        $this->assertResponseStatusCodeSame(422);

        // Missing subject
        $client->request('POST', '/api/users/'.$user['id'].'/reviews', [
            'headers' => ['Authorization' => 'Bearer '.$token],
            'json' => [
                'score'   => 5,
                'message' => 'Missing subject should fail',
            ],
        ]);
        $this->assertResponseStatusCodeSame(422);
    }

    public function test_post_review_unique_reviewer_subject_violation_returns_422(): void
    {
        $client = static::createClient();

        $user   = $this->createUserAndReturnData($client, 'u_unique', 'ValidP4ssword', 'unique@example.com');
        $token  = JwtHelper::obtainToken($client, 'u_unique', 'ValidP4ssword');
        $pokemon   = $this->createPokemonAndReturnData($client, 'Evoli', 133, 95, ['Normal']);
        $subjectIri = $pokemon['@id'] ?? '/api/pokemons/'.$pokemon['id'];

        // First review OK
        $client->request('POST', '/api/users/'.$user['id'].'/reviews', [
            'headers' => ['Authorization' => 'Bearer '.$token],
            'json' => [
                'subject' => $subjectIri,
                'score'   => 6,
                'message' => 'First review',
            ],
        ]);
        $this->assertResponseStatusCodeSame(201);

        // Second review for same (reviewer, subject) must fail
        $client->request('POST', '/api/users/'.$user['id'].'/reviews', [
            'headers' => ['Authorization' => 'Bearer '.$token],
            'json' => [
                'subject' => $subjectIri,
                'score'   => 7,
                'message' => 'Duplicate review',
            ],
        ]);
        $this->assertResponseStatusCodeSame(422);
    }

    public function test_patch_review_updates_score_and_message_and_ignores_reviewer_and_subject_changes(): void
    {
        $client = static::createClient();

        $user   = $this->createUserAndReturnData($client, 'u_editor', 'ValidP4ssword', 'editor@example.com');
        $token  = JwtHelper::obtainToken($client, 'u_editor', 'ValidP4ssword');
        $pokemon = $this->createPokemonAndReturnData($client, 'Bulbizarre', 1, 120, ['Plante']);

        // Create another pokemon to attempt subject change later
        $other = $this->createPokemonAndReturnData($client, 'Carapuce', 7, 75, ['Eau']);

        // Create review
        $created = $client->request('POST', '/api/users/'.$user['id'].'/reviews', [
            'headers' => ['Authorization' => 'Bearer '.$token],
            'json' => [
                'subject' => $pokemon['@id'] ?? '/api/pokemons/'.$pokemon['id'],
                'score'   => 8,
                'message' => 'Initial message',
            ],
        ])->toArray();

        $reviewIri = $created['@id'] ?? '/api/users/'.$user['id'].'/reviews/'.$created['id'];

        // Update score and message (valid update)
        $response = $client->request('PATCH', $reviewIri, [
            'headers' => [
                'Content-Type' => 'application/merge-patch+json',
                'Authorization' => 'Bearer '.$token,
            ],
            'json' => [
                'score'   => 9,
                'message' => 'Updated message',
            ],
        ]);
        $this->assertResponseIsSuccessful();
        $updated = $response->toArray();
        $this->assertSame(9, $updated['score']);
        $this->assertSame('Updated message', $updated['message']);

        // Attempt to change subject or reviewer should be ignored (not in update denormalization context)
        $response = $client->request('PATCH', $reviewIri, [
            'headers' => [
                'Content-Type' => 'application/merge-patch+json',
                'Authorization' => 'Bearer '.$token,
            ],
            'json' => [
                'subject'  => $other['@id'] ?? '/api/pokemons/'.$other['id'],
                'reviewer' => ['/api/users/'.$user['id']],
            ],
        ]);
        $this->assertResponseIsSuccessful();
        $patched = $response->toArray();
        // In user subresource normalization review:pokemon:read, check subject still points to original
        $this->assertArrayHasKey('subject', $patched);
        $subjectIriAfter = is_array($patched['subject']) && isset($patched['subject']['@id'])
            ? $patched['subject']['@id']
            : (is_string($patched['subject']) ? $patched['subject'] : null);
        $this->assertNotNull($subjectIriAfter);
        $expectedSubjectIri = $pokemon['@id'] ?? '/api/pokemons/'.$pokemon['id'];
        $this->assertSame($expectedSubjectIri, $subjectIriAfter, 'Subject must not change on PATCH');
    }

    public function test_patch_review_validation_errors_return_422_for_score_and_message(): void
    {
        $client = static::createClient();

        $user   = $this->createUserAndReturnData($client, 'u_editor2', 'ValidP4ssword', 'editor2@example.com');
        $token  = JwtHelper::obtainToken($client, 'u_editor2', 'ValidP4ssword');
        $pokemon = $this->createPokemonAndReturnData($client, 'Psykokwak', 54, 70, ['Eau']);

        $created = $client->request('POST', '/api/users/'.$user['id'].'/reviews', [
            'headers' => ['Authorization' => 'Bearer '.$token],
            'json' => [
                'subject' => $pokemon['@id'] ?? '/api/pokemons/'.$pokemon['id'],
                'score'   => 5,
                'message' => 'Valid message',
            ],
        ])->toArray();

        $reviewIri = $created['@id'] ?? '/api/users/'.$user['id'].'/reviews/'.$created['id'];

        // Score below range
        $client->request('PATCH', $reviewIri, [
            'headers' => [
                'Content-Type'  => 'application/merge-patch+json',
                'Authorization' => 'Bearer '.$token,
            ],
            'json' => ['score' => -1],
        ]);
        $this->assertResponseStatusCodeSame(422);

        // Message too short
        $client->request('PATCH', $reviewIri, [
            'headers' => [
                'Content-Type'  => 'application/merge-patch+json',
                'Authorization' => 'Bearer '.$token,
            ],
            'json' => ['message' => 'bad'],
        ]);
        $this->assertResponseStatusCodeSame(422);
    }

    public function test_delete_review_via_user_subresource_returns_204_and_subsequent_get_returns_404(): void
    {
        $client = static::createClient();

        $user   = $this->createUserAndReturnData($client, 'u_deleter', 'ValidP4ssword', 'deleter@example.com');
        $token  = JwtHelper::obtainToken($client, 'u_deleter', 'ValidP4ssword');
        $pokemon = $this->createPokemonAndReturnData($client, 'Onix', 95, 120, ['Roche']);

        $created = $client->request('POST', '/api/users/'.$user['id'].'/reviews', [
            'headers' => ['Authorization' => 'Bearer '.$token],
            'json' => [
                'subject' => $pokemon['@id'] ?? '/api/pokemons/'.$pokemon['id'],
                'score'   => 6,
                'message' => 'To be deleted',
            ],
        ])->toArray();

        $reviewIri = $created['@id'] ?? '/api/users/'.$user['id'].'/reviews/'.$created['id'];

        $client->request('DELETE', $reviewIri, [
            'headers' => ['Authorization' => 'Bearer '.$token],
        ]);
        $this->assertResponseStatusCodeSame(204);

        $client->request('GET', $reviewIri);
        $this->assertResponseStatusCodeSame(404);
    }

    public function test_delete_review_via_pokemon_subresource_returns_204_and_subsequent_get_returns_404(): void
    {
        $client = static::createClient();

        $user   = $this->createUserAndReturnData($client, 'u_deleter2', 'ValidP4ssword', 'deleter2@example.com');
        $token  = JwtHelper::obtainToken($client, 'u_deleter2', 'ValidP4ssword');
        $pokemon = $this->createPokemonAndReturnData($client, 'Mimitoss', 48, 60, ['Insecte']);

        $created = $client->request('POST', '/api/users/'.$user['id'].'/reviews', [
            'headers' => ['Authorization' => 'Bearer '.$token],
            'json' => [
                'subject' => $pokemon['@id'] ?? '/api/pokemons/'.$pokemon['id'],
                'score'   => 6,
                'message' => 'Delete via pokemon',
            ],
        ])->toArray();

        $reviewId = $created['id'];
        $client->request('DELETE', '/api/pokemons/'.$pokemon['id'].'/reviews/'.$reviewId, [
            'headers' => ['Authorization' => 'Bearer '.$token],
        ]);
        $this->assertResponseStatusCodeSame(204);

        $client->request('GET', '/api/pokemons/'.$pokemon['id'].'/reviews/'.$reviewId);
        $this->assertResponseStatusCodeSame(404);
    }

    public function test_cascade_delete_on_pokemon_removes_associated_reviews(): void
    {
        $client = static::createClient();

        $user   = $this->createUserAndReturnData($client, 'u_cascade_p', 'ValidP4ssword', 'cascadep@example.com');
        $token  = JwtHelper::obtainToken($client, 'u_cascade_p', 'ValidP4ssword');
        $pokemon = $this->createPokemonAndReturnData($client, 'Dracaufeu', 6, 150, ['Feu']);

        $created = $client->request('POST', '/api/users/'.$user['id'].'/reviews', [
            'headers' => ['Authorization' => 'Bearer '.$token],
            'json' => [
                'subject' => $pokemon['@id'] ?? '/api/pokemons/'.$pokemon['id'],
                'score'   => 10,
                'message' => 'Great',
            ],
        ])->toArray();
        $reviewId = $created['id'];

        // Delete pokemon (should cascade delete the review)
        $client->request('DELETE', $pokemon['@id'] ?? '/api/pokemons/'.$pokemon['id']);
        $this->assertResponseStatusCodeSame(204);

        // Review should be gone in both subresources
        $client->request('GET', '/api/users/'.$user['id'].'/reviews/'.$reviewId);
        $this->assertResponseStatusCodeSame(404);

        $client->request('GET', '/api/pokemons/'.$pokemon['id'].'/reviews/'.$reviewId);
        $this->assertResponseStatusCodeSame(404);
    }

    public function test_cascade_delete_on_user_removes_associated_reviews(): void
    {
        $client = static::createClient();

        $user   = $this->createUserAndReturnData($client, 'u_cascade_u', 'ValidP4ssword', 'cascadeu@example.com');
        $token  = JwtHelper::obtainToken($client, 'u_cascade_u', 'ValidP4ssword');
        $pokemon = $this->createPokemonAndReturnData($client, 'Pikachu', 25, 100, ['Electrik']);

        $created = $client->request('POST', '/api/users/'.$user['id'].'/reviews', [
            'headers' => ['Authorization' => 'Bearer '.$token],
            'json' => [
                'subject' => $pokemon['@id'] ?? '/api/pokemons/'.$pokemon['id'],
                'score'   => 8,
                'message' => 'Will be deleted with user',
            ],
        ])->toArray();
        $reviewId = $created['id'];

        // Delete user (should cascade delete the review)
        $client->request('DELETE', $user['@id'] ?? '/api/users/'.$user['id']);
        $this->assertResponseStatusCodeSame(204);

        // Review should be gone in both subresources
        $client->request('GET', '/api/users/'.$user['id'].'/reviews/'.$reviewId);
        $this->assertResponseStatusCodeSame(404);

        $client->request('GET', '/api/pokemons/'.$pokemon['id'].'/reviews/'.$reviewId);
        $this->assertResponseStatusCodeSame(404);
    }
}
