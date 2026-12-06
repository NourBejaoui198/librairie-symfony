<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class CheckoutType extends AbstractType
{
    public const PAIEMENTS = [
        'Paiement à la livraison' => 'Paiement à la livraison',
        'Virement bancaire' => 'Virement bancaire',
    ];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('adresseLivraison', TextType::class, [
                'label' => 'Adresse',
                'constraints' => [
                    new NotBlank(message: "L'adresse est obligatoire."),
                    new Length(max: 255),
                ],
            ])
            ->add('ville', TextType::class, [
                'label' => 'Ville',
                'constraints' => [
                    new NotBlank(message: 'La ville est obligatoire.'),
                    new Length(max: 100),
                ],
            ])
            ->add('codePostal', TextType::class, [
                'label' => 'Code postal',
                'constraints' => [
                    new NotBlank(message: 'Le code postal est obligatoire.'),
                    new Regex(pattern: '/^[0-9]{4,10}$/', message: 'Code postal invalide (chiffres uniquement).'),
                ],
            ])
            ->add('pays', TextType::class, [
                'label' => 'Pays',
                'constraints' => [
                    new NotBlank(message: 'Le pays est obligatoire.'),
                    new Length(max: 100),
                ],
            ])
            ->add('telephone', TextType::class, [
                'label' => 'Téléphone',
                'constraints' => [
                    new NotBlank(message: 'Le téléphone est obligatoire.'),
                    new Regex(pattern: '/^[0-9+ ]{8,20}$/', message: 'Numéro de téléphone invalide.'),
                ],
            ])
            ->add('modePaiement', ChoiceType::class, [
                'label' => 'Mode de paiement',
                'choices' => self::PAIEMENTS,
                'expanded' => true,
                'constraints' => [
                    new NotBlank(message: 'Choisissez un mode de paiement.'),
                    new Choice(choices: array_values(self::PAIEMENTS)),
                ],
            ])
        ;
    }
}