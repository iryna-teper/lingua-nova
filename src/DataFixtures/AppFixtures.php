<?php

namespace App\DataFixtures;

use App\Entity\Course;
use App\Entity\CourseCategory;
use App\Entity\CourseComment;
use App\Entity\CourseLevel;
use App\Entity\Enrollment;
use App\Entity\News;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $hasher,
        private SluggerInterface $slugger
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        //Niveaux de cours (CourseLevel)
        $levels = [
            'beginner' => (new CourseLevel())
                ->setName('Débutant')
                ->setPrerequisite('Aucun prérequis. Idéal pour commencer à apprendre une langue.'),
            'intermediate' => (new CourseLevel())
                ->setName('Intermédiaire')
                ->setPrerequisite('Connaître les bases et pouvoir comprendre des phrases simples.'),
            'advanced' => (new CourseLevel())
                ->setName('Avancé')
                ->setPrerequisite('Avoir un niveau intermédiaire et vouloir communiquer avec aisance.'),
        ];
        foreach ($levels as $level) {
            $manager->persist($level);
        }

        //Catégories de cours 
        $categoryData = [
            'english-adults' => [
                'name' => 'Anglais pour adultes',
                'description' => 'Cours d’anglais en ligne pour voyager, travailler et communiquer au quotidien.',
                'image' => 'english.svg',
            ],
            'english-children' => [
                'name' => 'Anglais pour enfants et ados',
                'description' => 'Un apprentissage ludique et progressif adapté aux enfants et aux adolescents.',
                'image' => 'children.svg',
            ],
            'spanish' => [
                'name' => 'Espagnol',
                'description' => 'Apprenez l’espagnol pour voyager, échanger et découvrir les cultures hispanophones.',
                'image' => 'spanish.svg',
            ],
            'french' => [
                'name' => 'Français langue étrangère',
                'description' => 'Des cours de français langue étrangère pour progresser à tous les niveaux.',
                'image' => 'french.svg',
            ],
        ];

        $categories = [];
        foreach ($categoryData as $key => $data) {
            $category = (new CourseCategory())
                ->setName($data['name'])
                ->setSlug($this->slugger->slug($data['name'])->lower()->toString())
                ->setDescription($data['description'])
                ->setImage($data['image']);
            $manager->persist($category);
            $categories[$key] = $category;
        }

        //Cours (Course) avec modules, inscriptions et avis
        $courseData = [
            [
                'name' => 'Anglais conversationnel pour adultes',
                'category' => 'english-adults',
                'level' => 'beginner',
                'description' => 'Prenez confiance et échangez en anglais dans les situations de tous les jours.',
                'duration' => '8 semaines',
                'price' => 89,
                'image' => 'english.svg',
                'program' => 'programme-anglais-adultes.pdf',
                'created' => '-1 day',
                'modules' => ['Se présenter et faire connaissance', 'Poser des questions et répondre', 'Parler de ses habitudes et de ses loisirs', 'Comprendre des conversations courantes'],
            ],
            [
                'name' => 'Anglais professionnel : réunions et e-mails',
                'category' => 'english-adults',
                'level' => 'intermediate',
                'description' => 'Communiquez avec clarté en anglais au travail, par écrit comme à l’oral.',
                'duration' => '10 semaines',
                'price' => 149,
                'image' => 'english.svg',
                'program' => 'programme-anglais-adultes.pdf',
                'created' => '-5 days',
                'modules' => ['Rédiger des e-mails professionnels', 'Participer à une réunion', 'Présenter une idée ou un projet', 'Enrichir son vocabulaire métier'],
            ],
            [
                'name' => 'Anglais pratique pour voyager',
                'category' => 'english-adults',
                'level' => 'beginner',
                'description' => 'Préparez vos voyages avec les phrases essentielles pour vous débrouiller partout.',
                'duration' => '6 semaines',
                'price' => 69,
                'image' => 'english.svg',
                'program' => 'programme-anglais-adultes.pdf',
                'created' => '-6 days',
                'modules' => ['À l’aéroport et dans les transports', 'Réserver un hébergement', 'Commander au restaurant', 'Demander son chemin et gérer les imprévus'],
            ],
            [
                'name' => 'English Club : anglais ludique, 7–10 ans',
                'category' => 'english-children',
                'level' => 'beginner',
                'description' => 'Une première découverte de l’anglais par les histoires, les jeux et les chansons.',
                'duration' => '12 semaines',
                'price' => 99,
                'image' => 'children.svg',
                'program' => 'programme-anglais-enfants.pdf',
                'created' => '-2 days',
                'modules' => ['Saluer et se présenter', 'Les couleurs, les nombres et les animaux', 'La famille et les objets du quotidien', 'Petites histoires et chansons en anglais'],
            ],
            [
                'name' => 'English Club : conversation, 11–14 ans',
                'category' => 'english-children',
                'level' => 'intermediate',
                'description' => 'Pratiquez l’anglais avec des activités interactives adaptées aux adolescents.',
                'duration' => '10 semaines',
                'price' => 109,
                'image' => 'children.svg',
                'program' => 'programme-anglais-enfants.pdf',
                'created' => '-7 days',
                'modules' => ['Parler de ses passions et de son quotidien', 'Décrire une personne et un lieu', 'Comprendre des dialogues courts', 'Raconter une expérience simplement'],
            ],
            [
                'name' => 'Anglais renforcé pour adolescents, 15–17 ans',
                'category' => 'english-children',
                'level' => 'advanced',
                'description' => 'Gagnez en aisance à l’oral et consolidez vos acquis pour les études.',
                'duration' => '12 semaines',
                'price' => 139,
                'image' => 'children.svg',
                'program' => 'programme-anglais-enfants.pdf',
                'created' => '-8 days',
                'modules' => ['Argumenter et exprimer son opinion', 'Comprendre des documents audio', 'Rédiger des textes structurés', 'Réviser grammaire et vocabulaire'],
            ],
            [
                'name' => 'Espagnol débutant : premiers échanges',
                'category' => 'spanish',
                'level' => 'beginner',
                'description' => 'Apprenez les bases de l’espagnol et commencez à échanger dès les premières leçons.',
                'duration' => '8 semaines',
                'price' => 89,
                'image' => 'spanish.svg',
                'program' => 'programme-espagnol.pdf',
                'created' => '-3 days',
                'modules' => ['Prononciation et expressions courantes', 'Se présenter et parler de sa famille', 'Nombres, dates et horaires', 'Commander et poser des questions'],
            ],
            [
                'name' => 'Espagnol du voyage et de la vie quotidienne',
                'category' => 'spanish',
                'level' => 'intermediate',
                'description' => 'Enrichissez votre espagnol pour voyager et participer à des conversations courantes.',
                'duration' => '9 semaines',
                'price' => 119,
                'image' => 'spanish.svg',
                'program' => 'programme-espagnol.pdf',
                'created' => '-9 days',
                'modules' => ['Organiser un séjour et réserver', 'Raconter une journée au passé', 'Parler de ses projets', 'Comprendre différents accents'],
            ],
            [
                'name' => 'Espagnol conversation avancée',
                'category' => 'spanish',
                'level' => 'advanced',
                'description' => 'Développez votre fluidité et exprimez des idées nuancées en espagnol.',
                'duration' => '12 semaines',
                'price' => 159,
                'image' => 'spanish.svg',
                'program' => 'programme-espagnol.pdf',
                'created' => '-10 days',
                'modules' => ['Débattre et défendre un point de vue', 'Nuancer ses propos', 'Comprendre podcasts et articles', 'Pratiquer les registres de langue'],
            ],
            [
                'name' => 'Français langue étrangère : niveau A1',
                'category' => 'french',
                'level' => 'beginner',
                'description' => 'Apprenez le français essentiel pour vous présenter et communiquer au quotidien.',
                'duration' => '12 semaines',
                'price' => 129,
                'image' => 'french.svg',
                'program' => 'programme-francais.pdf',
                'created' => '-4 days',
                'modules' => ['Sons et prononciation du français', 'Se présenter et remplir un formulaire', 'Faire des achats et demander un renseignement', 'Construire des phrases simples au présent'],
            ],
            [
                'name' => 'Français langue étrangère : niveau A2',
                'category' => 'french',
                'level' => 'intermediate',
                'description' => 'Progressez à l’oral et à l’écrit pour gagner en autonomie en français.',
                'duration' => '12 semaines',
                'price' => 149,
                'image' => 'french.svg',
                'program' => 'programme-francais.pdf',
                'created' => '-11 days',
                'modules' => ['Raconter des événements passés', 'Décrire son environnement', 'Échanger dans les situations courantes', 'Écrire un message simple et cohérent'],
            ],
            [
                'name' => 'Préparation au DELF B1',
                'category' => 'french',
                'level' => 'advanced',
                'description' => 'Préparez les épreuves du DELF B1 avec une méthode et des entraînements guidés.',
                'duration' => '10 semaines',
                'price' => 179,
                'image' => 'french.svg',
                'program' => 'programme-francais.pdf',
                'created' => '-12 days',
                'modules' => ['Compréhension orale et écrite', 'Rédiger un texte argumentatif', 'Présenter et défendre un point de vue', 'Entraînements aux épreuves du DELF B1'],
            ],
        ];

        $courses = [];
        foreach ($courseData as $index => $data) {
            $course = (new Course())
                ->setName($data['name'])
                ->setSlug($this->slugger->slug($data['name'])->lower()->toString())
                ->setCategory($categories[$data['category']])
                ->setLevel($levels[$data['level']])
                ->setSmallDescription($data['description'])
                ->setFullDescription($data['description'] . "\n\nAu programme :\n• " . implode("\n• ", $data['modules']) . "\n\nDes ressources et des exercices à suivre en ligne, à votre rythme.")
                ->setDuration($data['duration'])
                ->setPrice(number_format((float) $data['price'], 2, '.', ''))
                ->setImage($data['image'])
                ->setProgram($data['program'])
                ->setIsPublished(true)
                ->setCreatedAt(new \DateTimeImmutable($data['created']));
            $manager->persist($course);
            $courses[$index + 1] = $course;
        }

        //utilisateurs (User) avec rôles, mots de passe et hachage
        $users = [];
        $userData = [
            'admin' => ['Camille', 'Laurent', 'admin@linguanova.test', 'ROLE_ADMIN', '123456'],
            'director' => ['Antoine', 'Moreau', 'directeur@linguanova.test', 'ROLE_ADMIN', '123456'],
            'marie' => ['Marie', 'Dupont', 'marie@linguanova.test', 'ROLE_USER', '123456'],
            'lucas' => ['Lucas', 'Martin', 'lucas@linguanova.test', 'ROLE_USER', '123456'],
            'sophie' => ['Sophie', 'Bernard', 'sophie@linguanova.test', 'ROLE_USER', '123456'],
            'julien' => ['Julien', 'Petit', 'julien@linguanova.test', 'ROLE_USER', '123456'],
        ];
        foreach ($userData as $key => [$firstName, $lastName, $email, $role, $password]) {
            $user = (new User())
                ->setFirstName($firstName)
                ->setLastName($lastName)
                ->setEmail($email)
                ->setRoles([$role]);
            $user->setPassword($this->hasher->hashPassword($user, $password));
            $manager->persist($user);
            $users[$key] = $user;
        }

        //avis sur les cours (CourseComment) avec notes, contenu et modération
        $comments = [
            [$courses[1], $users['marie'], 5, 'Les activités m’ont aidée à oser parler anglais. Les leçons sont claires et faciles à suivre.'],
            [$courses[1], $users['lucas'], 4, 'Un bon rythme pour reprendre l’anglais. J’aurais aimé encore plus de dialogues.'],
            [$courses[4], $users['sophie'], 5, 'Ma fille adore les histoires et les chansons. Elle apprend de nouveaux mots chaque semaine.'],
            [$courses[7], $users['julien'], 5, 'Une excellente introduction à l’espagnol, avec des exemples très utiles en voyage.'],
        ];
        foreach ($comments as [$course, $user, $rating, $content]) {
            $manager->persist((new CourseComment())
                ->setCourse($course)
                ->setUser($user)
                ->setRating($rating)
                ->setContent($content));
        }

        //avis caché avec message de modération
        $manager->persist((new CourseComment())
            ->setCourse($courses[2])
            ->setUser($users['julien'])
            ->setRating(1)
            ->setContent('Nul, ça ne sert à rien.')
            ->setIsDisabled(true)
            ->setModerationMessage('Merci de reformuler votre avis de façon constructive.'));

        //Inscriptions aux cours et factures (Enrollment)
        $enrollmentsData = [
            [$users['marie'], $courses[1], 'card', '-10 days'],
            [$users['marie'], $courses[4], 'bancontact', '-5 days'],
            [$users['lucas'], $courses[7], 'card', '-3 days'],
            [$users['sophie'], $courses[10], 'bank_transfer', '-1 day'],
        ];
        foreach ($enrollmentsData as $idx => [$user, $course, $method, $paidDate]) {
            $invoiceNumber = sprintf('INV-2026-%04d', $idx + 1);
            $manager->persist((new Enrollment())
                ->setInvoiceNumber($invoiceNumber)
                ->setUser($user)
                ->setCourse($course)
                ->setPrice($course->getPrice())
                ->setStatus('paid')
                ->setPaymentMethod($method)
                ->setPaidAt(new \DateTimeImmutable($paidDate)));
        }

        //actualités (News) avec titre, contenu et date de création
        $newsList = [
            ['LinguaNova ouvre ses cours de langues en ligne', 'Découvrez nos cours d’anglais, d’espagnol et de français langue étrangère. Des parcours pour adultes, enfants et adolescents, conçus pour apprendre à son rythme.', '-1 day'],
            ['Nouveaux cours d’anglais pour les enfants', 'Les cours en ligne English Club accueillent les 7–10 ans et les 11–14 ans avec des jeux, des histoires et des activités de conversation.', '-2 days'],
            ['Préparez le DELF B1 à votre rythme', 'Notre nouveau parcours de français langue étrangère vous accompagne dans la préparation des épreuves écrites et orales du DELF B1.', '-3 days'],
            ['Les programmes de cours sont disponibles en PDF', 'Consultez et téléchargez le programme détaillé de chaque cours pour choisir le parcours qui correspond à vos objectifs.', '-4 days'],
            ['Ateliers de conversation en petits groupes', 'Rejoignez nos sessions hebdomadaires de pratique orale en visioconférence pour gagner en spontanéité en anglais et en espagnol.', '-6 days'],
            ['Inscriptions ouvertes pour la session d’hiver', 'Profitez d’un accompagnement personnalisé et d’un accès illimité aux supports pédagogiques pendant toute la durée de votre formation.', '-8 days'],
        ];
        foreach ($newsList as [$title, $content, $created]) {
            $manager->persist((new News())
                ->setName($title)
                ->setSlug($this->slugger->slug($title)->lower()->toString())
                ->setContent($content)
                ->setCreatedAt(new \DateTimeImmutable($created)));
        }

        $manager->flush();
    }
}