# LinguaNova : école de langues en ligne

Projet réalisé avec **Symfony 8.1** pour le cours « Projet Framework » : site de vente de formations
en ligne (centre de formation linguistique) avec partie publique, espace membre et administration.

## Technologies

| Domaine | Choix |
|---|---|
| Framework | Symfony 8.1, PHP 8.4, Doctrine ORM + Migrations |
| Base de données | MySQL 8 / MariaDB |
| Interface | Twig, Tailwind CSS 4 + daisyUI 5 (`symfonycasts/tailwind-bundle`), Symfony UX Icons (Lucide) |
| Pagination | KnpPaginatorBundle |
| PDF | Dompdf (programme d'un cours, factures) |
| Sécurité | Security bundle (authenticator, rôles, CSRF, limitation des tentatives de connexion), SymfonyCasts Reset Password 

## Fonctionnalités

**Partie publique**
- Accueil : *hero section*, quatre dernières formations et quatre dernières actualités.
- Formations : liste avec catégories (filtre) ; page détail avec onglets (Profil, Détail, Commentaires, Postez un commentaire), info-bulle du prérequis du niveau et téléchargement du programme PDF.
- Commentaires : note en étoiles, note globale du cours, un seul commentaire par membre et par formation.
- Actualités : liste paginée, détail dans une fenêtre modale.
- Contact : formulaire dont le destinataire est un administrateur choisi dans une liste déroulante.
- Inscription, connexion, mot de passe oublié.

**Espace membre** (menu déroulant) : profil, modification du compte (avatar compris), changement de mot de passe, mes inscriptions et factures PDF.

**Panier et inscriptions** (étape facultative) : ajout de formations au panier, validation, annulation.

**Administration** (`ROLE_ADMIN`, layout et partials séparés) : formations (CRUD, afficher/masquer, tri, pagination), utilisateurs (ajout, promotion, activation/désactivation), commentaires (modération avec message à l'auteur), actualités (CRUD), inscriptions (liste, statistiques, annulation).

## Installation

Prérequis : PHP ≥ 8.4 (extensions `intl`, `pdo_mysql`, `mbstring`, `ctype`, `iconv`), Composer, MySQL ou MariaDB.

```bash
# 1. Dépendances
composer install

# 2. Configuration locale : copier .env vers .env.local et adapter DATABASE_URL si besoin
#    (Windows : copy .env .env.local)
cp .env .env.local

# 3. Base de données
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction

# 4. Données de démonstration (ATTENTION : vide les tables avant de les remplir)
php bin/console doctrine:fixtures:load --no-interaction

# 5. Styles Tailwind (le binaire est téléchargé au premier lancement : connexion internet requise)
php bin/console tailwind:build

# 6. Serveur de développement
symfony server:start
# ou, sans Symfony CLI :
php -S 127.0.0.1:8000 -t public
```

Le site est alors disponible sur http://127.0.0.1:8000. Pendant le développement, `php bin/console tailwind:build --watch` régénère le CSS à chaque modification des templates.

## Comptes de démonstration

Mot de passe de tous les comptes : `123456`

| Rôle           |         E-mail          |
|----------------|-------------------------|
| Administrateur | `admin@linguanova.test` |
| Administrateur | `directeur@linguanova.test` |
| Utilisateur | `marie@linguanova.test` |
| Utilisateur | `lucas@linguanova.test` |
| Utilisateur | `sophie@linguanova.test` |
| Utilisateur | `julien@linguanova.test` |

## E-mails

`MAILER_DSN=null://null` : aucun e-mail n'est réellement envoyé. Pour lire un message (formulaire de contact,
mot de passe oublié), utiliser le Profiler : barre de débogage en bas de page, icône e-mail, ou `/_profiler`
puis l'onglet « E-mails » de la dernière requête.

## Structure du projet

```
src/Entity/        Course, CourseCategory, CourseLevel, User, CourseComment, News, Enrollment, ResetPasswordRequest
src/Repository/    un repository par entité
src/Controller/    contrôleurs publics (Home, Course, News, Contact, Cart, Profile, Registration, Security, ResetPassword)
                   et d'administration (Admin*Controller, préfixe /admin)
src/Form/          types de formulaires (inscription, contact, commentaire, profil, admin...)
src/Security/      AppAuthenticator (connexion), UserChecker (comptes désactivés)
src/EventListener/ LoginSuccessListener (date de dernière connexion)
src/DataFixtures/  données de démonstration
templates/         base.html.twig, partials/, form/ (thème de formulaires), admin/, course/, news/, profile/...
migrations/        historique du schéma de la base
```

## Correspondance avec les consignes

| Étape | Où dans le projet |
|---|---|
| 01 Template, navbar, footer, home, courses, news, contact | `templates/base.html.twig`, `templates/partials/`, `templates/home/`, `templates/course/`, `templates/news/`, `templates/contact/` |
| 02 Base de données (Course, Category, Level, slug) | `src/Entity/`, `migrations/`, slug via `SluggerInterface` dans `AdminCourseController` |
| 03 Détail d'une formation (onglets, tooltip, programme PDF) | `templates/course/show.html.twig` |
| 04 Utilisateurs, login, inscription, profil | `User`, `RegistrationController`, `SecurityController`, `ProfileController`, `templates/profile/` |
| 05 Commentaires (étoiles, note globale) | `CourseComment`, `CourseCommentType`, `templates/course/show.html.twig` |
| 06 Actualités (pagination, modale) | `News`, `NewsController`, `templates/news/` |
| 07 Administration séparée | `templates/admin/` (base + partials), `Admin*Controller` |
| 08 Modération des commentaires | `AdminCommentController` |
| 09 Gestion des actualités | `AdminNewsController` |
| 10 Contact | `ContactController`, `ContactType` |
| 11 Panier et inscriptions (facultatif) | `CartController`, `Enrollment`, `AdminEnrollmentController` |
| 12 Validation, messages flash, sécurité | `src/Form/`, `templates/partials/flashes.html.twig`, `config/packages/security.yaml` |

## Rendu des formulaires

Les champs ne sont pas affichés avec le rendu standard : le thème personnalisé `templates/form/daisyui_theme.html.twig`
(déclaré dans `config/packages/twig.yaml`, clé `form_themes`) applique les classes daisyUI, gère les libellés, les
aides, les erreurs et les cases à cocher. Les templates utilisent `form_start`, `form_row`, `form_widget`, `form_end`,
et un rendu manuel (`form_widget`, `form.xxx.vars.label`) là où la mise en page l'exige (par exemple l'aperçu de l'image
actuelle dans les pages de modification).


## Remarques et limites

- Les images et les programmes PDF sont envoyés avec le composant Form (`FileType`) et gérés via un service dédié (`App\Service\FileUploader`, dossier `public/uploads/`), sans VichUploaderBundle.
- Mots de passe de démonstration volontairement simples : projet pédagogique.
- Le fichier `.env` contient la configuration locale par défaut (MySQL, utilisateur `root`) ; les réglages propres à une
  machine vont dans `.env.local`, ignoré par Git.