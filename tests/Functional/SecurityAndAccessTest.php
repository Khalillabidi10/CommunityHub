<?php

namespace App\Tests\Functional;

use App\Repository\EventRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SecurityAndAccessTest extends WebTestCase
{
    public function testPublicRoutesAndSecurityHeaders(): void
    {
        $client = static::createClient();

        foreach (['/', '/blog', '/forum', '/ateliers', '/connexion', '/inscription'] as $url) {
            $client->request('GET', $url);
            $this->assertResponseIsSuccessful(sprintf('La route %s doit retourner 200.', $url));
            $this->assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
            $this->assertResponseHeaderSame('X-Frame-Options', 'SAMEORIGIN');
        }
    }

    public function testAnonymousUserIsRedirectedFromProtectedRoutes(): void
    {
        $client = static::createClient();

        foreach (['/admin', '/mon-compte', '/mon-compte/reservations', '/forum/nouveau'] as $url) {
            $client->request('GET', $url);
            $this->assertResponseRedirects('/connexion');
        }
    }

    public function testClientCannotAccessAdminDashboard(): void
    {
        $client = static::createClient();
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'alice@communityhub.local']);
        $this->assertNotNull($user);

        $client->loginUser($user);
        $client->request('GET', '/admin');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testClientCannotAccessAnotherUsersReservation(): void
    {
        $client = static::createClient();
        $userRepo = static::getContainer()->get(UserRepository::class);
        $resRepo = static::getContainer()->get(ReservationRepository::class);

        $alice = $userRepo->findOneBy(['email' => 'alice@communityhub.local']);
        $bob = $userRepo->findOneBy(['email' => 'bob@communityhub.local']);
        $this->assertNotNull($alice);
        $this->assertNotNull($bob);

        $bobReservations = $resRepo->findByUser($bob);
        $this->assertNotEmpty($bobReservations);
        $bobReservation = $bobReservations[0];

        $client->loginUser($alice);
        $client->request('GET', '/reservations/' . $bobReservation->getId());
        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdminCanAccessDashboardAndManageEntities(): void
    {
        $client = static::createClient();
        $admin = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'admin@communityhub.local']);
        $this->assertNotNull($admin);

        $client->loginUser($admin);
        $client->request('GET', '/admin');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Tableau de bord');

        $client->request('GET', '/admin/ateliers');
        $this->assertResponseIsSuccessful();

        $client->request('GET', '/admin/reservations');
        $this->assertResponseIsSuccessful();
    }

    public function testRegistrationValidationRejectsWeakPassword(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/inscription');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('S\'inscrire')->form([
            'registration_form[fullName]' => 'Test User',
            'registration_form[username]' => 'test_weak_' . bin2hex(random_bytes(2)),
            'registration_form[email]' => 'weak_' . bin2hex(random_bytes(2)) . '@communityhub.local',
            'registration_form[plainPassword][first]' => 'weak',
            'registration_form[plainPassword][second]' => 'weak',
        ]);

        $client->submit($form);
        $this->assertResponseStatusCodeSame(422);
    }

    public function testClientCanCreateReservationOnBookableEvent(): void
    {
        $client = static::createClient();
        $alice = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'alice@communityhub.local']);
        $event = static::getContainer()->get(EventRepository::class)->findOneBy(['slug' => 'atelier-audit-securite-owasp-symfony']);

        $this->assertNotNull($alice);
        $this->assertNotNull($event);

        $client->loginUser($alice);
        $crawler = $client->request('GET', '/ateliers/' . $event->getSlug());
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Confirmer ma réservation')->form([
            'reservation[seats]' => 1,
            'reservation[notes]' => 'Test fonctionnel PHPUnit',
        ]);
        $client->submit($form);
        $this->assertResponseRedirects();
    }
}
