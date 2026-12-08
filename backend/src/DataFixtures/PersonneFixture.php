<?php

namespace MonIndemnisationJustice\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Faker\Generator;
use MonIndemnisationJustice\Entity\Civilite;
use MonIndemnisationJustice\Entity\Personne;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;

use function Symfony\Component\String\u;

class PersonneFixture extends Fixture
{
    /**
     * Graine fixe du générateur Faker, afin que les identités (et donc les adresses courriel qui en découlent) soient
     * identiques d'un chargement de fixtures à l'autre.
     */
    protected const int GRAINE_FAKER = 20261208;

    protected Generator $faker;
    protected AsciiSlugger $slugger;

    public function __construct(
        protected readonly UserPasswordHasherInterface $passwordHasher,
        #[Autowire(env: 'MIJ_DOMAINE_ADRESSE_COURRIEL')]
        protected readonly string $domaineCourriel,
    ) {
        $this->faker = Factory::create('fr_FR');
        $this->faker->seed(self::GRAINE_FAKER);
        $this->slugger = new AsciiSlugger('fr');
    }

    public function load(ObjectManager $manager): void
    {
        foreach ($this->personnes() as $reference => $personne) {
            $personne->setCourriel($this->definirAdresseCourriel($personne));
            $manager->persist($personne);
            $this->addReference("personne-$reference", $personne);
        }

        $manager->flush();
    }

    /**
     * @return Personne[]
     */
    private function personnes(): array
    {
        return [
            'raquel' => new Personne()
                ->setCivilite(Civilite::MME)
                ->setPrenom('Raquel')
                ->setNom('Randt')
                ->setNomNaissance('Quella')
                ->setTelephone('0621436587'),
            'ray' => new Personne()
                ->setCivilite(Civilite::M)
                ->setPrenom('Ray')
                ->setNom('Keran', true)
                ->setTelephone('+336 07437022'),
            'melun' => new Personne()
                ->setCivilite(Civilite::MME)
                ->setPrenom($this->faker->firstNameFemale())
                ->setNom($this->faker->lastName(), true)
                ->setTelephone($this->faker->phoneNumber()),
            'aix-en-provence' => new Personne()
                ->setCivilite(Civilite::M)
                ->setPrenom($this->faker->firstNameMale())
                ->setNom($this->faker->lastName(), true)
                ->setTelephone($this->faker->phoneNumber()),
            'saint-malo' => new Personne()
                ->setCivilite(Civilite::MME)
                ->setPrenom($this->faker->firstNameFemale())
                ->setNom($this->faker->lastName())
                ->setNomNaissance($this->faker->lastName())
                ->setTelephone($this->faker->phoneNumber()),
            'ancenis' => new Personne()
                ->setCivilite(Civilite::M)
                ->setPrenom($this->faker->firstNameMale())
                ->setNom($this->faker->lastName(), true)
                ->setTelephone($this->faker->phoneNumber()),
            'istres' => new Personne()
                ->setCivilite(Civilite::M)
                ->setPrenom($this->faker->firstNameMale())
                ->setNom($this->faker->lastName(), true)
                ->setTelephone($this->faker->phoneNumber()),
        ];
    }

    /**
     * Définir l'adresse courriel de la personne sous la forme `prenomnom@domaine`, le domaine étant fixé par la
     * variable d'environnement `MIJ_DOMAINE_ADRESSE_COURRIEL`.
     */
    protected function definirAdresseCourriel(Personne $personne): string
    {
        $partieLocale = u(sprintf(
            '%s%s',
            $this->slugger->slug($personne->getPrenom() ?? '')->lower(),
            $this->slugger->slug($personne->getNom() ?? '')->lower(),
        ))
            ->truncate(12)
            ->trimEnd('.-');

        return sprintf('%s@%s', $partieLocale, $this->domaineCourriel);
    }
}
