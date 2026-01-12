<?php
namespace App\Tests\Api;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\Tests\Util\JwtHelper;
use App\Tests\Util\TestHelper;
use App\Entity\User;

class UserTest extends ApiTestCase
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

    public function test_get_users_collection_and_item_expose_expected_fields_without_sensitive_data(): void
    {
        $client = static::createClient();

        // Seed two users via API
        $client->request('POST', '/api/users', ['json' => [
            'login' => 'corentin',
            'plainPassword' => 'StrongP4ssword1',
            'emailAddress' => 'corentin@example.com',
        ]]);
        $this->assertResponseStatusCodeSame(201);

        $client->request('POST', '/api/users', ['json' => [
            'login' => 'sacha',
            'plainPassword' => 'AnotherP4ssw0rd',
            'emailAddress' => 'ash@example.com',
        ]]);
        $this->assertResponseStatusCodeSame(201);

        // GET collection
        $response = $client->request('GET', '/api/users');
        $this->assertResponseIsSuccessful();
        $data = $response->toArray();
        $members = $this->getCollectionMembers($data);
        $this->assertGreaterThanOrEqual(2, count($members));

        $first = $members[0];
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('login', $first);
        $this->assertArrayHasKey('emailAddress', $first);
        // Sensitive fields must not be present in read response
        $this->assertArrayNotHasKey('plainPassword', $first);
        $this->assertArrayNotHasKey('password', $first);

        // GET item
        $userIri = $members[0]['@id'] ?? '/api/users/'.$members[0]['id'];
        $item = $client->request('GET', $userIri)->toArray();
        $this->assertArrayHasKey('login', $item);
        $this->assertArrayHasKey('emailAddress', $item);
        $this->assertArrayNotHasKey('plainPassword', $item);
        $this->assertArrayNotHasKey('password', $item);
    }

    public function test_post_user_creates_account_hashes_password_and_hides_sensitive_fields(): void
    {
        $client = static::createClient();

        $res = $client->request('POST', '/api/users', ['json' => [
            'login' => 'misty',
            'plainPassword' => 'Sup3rStr0ngP@ss',
            'emailAddress' => 'misty@example.com',
        ]]);
        $this->assertResponseStatusCodeSame(201);
        $data = $res->toArray();
        // Sensitive fields must not appear in the response
        $this->assertArrayNotHasKey('plainPassword', $data);
        $this->assertArrayNotHasKey('password', $data);

        // assert that password has been hashed in the database
        $em = TestHelper::em($client);
        $repo = $em->getRepository(User::class);
        $user = $repo->findOneBy(['login' => 'misty']);
        $this->assertNotNull($user);
        $this->assertNotNull($user->getPassword());
        $this->assertNotSame('Sup3rStr0ngP@ss', $user->getPassword());
    }

    public function test_post_user_validation_errors_return_422_for_login_plainPassword_and_emailAddress(): void
    {
        $client = static::createClient();

        // Login too short
        $client->request('POST', '/api/users', ['json' => [
            'login' => 'ab',
            'plainPassword' => 'ValidP4ssword',
            'emailAddress' => 'valid@example.com',
        ]]);
        $this->assertResponseStatusCodeSame(422);

        // Plain password not meeting length/regex
        $client->request('POST', '/api/users', ['json' => [
            'login' => 'validlogin',
            'plainPassword' => 'short',
            'emailAddress' => 'valid2@example.com',
        ]]);
        $this->assertResponseStatusCodeSame(422);

        // Email invalid
        $client->request('POST', '/api/users', ['json' => [
            'login' => 'anotherlogin',
            'plainPassword' => 'ValidP4ssword',
            'emailAddress' => 'not-an-email',
        ]]);
        $this->assertResponseStatusCodeSame(422);
    }

    public function test_post_user_unique_login_and_email_address_are_enforced_with_422(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/users', ['json' => [
            'login' => 'brock',
            'plainPassword' => 'ValidP4ssword1',
            'emailAddress' => 'brock@example.com',
        ]]);
        $this->assertResponseStatusCodeSame(201);

        // Duplicate login
        $client->request('POST', '/api/users', ['json' => [
            'login' => 'brock',
            'plainPassword' => 'AnotherValidP4ss',
            'emailAddress' => 'brock2@example.com',
        ]]);
        $this->assertResponseStatusCodeSame(422);

        // Duplicate email
        $client->request('POST', '/api/users', ['json' => [
            'login' => 'brock2',
            'plainPassword' => 'AnotherValidP4ss',
            'emailAddress' => 'brock@example.com',
        ]]);
        $this->assertResponseStatusCodeSame(422);
    }

    public function test_jwt_auth_success_returns_token_and_wrong_password_returns_401(): void
    {
        $client = static::createClient();

        // Create user
        $client->request('POST', '/api/users', ['json' => [
            'login' => 'jwtuser',
            'plainPassword' => 'ValidP4ssForJwt',
            'emailAddress' => 'jwtuser@example.com',
        ]]);
        $this->assertResponseStatusCodeSame(201);

        // Successful auth
        $token = JwtHelper::obtainToken($client, 'jwtuser', 'ValidP4ssForJwt');
        $this->assertNotEmpty($token);

        // Wrong password
        $response = $client->request('POST', '/api/auth', [
            'json' => [
                'login' => 'jwtuser',
                'password' => 'WrongPassword',
            ],
        ]);
        $this->assertSame(401, $response->getStatusCode());
    }

    public function test_patch_user_requires_correct_current_plain_password_and_ignores_password_field(): void
    {
        $client = static::createClient();

        // Create user
        $client->request('POST', '/api/users', ['json' => [
            'login' => 'updatable',
            'plainPassword' => 'Updat3AbleP4ss',
            'emailAddress' => 'updatable@example.com',
        ]]);
        $this->assertResponseStatusCodeSame(201);

        // Obtain token for that user
        $token = JwtHelper::obtainToken($client, 'updatable', 'Updat3AbleP4ss');

        // Fetch the user's IRI
        $list = $client->request('GET', '/api/users')->toArray();
        $members = $this->getCollectionMembers($list);
        $iri = null;
        foreach ($members as $m) {
            if (($m['login'] ?? '') === 'updatable') {
                $iri = $m['@id'] ?? '/api/users/'.$m['id'];
                break;
            }
        }
        $this->assertNotNull($iri, 'Updatable user IRI not found');

        // Attempt PATCH with wrong currentPlainPassword should return a validation error
        $response = $client->request('PATCH', $iri, [
            'headers' => [
                'Content-Type' => 'application/merge-patch+json',
                'Authorization' => 'Bearer '.$token,
            ],
            'json' => [
                'emailAddress' => 'newmail@example.com',
                'currentPlainPassword' => 'WrongP4ss',
                // Trying to set password directly must be ignored
                'password' => 'ShouldNotBeWritable',
            ],
        ]);
        $this->assertTrue(in_array($response->getStatusCode(), [400, 422]), 'Expected 400/422 validation error when currentPlainPassword is wrong');

        // Attempt PATCH with correct currentPlainPassword
        $response = $client->request('PATCH', $iri, [
            'headers' => [
                'Content-Type' => 'application/merge-patch+json',
                'Authorization' => 'Bearer '.$token,
            ],
            'json' => [
                'emailAddress' => 'newmail@example.com',
                'currentPlainPassword' => 'Updat3AbleP4ss',
                'password' => 'ShouldNotBeWritable',
            ],
        ]);
        $this->assertResponseIsSuccessful();
        $updated = $response->toArray();
        // assert updated email
        $this->assertSame('newmail@example.com', $updated['emailAddress']);
        $this->assertArrayNotHasKey('password', $updated);
        $this->assertArrayNotHasKey('plainPassword', $updated);
    }
}
