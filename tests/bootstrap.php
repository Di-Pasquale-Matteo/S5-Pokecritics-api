<?php

use App\Kernel;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (file_exists(dirname(__DIR__).'/.env.test')) {
    (new Dotenv())->loadEnv(dirname(__DIR__).'/.env.test');
}

$kernel = new Kernel('test', true);
$kernel->boot();

$em = $kernel->getContainer()->get('doctrine')->getManager();
$em->getConnection()->executeStatement('PRAGMA foreign_keys = ON;');

$metadata = $em->getMetadataFactory()->getAllMetadata();

if (!empty($metadata)) {
    $tool = new SchemaTool($em);
    $tool->dropSchema($metadata);
    $tool->createSchema($metadata);
}

