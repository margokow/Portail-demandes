<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints as Assert;

class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email')


->add('plainPassword', PasswordType::class, [
    'mapped' => false,
    'attr' => ['autocomplete' => 'new-password'],
    'constraints' => [
        new Assert\NotBlank(['message' => 'Veuillez saisir un mot de passe']),
        new Assert\Length([
            'min' => 10,
            'minMessage' => 'Le mot de passe doit faire au moins {{ limit }} caractères',
            'max' => 4096,
        ]),
        new Assert\Regex([
            'pattern' => '/(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/',
            'message' => 'Le mot de passe doit contenir au moins 1 minuscule, 1 majuscule et 1 chiffre',
        ]),
    ],
])

        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
