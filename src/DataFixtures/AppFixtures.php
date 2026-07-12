<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        // --- Catégories ---
        $categoryNames = ['Bouquets', 'Compositions', 'Plantes vertes', 'Fleurs séchées', 'Décoration événementielle'];
        $categories = [];
        foreach ($categoryNames as $name) {
            $category = new Category();
            $category->setName($name);
            $category->setSlug(strtolower(str_replace(' ', '-', $name)));
            $manager->persist($category);
            $categories[] = $category;
        }

        // --- Compte administrateur ---
        $admin = new User();
        $admin->setEmail('admin@floraconnect.test');
        $admin->setFirstName('Admin');
        $admin->setLastName('FloraConnect');
        $admin->setAccountType(User::TYPE_CLIENT);
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setCity('Yaoundé');
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin1234'));
        $manager->persist($admin);

        // --- Fleuriste de démonstration ---
        $fleuriste = new User();
        $fleuriste->setEmail('fleuriste@floraconnect.test');
        $fleuriste->setFirstName('Aline');
        $fleuriste->setLastName('Mballa');
        $fleuriste->setAccountType(User::TYPE_FLEURISTE);
        $fleuriste->setCompanyName('Fleurs d\'Aline');
        $fleuriste->setCity('Yaoundé');
        $fleuriste->setLatitude(3.8480);
        $fleuriste->setLongitude(11.5021);
        $fleuriste->setPassword($this->passwordHasher->hashPassword($fleuriste, 'fleur1234'));
        $manager->persist($fleuriste);

        // --- Cultivateur de démonstration ---
        $cultivateur = new User();
        $cultivateur->setEmail('cultivateur@floraconnect.test');
        $cultivateur->setFirstName('Paul');
        $cultivateur->setLastName('Ateba');
        $cultivateur->setAccountType(User::TYPE_CULTIVATEUR);
        $cultivateur->setCompanyName('Ferme Florale d\'Ateba');
        $cultivateur->setCity('Bafoussam');
        $cultivateur->setPassword($this->passwordHasher->hashPassword($cultivateur, 'culture1234'));
        $manager->persist($cultivateur);

        // --- Décorateur de démonstration ---
        $decorateur = new User();
        $decorateur->setEmail('decorateur@floraconnect.test');
        $decorateur->setFirstName('Sonia');
        $decorateur->setLastName('Ngo Bell');
        $decorateur->setAccountType(User::TYPE_DECORATEUR);
        $decorateur->setCompanyName('Sonia Événements');
        $decorateur->setCity('Douala');
        $decorateur->setPassword($this->passwordHasher->hashPassword($decorateur, 'decor1234'));
        $manager->persist($decorateur);

        // --- Client de démonstration ---
        $client = new User();
        $client->setEmail('client@floraconnect.test');
        $client->setFirstName('Junior');
        $client->setLastName('Fotso');
        $client->setAccountType(User::TYPE_CLIENT);
        $client->setCity('Yaoundé');
        $client->setPassword($this->passwordHasher->hashPassword($client, 'client1234'));
        $manager->persist($client);

        // --- Produits de démonstration ---
        $products = [
            ['name' => 'Bouquet de roses rouges', 'price' => '15000', 'seller' => $fleuriste, 'category' => $categories[0]],
            ['name' => 'Composition florale mariage', 'price' => '45000', 'seller' => $fleuriste, 'category' => $categories[1]],
            ['name' => 'Plante Monstera', 'price' => '12000', 'seller' => $cultivateur, 'category' => $categories[2]],
            ['name' => 'Bouquet de tournesols', 'price' => '10000', 'seller' => $cultivateur, 'category' => $categories[0]],
        ];

        foreach ($products as $data) {
            $product = new Product();
            $product->setName($data['name']);
            $product->setDescription('Description de démonstration pour '.$data['name'].'.');
            $product->setPrice($data['price']);
            $product->setStock(20);
            $product->setSeller($data['seller']);
            $product->setCategory($data['category']);
            $manager->persist($product);
        }

        $manager->flush();
    }
}
