<?php

namespace App\DataFixtures;

use App\Entity\Booking;
use App\Entity\Property;
use App\Entity\Review;
use App\Entity\Unit;
use App\Entity\User;
use App\Enum\BookingStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $admin = (new User())
            ->setEmail('admin@coliving.test')
            ->setFirstName('Admin')
            ->setLastName('User')
            ->setRoles(['ROLE_ADMIN', 'ROLE_USER'])
            ->setPhoto('https://ui-avatars.com/api/?name=Admin+User&background=6366f1&color=fff&size=128');
        $admin->setPassword($this->hasher->hashPassword($admin, 'password'));

        $tenant = (new User())
            ->setEmail('tenant@coliving.test')
            ->setFirstName('Tania')
            ->setLastName('Tenant')
            ->setRoles(['ROLE_USER'])
            ->setPhoto('https://ui-avatars.com/api/?name=Tania+Tenant&background=10b981&color=fff&size=128');
        $tenant->setPassword($this->hasher->hashPassword($tenant, 'password'));

        // Créer plusieurs propriétaires
        $proprietaire1 = (new User())
            ->setEmail('proprietaire1@coliving.test')
            ->setFirstName('Pierre')
            ->setLastName('Dupont')
            ->setRoles(['ROLE_PROPRIETAIRE', 'ROLE_USER'])
            ->setPhoto('https://ui-avatars.com/api/?name=Pierre+Dupont&background=f59e0b&color=fff&size=128');
        $proprietaire1->setPassword($this->hasher->hashPassword($proprietaire1, 'password'));

        $proprietaire2 = (new User())
            ->setEmail('proprietaire2@coliving.test')
            ->setFirstName('Marie')
            ->setLastName('Martin')
            ->setRoles(['ROLE_PROPRIETAIRE', 'ROLE_USER'])
            ->setPhoto('https://ui-avatars.com/api/?name=Marie+Martin&background=ec4899&color=fff&size=128');
        $proprietaire2->setPassword($this->hasher->hashPassword($proprietaire2, 'password'));

        $proprietaire3 = (new User())
            ->setEmail('proprietaire3@coliving.test')
            ->setFirstName('Jean')
            ->setLastName('Bernard')
            ->setRoles(['ROLE_PROPRIETAIRE', 'ROLE_USER'])
            ->setPhoto('https://ui-avatars.com/api/?name=Jean+Bernard&background=3b82f6&color=fff&size=128');
        $proprietaire3->setPassword($this->hasher->hashPassword($proprietaire3, 'password'));

        $proprietaire4 = (new User())
            ->setEmail('proprietaire4@coliving.test')
            ->setFirstName('Sophie')
            ->setLastName('Leroy')
            ->setRoles(['ROLE_PROPRIETAIRE', 'ROLE_USER'])
            ->setPhoto('https://ui-avatars.com/api/?name=Sophie+Leroy&background=8b5cf6&color=fff&size=128');
        $proprietaire4->setPassword($this->hasher->hashPassword($proprietaire4, 'password'));

        $manager->persist($admin);
        $manager->persist($tenant);
        $manager->persist($proprietaire1);
        $manager->persist($proprietaire2);
        $manager->persist($proprietaire3);
        $manager->persist($proprietaire4);

        // Fonction helper pour créer des unités
        $createUnit = function(Property $property, string $label, float $floorArea, int $bedrooms, int $bathrooms, string $rent, string $status = 'available') use ($manager) {
            $unit = (new Unit())
                ->setLabel($label)
                ->setFloorArea($floorArea)
                ->setBedrooms($bedrooms)
                ->setBathrooms($bathrooms)
                ->setMonthlyRent($rent)
                ->setStatus($status)
                ->setPhotos([
                    'https://images.unsplash.com/photo-1505691938895-1758d7feb511',
                    'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267',
                    'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2',
                    'https://images.unsplash.com/photo-1556912172-45b7abe8b7e1',
                    'https://images.unsplash.com/photo-1556911220-bff31c812dba'
                ])
                ->setProperty($property);
            $manager->persist($unit);
            return $unit;
        };

        // Propriété 1 : Marais Boutique House (6 unités) - Propriétaire 1
        $property1 = (new Property())
            ->setName('Marais Boutique House')
            ->setSlug('marais-boutique-house')
            ->setDescription('Coliving townhouse in Paris with artistic flair. Situé au cœur du Marais, cette résidence allie charme historique et modernité.')
            ->setAddress('12 Rue du Pont Louis Philippe')
            ->setCity('Paris')
            ->setCountry('France')
            ->setLatitude(48.855)
            ->setLongitude(2.3601)
            ->setMaxOccupancy(18)
            ->setAmenities(['wifi', 'coworking-space', 'gym', 'terrasse'])
            ->setPhotos([
                'https://images.unsplash.com/photo-1505691938895-1758d7feb511',
                'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267',
                'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2',
                'https://images.unsplash.com/photo-1556912172-45b7abe8b7e1',
                'https://images.unsplash.com/photo-1556911220-bff31c812dba'
            ])
            ->setOwner($proprietaire1);
        $manager->persist($property1);

        // 6 unités pour la propriété 1 - Prix étudiants accessibles
        $unit1 = $createUnit($property1, 'Suite 1A', 24.5, 1, 1, '550.00');
        $unit2 = $createUnit($property1, 'Suite 1B', 28.0, 2, 1, '650.00');
        $unit3 = $createUnit($property1, 'Suite 2A', 32.0, 2, 1, '700.00');
        $unit4 = $createUnit($property1, 'Suite 2B', 35.0, 2, 2, '750.00');
        $unit5 = $createUnit($property1, 'Loft 3A', 45.0, 3, 2, '900.00');
        $unit6 = $createUnit($property1, 'Loft 3B', 50.0, 3, 2, '950.00');

        // Propriété 2 : Lyon Riverside Loft (6 unités) - Propriétaire 2
        $property2 = (new Property())
            ->setName('Lyon Riverside Loft')
            ->setSlug('lyon-riverside-loft')
            ->setDescription('Appartements modernes avec vue sur la Saône. Espaces lumineux et design dans le quartier historique de Lyon.')
            ->setAddress('45 Quai de la Pêcherie')
            ->setCity('Lyon')
            ->setCountry('France')
            ->setLatitude(45.7640)
            ->setLongitude(4.8357)
            ->setMaxOccupancy(16)
            ->setAmenities(['wifi', 'coworking-space', 'lave-linge', 'climatisation'])
            ->setPhotos([
                'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2',
                'https://images.unsplash.com/photo-1556912172-45b7abe8b7e1',
                'https://images.unsplash.com/photo-1556911220-bff31c812dba',
                'https://images.unsplash.com/photo-1505691938895-1758d7feb511',
                'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267'
            ])
            ->setOwner($proprietaire2);
        $manager->persist($property2);

        // 6 unités pour la propriété 2 - Prix étudiants accessibles
        $unit7 = $createUnit($property2, 'Studio Vue Saône', 22.0, 1, 1, '520.00');
        $unit8 = $createUnit($property2, 'Appartement 2A', 35.0, 2, 1, '680.00');
        $unit9 = $createUnit($property2, 'Appartement 2B', 38.0, 2, 2, '720.00');
        $unit10 = $createUnit($property2, 'Appartement 3A', 45.0, 2, 2, '780.00');
        $unit11 = $createUnit($property2, 'Appartement 3B', 48.0, 3, 2, '850.00');
        $unit12 = $createUnit($property2, 'Penthouse', 65.0, 3, 2, '1050.00');

        // Propriété 3 : Marseille Port View (6 unités) - Propriétaire 3
        $property3 = (new Property())
            ->setName('Marseille Port View')
            ->setSlug('marseille-port-view')
            ->setDescription('Résidence premium face au Vieux-Port. Terrasse panoramique et accès direct à la plage.')
            ->setAddress('18 Quai du Port')
            ->setCity('Marseille')
            ->setCountry('France')
            ->setLatitude(43.2965)
            ->setLongitude(5.3698)
            ->setMaxOccupancy(18)
            ->setAmenities(['wifi', 'terrasse', 'piscine', 'parking', 'ascenseur'])
            ->setPhotos([
                'https://images.unsplash.com/photo-1556911220-bff31c812dba',
                'https://images.unsplash.com/photo-1505691938895-1758d7feb511',
                'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267',
                'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2',
                'https://images.unsplash.com/photo-1556912172-45b7abe8b7e1'
            ])
            ->setOwner($proprietaire3);
        $manager->persist($property3);

        // 6 unités pour la propriété 3 - Prix étudiants accessibles
        $unit13 = $createUnit($property3, 'Studio Terrasse', 25.0, 1, 1, '580.00');
        $unit14 = $createUnit($property3, 'Appartement Vue Mer', 32.0, 2, 1, '690.00');
        $unit15 = $createUnit($property3, 'Appartement 2A', 38.0, 2, 2, '750.00');
        $unit16 = $createUnit($property3, 'Appartement 2B', 42.0, 2, 2, '800.00');
        $unit17 = $createUnit($property3, 'Loft 3A', 55.0, 3, 2, '920.00');
        $unit18 = $createUnit($property3, 'Loft 4 pièces', 65.0, 3, 2, '980.00');

        // Propriété 4 : Bordeaux Wine District - Propriétaire 1
        $property4 = (new Property())
            ->setName('Bordeaux Wine District')
            ->setSlug('bordeaux-wine-district')
            ->setDescription('Résidence élégante dans le quartier historique de Bordeaux. Proche des vignobles et du centre-ville.')
            ->setAddress('28 Rue de la Porte Dijeaux')
            ->setCity('Bordeaux')
            ->setCountry('France')
            ->setLatitude(44.8378)
            ->setLongitude(-0.5792)
            ->setMaxOccupancy(8)
            ->setAmenities(['wifi', 'cave à vin', 'terrasse', 'parking'])
            ->setPhotos([
                'https://images.unsplash.com/photo-1505691938895-1758d7feb511',
                'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267',
                'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2',
                'https://images.unsplash.com/photo-1556912172-45b7abe8b7e1',
                'https://images.unsplash.com/photo-1556911220-bff31c812dba'
            ])
            ->setOwner($proprietaire1);
        $manager->persist($property4);

        // 3 unités pour la propriété 4 - Prix étudiants accessibles
        $unit19 = $createUnit($property4, 'Studio Centre', 23.0, 1, 1, '480.00');
        $unit20 = $createUnit($property4, 'Appartement 2 pièces', 40.0, 2, 1, '620.00');
        $unit21 = $createUnit($property4, 'Appartement 3 pièces', 52.0, 3, 2, '800.00');

        // Propriété 5 : Nice Riviera Palace - Propriétaire 2
        $property5 = (new Property())
            ->setName('Nice Riviera Palace')
            ->setSlug('nice-riviera-palace')
            ->setDescription('Résidence de luxe sur la Promenade des Anglais. Vue imprenable sur la Méditerranée.')
            ->setAddress('15 Promenade des Anglais')
            ->setCity('Nice')
            ->setCountry('France')
            ->setLatitude(43.6956)
            ->setLongitude(7.2554)
            ->setMaxOccupancy(10)
            ->setAmenities(['wifi', 'piscine', 'spa', 'conciergerie', 'parking'])
            ->setPhotos([
                'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2',
                'https://images.unsplash.com/photo-1556912172-45b7abe8b7e1',
                'https://images.unsplash.com/photo-1556911220-bff31c812dba',
                'https://images.unsplash.com/photo-1505691938895-1758d7feb511',
                'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267'
            ])
            ->setOwner($proprietaire2);
        $manager->persist($property5);

        // 4 unités pour la propriété 5 - Prix étudiants accessibles (Nice reste un peu plus cher)
        $unit22 = $createUnit($property5, 'Studio Vue Mer', 28.0, 1, 1, '650.00');
        $unit23 = $createUnit($property5, 'Appartement 2A', 45.0, 2, 2, '850.00');
        $unit24 = $createUnit($property5, 'Appartement 2B', 48.0, 2, 2, '880.00');
        $unit25 = $createUnit($property5, 'Penthouse', 75.0, 4, 3, '1200.00');

        // Propriété 6 : Toulouse Space City - Propriétaire 3
        $property6 = (new Property())
            ->setName('Toulouse Space City')
            ->setSlug('toulouse-space-city')
            ->setDescription('Résidence moderne près de la Cité de l\'Espace. Design contemporain et espaces collaboratifs.')
            ->setAddress('42 Avenue Jean Jaurès')
            ->setCity('Toulouse')
            ->setCountry('France')
            ->setLatitude(43.6047)
            ->setLongitude(1.4442)
            ->setMaxOccupancy(6)
            ->setAmenities(['wifi', 'coworking-space', 'gym', 'vélo', 'parking'])
            ->setPhotos([
                'https://images.unsplash.com/photo-1556911220-bff31c812dba',
                'https://images.unsplash.com/photo-1505691938895-1758d7feb511',
                'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267',
                'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2',
                'https://images.unsplash.com/photo-1556912172-45b7abe8b7e1'
            ])
            ->setOwner($proprietaire3);
        $manager->persist($property6);

        // 2 unités pour la propriété 6 - Prix étudiants accessibles
        $unit26 = $createUnit($property6, 'Studio Moderne', 26.0, 1, 1, '450.00');
        $unit27 = $createUnit($property6, 'Appartement 2 pièces', 38.0, 2, 1, '600.00');

        // Propriété 7 : Strasbourg European Capital - Propriétaire 4
        $property7 = (new Property())
            ->setName('Strasbourg European Capital')
            ->setSlug('strasbourg-european-capital')
            ->setDescription('Résidence au cœur de la Petite France. Architecture alsacienne et modernité européenne.')
            ->setAddress('8 Rue des Dentelles')
            ->setCity('Strasbourg')
            ->setCountry('France')
            ->setLatitude(48.5734)
            ->setLongitude(7.7521)
            ->setMaxOccupancy(8)
            ->setAmenities(['wifi', 'terrasse', 'cave', 'parking', 'vélo'])
            ->setPhotos([
                'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267',
                'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2',
                'https://images.unsplash.com/photo-1556912172-45b7abe8b7e1',
                'https://images.unsplash.com/photo-1556911220-bff31c812dba',
                'https://images.unsplash.com/photo-1505691938895-1758d7feb511'
            ])
            ->setOwner($proprietaire4);
        $manager->persist($property7);

        // 3 unités pour la propriété 7 - Prix étudiants accessibles
        $unit28 = $createUnit($property7, 'Studio Alsacien', 24.0, 1, 1, '490.00');
        $unit29 = $createUnit($property7, 'Appartement 2A', 36.0, 2, 1, '640.00');
        $unit30 = $createUnit($property7, 'Appartement 3A', 50.0, 3, 2, '820.00');

        // Réservation pour une unité (pour tester)
        $booking = Booking::create(
            tenant: $tenant,
            unit: $unit1,
            start: new \DateTimeImmutable('+7 days'),
            end: new \DateTimeImmutable('+37 days'),
            occupants: 1,
            notes: 'Excited to move in!'
        );
        $booking->setStatus(BookingStatus::Confirmed);
        $manager->persist($booking);

        // Créer des locataires supplémentaires pour les avis
        $tenant1 = (new User())
            ->setEmail('lucas.martin@coliving.test')
            ->setFirstName('Lucas')
            ->setLastName('Martin')
            ->setRoles(['ROLE_USER'])
            ->setPhoto('https://ui-avatars.com/api/?name=Lucas+Martin&background=10b981&color=fff&size=128');
        $tenant1->setPassword($this->hasher->hashPassword($tenant1, 'password'));

        $tenant2 = (new User())
            ->setEmail('emma.dubois@coliving.test')
            ->setFirstName('Emma')
            ->setLastName('Dubois')
            ->setRoles(['ROLE_USER'])
            ->setPhoto('https://ui-avatars.com/api/?name=Emma+Dubois&background=ec4899&color=fff&size=128');
        $tenant2->setPassword($this->hasher->hashPassword($tenant2, 'password'));

        $tenant3 = (new User())
            ->setEmail('thomas.bernard@coliving.test')
            ->setFirstName('Thomas')
            ->setLastName('Bernard')
            ->setRoles(['ROLE_USER'])
            ->setPhoto('https://ui-avatars.com/api/?name=Thomas+Bernard&background=3b82f6&color=fff&size=128');
        $tenant3->setPassword($this->hasher->hashPassword($tenant3, 'password'));

        $tenant4 = (new User())
            ->setEmail('sarah.leroy@coliving.test')
            ->setFirstName('Sarah')
            ->setLastName('Leroy')
            ->setRoles(['ROLE_USER'])
            ->setPhoto('https://ui-avatars.com/api/?name=Sarah+Leroy&background=8b5cf6&color=fff&size=128');
        $tenant4->setPassword($this->hasher->hashPassword($tenant4, 'password'));

        $tenant5 = (new User())
            ->setEmail('alex.moreau@coliving.test')
            ->setFirstName('Alex')
            ->setLastName('Moreau')
            ->setRoles(['ROLE_USER'])
            ->setPhoto('https://ui-avatars.com/api/?name=Alex+Moreau&background=f59e0b&color=fff&size=128');
        $tenant5->setPassword($this->hasher->hashPassword($tenant5, 'password'));

        $manager->persist($tenant1);
        $manager->persist($tenant2);
        $manager->persist($tenant3);
        $manager->persist($tenant4);
        $manager->persist($tenant5);

        // Avis fictifs pour les propriétés
        // Avis 1 - Property 1 (Marais Boutique House) - Excellent
        $review1 = (new Review())
            ->setProperty($property1)
            ->setTenant($tenant1)
            ->setRating('4.80')
            ->setCleanlinessRating('5.00')
            ->setLocationRating('4.50')
            ->setValueRating('4.90')
            ->setComment('Superbe résidence dans le Marais ! L\'emplacement est parfait, proche de tout. Les espaces communs sont très bien entretenus et la propreté est irréprochable. Le rapport qualité/prix est excellent pour Paris. Je recommande vivement !')
            ->setPhotos([
                'https://images.unsplash.com/photo-1505691938895-1758d7feb511',
                'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267'
            ])
            ->setApproved(true);
        $manager->persist($review1);

        // Avis 2 - Property 1 - Très bon
        $review2 = (new Review())
            ->setProperty($property1)
            ->setTenant($tenant2)
            ->setRating('4.50')
            ->setCleanlinessRating('4.50')
            ->setLocationRating('4.80')
            ->setValueRating('4.20')
            ->setComment('J\'ai passé 6 mois dans cette résidence et j\'en garde un excellent souvenir. Le quartier est animé mais pas trop bruyant. Les équipements sont modernes et fonctionnels. Seul petit bémol : le wifi peut être un peu lent en soirée.')
            ->setApproved(true);
        $manager->persist($review2);

        // Réponse du propriétaire pour review2
        $review2->setOwnerResponse('Merci pour votre retour ! Nous avons effectivement amélioré la connexion internet depuis votre séjour. N\'hésitez pas à revenir !');
        // La date est définie automatiquement dans setOwnerResponse

        // Avis 3 - Property 2 (Bordeaux Wine District) - Excellent
        $review3 = (new Review())
            ->setProperty($property2)
            ->setTenant($tenant3)
            ->setRating('4.90')
            ->setCleanlinessRating('5.00')
            ->setLocationRating('4.80')
            ->setValueRating('4.90')
            ->setComment('Résidence exceptionnelle à Bordeaux ! L\'emplacement est idéal, à deux pas des meilleurs restaurants et bars. La terrasse avec vue est un vrai plus. Le propriétaire est très réactif et à l\'écoute. Parfait pour les jeunes professionnels !')
            ->setPhotos([
                'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2',
                'https://images.unsplash.com/photo-1556912172-45b7abe8b7e1'
            ])
            ->setApproved(true);
        $manager->persist($review3);

        // Avis 4 - Property 2 - Bon
        $review4 = (new Review())
            ->setProperty($property2)
            ->setTenant($tenant4)
            ->setRating('4.20')
            ->setCleanlinessRating('4.00')
            ->setLocationRating('4.50')
            ->setValueRating('4.10')
            ->setComment('Bonne expérience globale. Le quartier est super sympa et bien desservi. Les logements sont confortables. Quelques petits détails à améliorer au niveau de l\'isolation phonique mais rien de rédhibitoire.')
            ->setApproved(true);
        $manager->persist($review4);

        // Avis 5 - Property 3 (Lyon Riverside Loft) - Excellent
        $review5 = (new Review())
            ->setProperty($property3)
            ->setTenant($tenant5)
            ->setRating('4.70')
            ->setCleanlinessRating('4.80')
            ->setLocationRating('4.60')
            ->setValueRating('4.70')
            ->setComment('Adorable résidence au bord de la Saône ! L\'ambiance est très conviviale et les espaces communs sont parfaits pour rencontrer les autres résidents. Le parking vélo est pratique. Je recommande pour les étudiants et jeunes actifs !')
            ->setPhotos([
                'https://images.unsplash.com/photo-1556911220-bff31c812dba',
                'https://images.unsplash.com/photo-1505691938895-1758d7feb511'
            ])
            ->setApproved(true);
        $manager->persist($review5);

        // Réponse du propriétaire pour review5
        $review5->setOwnerResponse('Merci beaucoup ! Nous sommes ravis que vous ayez apprécié votre séjour. Au plaisir de vous revoir !');
        $review5->setOwnerResponseDate(new \DateTimeImmutable('-3 days'));

        // Avis 6 - Property 3 - Très bon
        $review6 = (new Review())
            ->setProperty($property3)
            ->setTenant($tenant1)
            ->setRating('4.30')
            ->setCleanlinessRating('4.20')
            ->setLocationRating('4.50')
            ->setValueRating('4.20')
            ->setComment('Super séjour à Lyon ! La résidence est bien située, proche des transports et des commerces. Les logements sont bien équipés. L\'ambiance est cool et les voisins sympas. Parfait pour un séjour étudiant.')
            ->setApproved(true);
        $manager->persist($review6);

        // Avis 7 - Property 4 (Marseille Port View) - Bon
        $review7 = (new Review())
            ->setProperty($property4)
            ->setTenant($tenant2)
            ->setRating('4.00')
            ->setCleanlinessRating('3.80')
            ->setLocationRating('4.50')
            ->setValueRating('3.70')
            ->setComment('Bonne résidence avec une vue imprenable sur le port ! L\'emplacement est top pour découvrir Marseille. Les logements sont corrects, quelques améliorations possibles au niveau de la propreté mais globalement satisfait.')
            ->setApproved(true);
        $manager->persist($review7);

        // Avis 8 - Property 5 (Toulouse Space City) - Excellent
        $review8 = (new Review())
            ->setProperty($property5)
            ->setTenant($tenant3)
            ->setRating('4.80')
            ->setCleanlinessRating('4.90')
            ->setLocationRating('4.70')
            ->setValueRating('4.80')
            ->setComment('Résidence moderne et bien pensée ! L\'emplacement près de la Cité de l\'Espace est parfait. Les équipements sont neufs et fonctionnels. Le coworking est un vrai plus. Je recommande sans hésitation !')
            ->setPhotos([
                'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267',
                'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2'
            ])
            ->setApproved(true);
        $manager->persist($review8);

        // Avis 9 - Property 6 (Nantes Creative Hub) - Très bon
        $review9 = (new Review())
            ->setProperty($property6)
            ->setTenant($tenant4)
            ->setRating('4.40')
            ->setCleanlinessRating('4.30')
            ->setLocationRating('4.60')
            ->setValueRating('4.30')
            ->setComment('Super ambiance dans cette résidence ! Parfait pour les créatifs et entrepreneurs. Les espaces de coworking sont bien aménagés. Le quartier est dynamique avec plein de cafés et restaurants sympas.')
            ->setApproved(true);
        $manager->persist($review9);

        // Avis 10 - Property 7 (Strasbourg Alsace) - Excellent
        $review10 = (new Review())
            ->setProperty($property7)
            ->setTenant($tenant5)
            ->setRating('4.90')
            ->setCleanlinessRating('5.00')
            ->setLocationRating('4.80')
            ->setValueRating('4.90')
            ->setComment('Résidence parfaite pour les étudiants ! Les prix sont très accessibles et la qualité est au rendez-vous. L\'emplacement est idéal, proche de l\'université et du centre-ville. Le propriétaire est très arrangeant. Top !')
            ->setPhotos([
                'https://images.unsplash.com/photo-1556912172-45b7abe8b7e1',
                'https://images.unsplash.com/photo-1556911220-bff31c812dba'
            ])
            ->setApproved(true);
        $manager->persist($review10);

        // Réponse du propriétaire pour review10
        $review10->setOwnerResponse('Merci pour ce super retour ! Nous sommes ravis que notre résidence réponde aux besoins des étudiants. N\'hésitez pas à nous recommander !');
        $review10->setOwnerResponseDate(new \DateTimeImmutable('-1 day'));

        $manager->flush();
    }
}
