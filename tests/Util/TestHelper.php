<?php
namespace App\Tests\Util;

use ApiPlatform\Symfony\Bundle\Test\Client as ApiClient;
use Doctrine\ORM\EntityManagerInterface;

final class TestHelper
{
    public static function em(ApiClient $client): EntityManagerInterface
    {
        $kernelBrowser = $client->getKernelBrowser();

        /** @var EntityManagerInterface $em */
        $em = $kernelBrowser->getContainer()->get('doctrine')->getManager();

        return $em;
    }

    public static function persistAndFlush(ApiClient $client, object ...$entities): void
    {
        $em = self::em($client);
        foreach ($entities as $entity) {
            $em->persist($entity);
        }
        $em->flush();
    }
}
