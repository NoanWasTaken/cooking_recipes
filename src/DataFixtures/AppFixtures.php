<?php

namespace App\DataFixtures;

use App\Entity\Ingredients;
use App\Entity\Recipes;
use App\Entity\Reviews;
use App\Entity\Steps;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $admin = new User();
        $admin->setEmail('admin@example.com');
        $admin->setFirstName('Admin');
        $admin->setLastName('User');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        $user = new User();
        $user->setEmail('user@example.com');
        $user->setFirstName('John');
        $user->setLastName('Doe');
        $user->setRoles(['ROLE_USER']);
        $user->setPassword($this->passwordHasher->hashPassword($user, 'user123'));
        $manager->persist($user);

        $bannedUser = new User();
        $bannedUser->setEmail('banned@example.com');
        $bannedUser->setFirstName('Banned');
        $bannedUser->setLastName('User');
        $bannedUser->setRoles(['ROLE_BANNED']);
        $bannedUser->setPassword($this->passwordHasher->hashPassword($bannedUser, 'banned123'));
        $manager->persist($bannedUser);

        $ingredients = [
            'Flour' => new Ingredients(),
            'Sugar' => new Ingredients(),
            'Eggs' => new Ingredients(),
            'Butter' => new Ingredients(),
            'Milk' => new Ingredients(),
            'Salt' => new Ingredients(),
            'Baking Powder' => new Ingredients(),
            'Vanilla Extract' => new Ingredients(),
            'Chocolate Chips' => new Ingredients(),
            'Tomatoes' => new Ingredients(),
            'Pasta' => new Ingredients(),
            'Garlic' => new Ingredients(),
            'Olive Oil' => new Ingredients(),
            'Basil' => new Ingredients(),
            'Parmesan Cheese' => new Ingredients(),
        ];

        foreach ($ingredients as $name => $ingredient) {
            $ingredient->setName($name);
            $manager->persist($ingredient);
        }

        $recipe1 = new Recipes();
        $recipe1->setName('Chocolate Chip Cookies');
        $recipe1->setAuthor($user);
        $recipe1->addIngredient($ingredients['Flour']);
        $recipe1->addIngredient($ingredients['Sugar']);
        $recipe1->addIngredient($ingredients['Eggs']);
        $recipe1->addIngredient($ingredients['Butter']);
        $recipe1->addIngredient($ingredients['Baking Powder']);
        $recipe1->addIngredient($ingredients['Vanilla Extract']);
        $recipe1->addIngredient($ingredients['Chocolate Chips']);
        $manager->persist($recipe1);

        $step1_1 = new Steps();
        $step1_1->setName('Prepare dough');
        $step1_1->setInstructions('Mix flour, sugar, and baking powder in a bowl');
        $step1_1->setRecipes($recipe1);
        $manager->persist($step1_1);

        $step1_2 = new Steps();
        $step1_2->setName('Add wet ingredients');
        $step1_2->setInstructions('Beat eggs and butter, then mix with dry ingredients');
        $step1_2->setRecipes($recipe1);
        $manager->persist($step1_2);

        $step1_3 = new Steps();
        $step1_3->setName('Add chocolate chips');
        $step1_3->setInstructions('Fold in chocolate chips to the dough');
        $step1_3->setRecipes($recipe1);
        $manager->persist($step1_3);

        $step1_4 = new Steps();
        $step1_4->setName('Bake');
        $step1_4->setInstructions('Bake at 350°F for 12-15 minutes');
        $step1_4->setRecipes($recipe1);
        $manager->persist($step1_4);

        $review1_1 = new Reviews();
        $review1_1->setRating(5);
        $review1_1->setAuthor($admin);
        $review1_1->setRecipes($recipe1);
        $manager->persist($review1_1);

        $review1_2 = new Reviews();
        $review1_2->setRating(4);
        $review1_2->setAuthor($user);
        $review1_2->setRecipes($recipe1);
        $manager->persist($review1_2);

        $recipe2 = new Recipes();
        $recipe2->setName('Pasta with Tomato Sauce');
        $recipe2->setAuthor($admin);
        $recipe2->addIngredient($ingredients['Pasta']);
        $recipe2->addIngredient($ingredients['Tomatoes']);
        $recipe2->addIngredient($ingredients['Garlic']);
        $recipe2->addIngredient($ingredients['Olive Oil']);
        $recipe2->addIngredient($ingredients['Basil']);
        $recipe2->addIngredient($ingredients['Parmesan Cheese']);
        $recipe2->addIngredient($ingredients['Salt']);
        $manager->persist($recipe2);

        $step2_1 = new Steps();
        $step2_1->setName('Cook pasta');
        $step2_1->setInstructions('Boil water with salt and cook pasta until al dente');
        $step2_1->setRecipes($recipe2);
        $manager->persist($step2_1);

        $step2_2 = new Steps();
        $step2_2->setName('Prepare sauce');
        $step2_2->setInstructions('Sauté garlic in olive oil, add tomatoes and basil');
        $step2_2->setRecipes($recipe2);
        $manager->persist($step2_2);

        $step2_3 = new Steps();
        $step2_3->setName('Combine');
        $step2_3->setInstructions('Mix pasta with sauce and top with Parmesan cheese');
        $step2_3->setRecipes($recipe2);
        $manager->persist($step2_3);

        $review2_1 = new Reviews();
        $review2_1->setRating(5);
        $review2_1->setAuthor($user);
        $review2_1->setRecipes($recipe2);
        $manager->persist($review2_1);

        $review2_2 = new Reviews();
        $review2_2->setRating(5);
        $review2_2->setAuthor($admin);
        $review2_2->setRecipes($recipe2);
        $manager->persist($review2_2);

        $review2_3 = new Reviews();
        $review2_3->setRating(4);
        $review2_3->setAuthor($user);
        $review2_3->setRecipes($recipe2);
        $manager->persist($review2_3);

        $recipe3 = new Recipes();
        $recipe3->setName('Fluffy Pancakes');
        $recipe3->setAuthor($user);
        $recipe3->addIngredient($ingredients['Flour']);
        $recipe3->addIngredient($ingredients['Sugar']);
        $recipe3->addIngredient($ingredients['Eggs']);
        $recipe3->addIngredient($ingredients['Milk']);
        $recipe3->addIngredient($ingredients['Butter']);
        $recipe3->addIngredient($ingredients['Baking Powder']);
        $recipe3->addIngredient($ingredients['Salt']);
        $manager->persist($recipe3);

        $step3_1 = new Steps();
        $step3_1->setName('Mix dry ingredients');
        $step3_1->setInstructions('Combine flour, sugar, baking powder, and salt');
        $step3_1->setRecipes($recipe3);
        $manager->persist($step3_1);

        $step3_2 = new Steps();
        $step3_2->setName('Add wet ingredients');
        $step3_2->setInstructions('Whisk eggs, milk, and melted butter, then mix with dry ingredients');
        $step3_2->setRecipes($recipe3);
        $manager->persist($step3_2);

        $step3_3 = new Steps();
        $step3_3->setName('Cook pancakes');
        $step3_3->setInstructions('Pour batter on hot griddle and cook until golden brown on both sides');
        $step3_3->setRecipes($recipe3);
        $manager->persist($step3_3);

        $review3_1 = new Reviews();
        $review3_1->setRating(5);
        $review3_1->setAuthor($admin);
        $review3_1->setRecipes($recipe3);
        $manager->persist($review3_1);

        $manager->flush();
    }
}
