<?php

namespace App\Controller;

use App\Entity\Reviews;
use App\Entity\User;
use App\Form\ReviewType;
use App\Repository\RecipesRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class AdminController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard')]
    public function dashboard(
        UserRepository $userRepository,
        RecipesRepository $recipesRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('admin/dashboard.html.twig', [
            'totalUsers' => count($userRepository->findAll()),
            'totalRecipes' => count($recipesRepository->findAll()),
        ]);
    }

    #[Route('/admin/users', name: 'admin_users')]
    public function users(UserRepository $userRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('admin/users.html.twig', [
            'users' => $userRepository->findAll(),
        ]);
    }

    #[Route('/admin/users/{id}/toggle-role/{role}', name: 'admin_users_toggle_role', methods: ['POST'])]
    public function toggleRole(
        Request $request,
        User $user,
        string $role,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if (!in_array($role, ['ROLE_ADMIN', 'ROLE_USER', 'ROLE_BANNED'])) {
            $this->addFlash('error', 'Invalid role.');
            return $this->redirectToRoute('admin_users');
        }

        if ($this->isCsrfTokenValid('toggle-role'.$user->getId(), $request->request->get('_token'))) {
            $currentRoles = $user->getRoles();
            $userRoles = array_diff($currentRoles, ['ROLE_USER']);

            if (in_array($role, $userRoles)) {
                $user->setRoles(array_values(array_diff($currentRoles, [$role])));
                $this->addFlash('success', "Role {$role} removed from user.");
            } else {
                $newRoles = $currentRoles;
                $newRoles[] = $role;
                $user->setRoles(array_unique($newRoles));
                $this->addFlash('success', "Role {$role} added to user.");
            }

            $entityManager->flush();
        }

        return $this->redirectToRoute('admin_users');
    }

    #[Route('/admin/users/{id}/delete', name: 'admin_users_delete', methods: ['POST'])]
    public function deleteUser(
        Request $request,
        User $user,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($user === $this->getUser()) {
            $this->addFlash('error', 'You cannot delete your own account.');
            return $this->redirectToRoute('admin_users');
        }

        if ($this->isCsrfTokenValid('delete'.$user->getId(), $request->request->get('_token'))) {
            $entityManager->remove($user);
            $entityManager->flush();
            $this->addFlash('success', 'User deleted successfully!');
        }

        return $this->redirectToRoute('admin_users');
    }
}
