<?php

namespace App\DataFixtures;

use App\Entity\Article;
use App\Entity\Category;
use App\Entity\Event;
use App\Entity\ForumPost;
use App\Entity\ForumTopic;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        // 1. Utilisateurs (Admin + 2 Clients)
        $admin = new User();
        $admin->setEmail('admin@communityhub.local')
            ->setFullName('Administrateur CommunityHub')
            ->setUsername('admin_ch')
            ->setRoles(['ROLE_ADMIN'])
            ->setBio('Responsable de la plateforme et modérateur principal.')
            ->setPassword($this->passwordHasher->hashPassword($admin, 'Admin1234!'));
        $manager->persist($admin);

        $alice = new User();
        $alice->setEmail('alice@communityhub.local')
            ->setFullName('Alice Martin')
            ->setUsername('alice_dev')
            ->setBio('Développeuse PHP/Symfony passionnée par la sécurité web.')
            ->setPassword($this->passwordHasher->hashPassword($alice, 'Client1234!'));
        $manager->persist($alice);

        $bob = new User();
        $bob->setEmail('bob@communityhub.local')
            ->setFullName('Bob Dupont')
            ->setUsername('bob_sec')
            ->setBio('Étudiant en cybersécurité et architecture cloud.')
            ->setPassword($this->passwordHasher->hashPassword($bob, 'Client1234!'));
        $manager->persist($bob);

        // 2. Catégories
        $categoriesData = [
            ['Développement Web', 'developpement-web', 'Symfony, PHP, JavaScript et architectures modernes.', 'primary', 'bi-code-slash'],
            ['Cybersécurité', 'cybersecurite', 'OWASP Top 10, audits, chiffrement et bonnes pratiques.', 'danger', 'bi-shield-lock'],
            ['DevOps & Cloud', 'devops-cloud', 'Docker, CI/CD, Linux et déploiement en production.', 'info', 'bi-hdd-network'],
            ['UI/UX Design', 'ui-ux-design', 'Accessibilité, responsive design et systèmes de design.', 'success', 'bi-palette'],
            ['IA & Data', 'ia-data', 'Bases de données relationnelles, SQL et intelligence artificielle.', 'warning', 'bi-cpu'],
        ];

        $categories = [];
        foreach ($categoriesData as [$name, $slug, $desc, $color, $icon]) {
            $cat = (new Category())
                ->setName($name)
                ->setSlug($slug)
                ->setDescription($desc)
                ->setColor($color)
                ->setIcon($icon);
            $manager->persist($cat);
            $categories[$slug] = $cat;
        }

        // 3. Articles de Blog
        $articlesData = [
            [
                'Sécuriser une application Symfony contre l\'OWASP Top 10',
                'securiser-symfony-owasp-top-10',
                'Découvrez comment protéger efficacement vos routes, formulaires et requêtes Doctrine contre les failles les plus critiques.',
                "La sécurité d'une application web repose sur une défense en profondeur.\n\n1. Injections SQL : utilisez toujours Doctrine ORM avec des paramètres nommés.\n2. XSS : profitez de l'échappement automatique de Twig et évitez |raw sur les données utilisateur.\n3. CSRF : activez les jetons CSRF sur tous les formulaires et actions destructives.\n4. Contrôle d'accès : utilisez les Voters Symfony pour isoler les ressources par utilisateur.",
                'cybersecurite',
                Article::STATUS_PUBLISHED,
                142,
            ],
            [
                'Bien structurer ses entités Doctrine et relations',
                'structurer-entites-doctrine-relations',
                'Guide pratique sur les cardinalités OneToMany, ManyToOne et les contraintes d\'intégrité avec MariaDB.',
                "Une base de données bien modélisée est la clé d'un projet maintenable.\n\nAvant d'écrire vos entités, tracez votre diagramme UML et vérifiez chaque cardinalité. Pensez à configurer orphanRemoval et onDelete='CASCADE' uniquement lorsque la composition métier le justifie.",
                'developpement-web',
                Article::STATUS_PUBLISHED,
                98,
            ],
            [
                'Déployer Symfony avec Docker Compose et Apache',
                'deployer-symfony-docker-compose',
                'Mettez en place un environnement reproductible avec PHP 8.3, MariaDB et des en-têtes HTTP sécurisés.',
                "Docker Compose permet à toute équipe de travailler sur le même environnement.\n\nPensez à désactiver l'exécution PHP dans public/uploads via Apache et à conserver vos secrets dans .env.local en dehors de Git.",
                'devops-cloud',
                Article::STATUS_PUBLISHED,
                76,
            ],
            [
                'Concevoir un Dashboard Bootstrap 5 clair et responsive',
                'concevoir-dashboard-bootstrap-5',
                'Bonnes pratiques UI/UX pour présenter des statistiques métier et des tableaux lisibles sur mobile et desktop.',
                "Un bon tableau de bord met en avant les indicateurs essentiels sans surcharger l'utilisateur.\n\nUtilisez des cartes KPI contrastées, des badges de statut cohérents et des tableaux responsives.",
                'ui-ux-design',
                Article::STATUS_PUBLISHED,
                54,
            ],
            [
                'Validation sécurisée des uploads de fichiers en PHP',
                'validation-uploads-fichiers-php',
                'Pourquoi ne jamais faire confiance à l\'extension client et comment vérifier le type MIME réel.',
                "L'upload de fichiers est un vecteur d'attaque classique.\n\nVérifiez le MIME type réel avec finfo/Symfony MimeTypes, renommez le fichier avec random_bytes() et limitez la taille maximale.",
                'cybersecurite',
                Article::STATUS_DRAFT,
                12,
            ],
        ];

        foreach ($articlesData as [$title, $slug, $summary, $content, $catSlug, $status, $views]) {
            $article = (new Article())
                ->setTitle($title)
                ->setSlug($slug)
                ->setSummary($summary)
                ->setContent($content)
                ->setCategory($categories[$catSlug])
                ->setAuthor($admin)
                ->setStatus($status);
            for ($i = 0; $i < $views; $i++) {
                $article->incrementViewsCount();
            }
            $manager->persist($article);
        }

        // 4. Sujets et réponses du Forum
        $topic1 = (new ForumTopic())
            ->setTitle('Comment implémenter un Voter Symfony pour isoler les réservations ?')
            ->setSlug('voter-symfony-isoler-reservations')
            ->setContent("Bonjour à tous,\n\nJe souhaite m'assurer qu'un utilisateur connecté ne puisse consulter ou annuler que ses propres réservations. Quelle est l'approche la plus propre avec Symfony Security ?")
            ->setCategory($categories['cybersecurite'])
            ->setAuthor($alice)
            ->setStatus(ForumTopic::STATUS_RESOLVED)
            ->setIsPinned(true);
        $manager->persist($topic1);

        $post1 = (new ForumPost())
            ->setTopic($topic1)
            ->setAuthor($admin)
            ->setIsSolution(true)
            ->setContent("Crée un ReservationVoter qui étend Voter. Dans voteOnAttribute(), vérifie que \$reservation->getUser() === \$user (ou que l'utilisateur possède ROLE_ADMIN).");
        $manager->persist($post1);

        $topic2 = (new ForumTopic())
            ->setTitle('Erreur de migration Doctrine avec MariaDB 10.11')
            ->setSlug('erreur-migration-doctrine-mariadb')
            ->setContent("Salut la communauté, quel format de serverVersion faut-il renseigner dans DATABASE_URL pour MariaDB 10.11 ?")
            ->setCategory($categories['devops-cloud'])
            ->setAuthor($bob)
            ->setStatus(ForumTopic::STATUS_OPEN);
        $manager->persist($topic2);

        $post2 = (new ForumPost())
            ->setTopic($topic2)
            ->setAuthor($alice)
            ->setContent("Tu peux utiliser ?serverVersion=10.11.2-MariaDB&charset=utf8mb4 dans ton .env.local.");
        $manager->persist($post2);

        // 5. Ateliers / Événements (Services réservables)
        $now = new \DateTimeImmutable();
        $eventsData = [
            [
                'Atelier Pratique : Audit de sécurité OWASP sur Symfony',
                'atelier-audit-securite-owasp-symfony',
                'Session interactive de 3 heures pour identifier et corriger les failles SQLi, XSS, CSRF et IDOR sur une application réelle.',
                'Campus Tech — Salle B204',
                false,
                $now->modify('+7 days')->setTime(14, 0),
                $now->modify('+7 days')->setTime(17, 0),
                25,
                '29.00',
                true,
                'cybersecurite',
            ],
            [
                'Webinaire : Architecture MVC & Doctrine ORM avancé',
                'webinaire-architecture-mvc-doctrine',
                'Optimisez vos requêtes DQL, évitez le problème N+1 et structurez vos services Symfony selon les principes SOLID.',
                'En ligne (Visioconférence Jitsi)',
                true,
                $now->modify('+12 days')->setTime(18, 30),
                $now->modify('+12 days')->setTime(20, 30),
                50,
                '0.00',
                true,
                'developpement-web',
            ],
            [
                'Bootcamp Docker & CI/CD pour projets PHP',
                'bootcamp-docker-cicd-php',
                'Apprenez à conteneuriser votre application Symfony, gérer MariaDB et automatiser vos tests PHPUnit.',
                'En ligne (Zoom)',
                true,
                $now->modify('+18 days')->setTime(9, 30),
                $now->modify('+18 days')->setTime(12, 30),
                30,
                '45.00',
                true,
                'devops-cloud',
            ],
            [
                'Design System & Accessibilité avec Bootstrap 5',
                'design-system-accessibilite-bootstrap-5',
                'Créez des interfaces modernes, accessibles (RGAA/WCAG) et parfaitement responsives pour vos applications web.',
                'Espace Coworking Central — Lyon',
                false,
                $now->modify('+25 days')->setTime(14, 0),
                $now->modify('+25 days')->setTime(17, 0),
                15,
                '19.00',
                true,
                'ui-ux-design',
            ],
            [
                'Introduction aux requêtes SQL sécurisées & Indexation',
                'introduction-sql-securise-indexation',
                'Atelier terminé — support disponible prochainement sur le blog.',
                'En ligne',
                true,
                $now->modify('-10 days')->setTime(18, 0),
                $now->modify('-10 days')->setTime(20, 0),
                40,
                '0.00',
                false,
                'ia-data',
            ],
        ];

        $events = [];
        foreach ($eventsData as [$title, $slug, $desc, $loc, $online, $start, $end, $cap, $price, $avail, $catSlug]) {
            $event = (new Event())
                ->setTitle($title)
                ->setSlug($slug)
                ->setDescription($desc)
                ->setLocation($loc)
                ->setIsOnline($online)
                ->setStartAt($start)
                ->setEndAt($end)
                ->setCapacity($cap)
                ->setPrice($price)
                ->setIsAvailable($avail)
                ->setCategory($categories[$catSlug]);
            $manager->persist($event);
            $events[$slug] = $event;
        }

        // 6. Réservations de démonstration
        $res1 = (new Reservation())
            ->setUser($alice)
            ->setEvent($events['atelier-audit-securite-owasp-symfony'])
            ->setSeats(2)
            ->setTotalAmount('58.00')
            ->setStatus(Reservation::STATUS_CONFIRMED)
            ->setNotes('Participation avec un collègue.');
        $manager->persist($res1);

        $res2 = (new Reservation())
            ->setUser($alice)
            ->setEvent($events['webinaire-architecture-mvc-doctrine'])
            ->setSeats(1)
            ->setTotalAmount('0.00')
            ->setStatus(Reservation::STATUS_PENDING);
        $manager->persist($res2);

        $res3 = (new Reservation())
            ->setUser($bob)
            ->setEvent($events['bootcamp-docker-cicd-php'])
            ->setSeats(1)
            ->setTotalAmount('45.00')
            ->setStatus(Reservation::STATUS_CONFIRMED);
        $manager->persist($res3);

        $res4 = (new Reservation())
            ->setUser($bob)
            ->setEvent($events['design-system-accessibilite-bootstrap-5'])
            ->setSeats(1)
            ->setTotalAmount('19.00')
            ->setStatus(Reservation::STATUS_CANCELLED);
        $manager->persist($res4);

        $manager->flush();
    }
}
