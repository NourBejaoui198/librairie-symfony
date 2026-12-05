<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class)
            ->add('prenom', TextType::class)
            ->add('email')
            ->add('agreeTerms', CheckboxType::class, [
                'mapped' => false,
                'constraints' => [
                    new IsTrue(
                        message: 'You should agree to our terms.',
                    ),
                ],
            ])
            ->add('plainPassword', RepeatedType::class, [
               'type' => PasswordType::class,
               'mapped' => false,
               'first_options' => ['label' => 'Mot de passe'],
               'second_options' => ['label' => 'Confirmer le mot de passe'],
               'invalid_message' => 'Les deux mots de passe doivent être identiques.',
               'attr' => ['autocomplete' => 'new-password'],
               'constraints' => [
                   new NotBlank(message: 'Veuillez saisir un mot de passe.'),
                   new Length(
                     min: 8,
                     minMessage: 'Au moins {{ limit }} caractères.',
                     max: 4096,
                   ),
                   new Regex(
                     pattern: '/^(?=.*[A-Z])(?=.*\d).+$/',
                     message: 'Le mot de passe doit contenir une majuscule et un chiffre.',
        ),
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
