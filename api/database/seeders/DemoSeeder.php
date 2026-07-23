<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\LessonStatus;
use App\Models\Grade;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Camille Ferrand, prof particulier de sciences, six semaines de cours
 * derrière elle et trois semaines déjà calées.
 *
 * Les créneaux sont hebdomadaires et positionnés relativement à aujourd'hui :
 * deux élèves tombent toujours le jour du seeding pour que le tableau de bord
 * ait de quoi afficher.
 */
class DemoSeeder extends Seeder
{
    private const int WEEKS_BEHIND = 6;

    private const int WEEKS_AHEAD = 3;

    public function run(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Camille',
            'last_name' => 'Ferrand',
            'email' => 'test@example.com',
        ]);

        $grades = Grade::query()->pluck('id', 'name');

        foreach ($this->roster() as $index => $definition) {
            $student = $user->students()->create([
                'first_name' => $definition['first_name'],
                'last_name' => $definition['last_name'],
                'subject' => $definition['subject'],
                'grade_id' => $grades[$definition['grade']],
            ]);

            $this->fillAgenda($student, $definition, $index);
        }
    }

    /**
     * Le créneau hebdomadaire d'un élève, du plus ancien cours au dernier planifié.
     *
     * @param  array<string, mixed>  $definition
     */
    private function fillAgenda(Student $student, array $definition, int $offset): void
    {
        $slot = CarbonImmutable::today()
            ->addDays($definition['day'])
            ->setTimeFromTimeString($definition['time']);

        $reports = self::REPORTS[$definition['topic']];
        $homework = self::HOMEWORK[$definition['topic']];

        foreach (range(0, self::WEEKS_BEHIND + self::WEEKS_AHEAD) as $occurrence) {
            $week = $occurrence - self::WEEKS_BEHIND;
            $startsAt = $slot->addWeeks($week);

            $status = match (true) {
                in_array($week, $definition['cancelled'], true) => LessonStatus::CANCELLED,
                $startsAt->isPast() => LessonStatus::COMPLETED,
                default => LessonStatus::SCHEDULED,
            };

            $lesson = $student->lessons()->create([
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->addMinutes($definition['duration']),
                'notes' => $status === LessonStatus::COMPLETED
                    ? $reports[($offset + $occurrence) % count($reports)]
                    : null,
                'status' => $status,
            ]);

            // Un cours sur trois se termine sans devoir à la maison.
            if ($status === LessonStatus::COMPLETED && $occurrence % 3 !== 2) {
                $lesson->assignments()->create([
                    'description' => $homework[($offset + $occurrence) % count($homework)],
                    'due_at' => $startsAt->addDays(6)->toDateString(),
                ]);
            }
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function roster(): array
    {
        return [
            [
                'first_name' => 'Lucas',
                'last_name' => 'Bertrand',
                'grade' => '3ème',
                'subject' => 'Mathématiques',
                'topic' => 'maths-3e',
                'day' => 0,
                'time' => '17:00',
                'duration' => 60,
                'cancelled' => [-4],
            ],
            [
                'first_name' => 'Inès',
                'last_name' => 'Chevalier',
                'grade' => 'Terminale',
                'subject' => 'Physique-Chimie',
                'topic' => 'physique-terminale',
                'day' => 0,
                'time' => '18:30',
                'duration' => 90,
                'cancelled' => [-2, 2],
            ],
            [
                'first_name' => 'Noah',
                'last_name' => 'Lemoine',
                'grade' => '5ème',
                'subject' => 'Mathématiques',
                'topic' => 'maths-5e',
                'day' => 1,
                'time' => '16:30',
                'duration' => 60,
                'cancelled' => [-5],
            ],
            [
                'first_name' => 'Jade',
                'last_name' => 'Moreau',
                'grade' => '1ère',
                'subject' => 'Mathématiques',
                'topic' => 'maths-1re',
                'day' => 2,
                'time' => '17:30',
                'duration' => 90,
                'cancelled' => [],
            ],
            [
                'first_name' => 'Sofiane',
                'last_name' => 'Benali',
                'grade' => '2nde',
                'subject' => 'Physique-Chimie',
                'topic' => 'physique-2nde',
                'day' => 3,
                'time' => '18:00',
                'duration' => 60,
                'cancelled' => [-1],
            ],
            [
                'first_name' => 'Léa',
                'last_name' => 'Fontaine',
                'grade' => 'Terminale',
                'subject' => 'NSI',
                'topic' => 'nsi',
                'day' => 4,
                'time' => '14:00',
                'duration' => 90,
                'cancelled' => [-3],
            ],
        ];
    }

    /**
     * Comptes rendus de fin de séance, cyclés sur le créneau de chaque élève.
     *
     * @var array<string, array<int, string>>
     */
    private const array REPORTS = [
        'maths-3e' => [
            'Théorème de Thalès. Lucas reconnaît la configuration papillon, mais inverse encore les rapports quand les triangles ne sont pas orientés pareil. Trois exercices refaits en autonomie en fin de séance.',
            "Développement et factorisation. Les identités remarquables sont acquises, en revanche il perd des signes dès qu'il y a un moins devant la parenthèse. À revoir avant le brevet blanc.",
            'Trigonométrie dans le triangle rectangle. Bonne séance, SOHCAHTOA est mémorisé et il choisit le bon rapport sans hésiter. Reste les arrondis et les unités à soigner.',
            "Correction du brevet blanc, 13/20. L'exercice de géométrie a été sauté par manque de temps. On a travaillé l'ordre de traitement des exercices.",
            'Fonctions affines, lecture graphique et coefficient directeur. Lucas confond image et antécédent, on a repris la notation f(x) depuis le début.',
        ],
        'maths-5e' => [
            "Priorités opératoires et nombres relatifs. Noah calcule juste tant qu'il n'y a pas de parenthèses imbriquées, beaucoup d'erreurs de signe sur les soustractions.",
            'Fractions, addition et comparaison. La mise au même dénominateur est comprise, mais il oublie systématiquement de simplifier le résultat.',
            'Symétrie centrale à la règle et au compas. Séance appliquée, tracés propres, il prend confiance en géométrie.',
            "Proportionnalité et pourcentages. Le tableau de proportionnalité est bien utilisé, les problèmes rédigés restent difficiles, il se perd dans l'énoncé.",
            'Correction du contrôle sur les fractions, 11/20. Les erreurs viennent du calcul mental, pas de la méthode. On démarre les prochaines séances par cinq minutes de calcul mental.',
        ],
        'maths-1re' => [
            "Dérivation. Jade applique les formules usuelles sans problème mais bloque sur le produit et le quotient. On a refait la démonstration de (uv)' pour ancrer la formule.",
            "Suites arithmétiques et géométriques. Le terme général est maîtrisé, la difficulté est de reconnaître la nature d'une suite à partir d'une relation de récurrence.",
            'Second degré, discriminant et tableau de signes. Séance efficace, un DS blanc bouclé en 40 minutes avec une seule erreur de signe.',
            "Probabilités conditionnelles. L'arbre pondéré est bien construit mais elle confond P(A sachant B) et P(A inter B). Formule de Bayes reprise pas à pas.",
            "Correction du DS sur la dérivation, 14/20. Les calculs sont justes, les points perdus sont sur la rédaction et l'interprétation graphique du nombre dérivé.",
        ],
        'physique-terminale' => [
            'Oxydoréduction et piles. Inès équilibre correctement les demi-équations, il reste à automatiser le sens de circulation des électrons dans le schéma de la pile.',
            "Cinétique chimique, temps de demi-réaction. La lecture graphique est acquise, l'exploitation d'un tableau d'avancement demande encore beaucoup de temps.",
            "Ondes et interférences. Séance dense. La différence de chemin optique est comprise, la condition d'interférences destructives reste fragile.",
            "Mécanique, deuxième loi de Newton appliquée au mouvement d'un projectile. Bon réflexe sur le bilan des forces, difficultés sur la projection dans le repère.",
            "Correction du bac blanc, 12/20. L'exercice de chimie est réussi, celui de mécanique a coûté cher faute d'avoir posé le repère avant de se lancer.",
        ],
        'physique-2nde' => [
            "Constitution de l'atome et ions monoatomiques. Sofiane maîtrise la structure électronique, il confond encore numéro atomique et nombre de masse.",
            "Mole et concentration. La formule n = m/M est appliquée mécaniquement, on a travaillé sur le sens physique pour éviter les erreurs d'unité.",
            "Réfraction et loi de Snell-Descartes. Séance en TP, mesures propres, l'exploitation graphique a demandé de l'aide.",
            "Mouvement et référentiel. La relativité du mouvement est comprise à l'oral, la rédaction reste imprécise sur le choix du référentiel.",
            "Correction du DS de chimie, 10/20. Les calculs de quantité de matière sont justes, les conversions d'unités font perdre la moitié des points.",
        ],
        'nsi' => [
            'Programmation orientée objet en Python. Léa écrit ses classes proprement, la notion de self reste floue quand on manipule plusieurs instances.',
            'Structures de données, piles et files. Bonne séance, elle a implémenté une pile avec une liste et identifié seule la complexité des opérations.',
            'Bases de données relationnelles et requêtes SQL. Les jointures internes sont acquises, les agrégats avec GROUP BY demandent encore des exemples.',
            'Algorithmes de tri, tri par insertion et tri fusion. Le principe du diviser pour régner est compris, la démonstration de la complexité en n log n a été survolée.',
            "Correction du projet de fin de trimestre, 16/20. Le code fonctionne et il est bien découpé, points perdus sur l'absence de tests et de docstrings.",
        ],
    ];

    /**
     * Devoirs donnés en fin de séance.
     *
     * @var array<string, array<int, string>>
     */
    private const array HOMEWORK = [
        'maths-3e' => [
            'Exercices 24 à 27 page 142 sur le théorème de Thalès.',
            'Fiche de révision brevet : les trois exercices de calcul littéral.',
            'Terminer le sujet de brevet blanc, uniquement la partie géométrie.',
            'Apprendre les identités remarquables et refaire les exercices 12 et 13 page 88.',
        ],
        'maths-5e' => [
            'Exercices 8 à 12 page 63 sur les nombres relatifs.',
            'Fiche de calcul mental : une colonne par jour jusqu\'à la prochaine séance.',
            'Terminer les six additions de fractions du polycopié.',
            'Refaire les deux problèmes de proportionnalité du contrôle.',
        ],
        'maths-1re' => [
            'Exercices 45 à 48 page 112, dérivées de produits et de quotients.',
            'Préparer le DS : refaire l\'intégralité du sujet type donné en séance.',
            'Exercices sur les suites, questions 1 à 4 de la fiche récapitulative.',
            'Deux exercices de probabilités conditionnelles avec arbre pondéré à construire.',
        ],
        'physique-terminale' => [
            'Exercices 15 et 17 page 208 sur les piles et l\'oxydoréduction.',
            'Terminer le tableau d\'avancement commencé en séance et tracer la courbe.',
            'Annale de bac : exercice de mécanique, à faire en temps limité (50 minutes).',
            'Revoir le cours sur les interférences et refaire l\'exercice 9 page 175.',
        ],
        'physique-2nde' => [
            'Exercices 6 à 9 page 54 sur la structure de l\'atome.',
            'Trois calculs de quantité de matière, en détaillant chaque conversion.',
            'Rédiger le compte rendu du TP sur la réfraction.',
            'Apprendre le cours sur les référentiels, interrogation à la prochaine séance.',
        ],
        'nsi' => [
            'Implémenter une file avec deux piles, à rendre sur le dépôt Git.',
            'Écrire les requêtes SQL 1 à 5 de la fiche sur les jointures.',
            'Coder le tri fusion en Python et mesurer son temps sur 10 000 éléments.',
            'Ajouter des docstrings et trois tests unitaires au projet du trimestre.',
        ],
    ];
}
