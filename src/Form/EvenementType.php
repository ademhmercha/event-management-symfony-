<?php

namespace App\Form;

use App\Entity\Evenement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\File;

class EvenementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('EventName', TextType::class, [
                'constraints' => [
                    new Assert\NotBlank(['message' => ' Le nom de l\'événement est obligatoire.']),
                    new Assert\Length([
                        'min' => 3,
                        'max' => 255,
                        'minMessage' => 'Le nom doit contenir au moins {{ limit }} caractères.',
                        'maxMessage' => 'Le nom ne peut pas dépasser {{ limit }} caractères.'
                    ])
                ]
            ])
            ->add('EventDate', null, [
                'widget' => 'single_text',
                'required' => false,
                'empty_data' => null
            ])
            ->add('EventPlace', TextType::class, [
                'constraints' => [
                    new Assert\NotBlank(['message' => '❌ Le lieu est obligatoire.']),
                    new Assert\Length(['max' => 255]),
                    new Assert\Regex([
                        'pattern' => '/^[A-Za-zÀ-ÿ\s\-\'éèêëàâäôöûüç]+$/u',
                        'message' => '❌ Le lieu ne doit contenir que des lettres (pas de chiffres ni de symboles spéciaux).'
                    ])
                ]
            ])
            ->add('EventDesc', TextType::class, [
                'constraints' => [
                    new Assert\NotBlank(['message' => '❌ La description est obligatoire.']),
                    new Assert\Length([
                        'min' => 10,
                        'minMessage' => '📄 La description doit contenir au moins {{ limit }} caractères.'
                    ])
                ]
            ])
            ->add('TypeEvenement', ChoiceType::class, [
                'choices' => [
                    'Hackathon' => 'Hackathon',
                    'Séminaire' => 'seminaire',
                    'Conférence' => 'conference',
                    'Meetup' => 'Meetup',
                    'Zoom' => 'Zoom',
                    'Webinar' => 'Webinar',
                    'Workshop' => 'Workshop',
                    'Autre' => 'Autre',
                ],
                'placeholder' => 'Sélectionnez un type',
                'constraints' => [
                    new Assert\NotBlank(['message' => ' Le type d\'événement est obligatoire.'])
                ]
            ])
            ->add('capacite', null, [
                'constraints' => [
                    new Assert\NotBlank(['message' => ' La capacité est requise.']),
                    new Assert\Positive(['message' => ' La capacité doit être un nombre positif.']),
                    new Assert\LessThan([
                        'value' => 10000,
                        'message' => 'Capacité trop grande (maximum 10 000).'
                    ])
                ]
            ])
            ->add('image', FileType::class, [
                'label' => 'Image de l\'événement',
                'mapped' => false,
                'required' => true,
                'constraints' => [
                    new Assert\NotNull(['message' => ' L\'image est obligatoire.']),
                    new File([
                        'maxSize' => '1024k',
                        'mimeTypes' => [
                            'image/gif',
                            'image/jpeg',
                            'image/png',
                            'image/jpg',
                        ],
                        'mimeTypesMessage' => ' Veuillez uploader une image valide (jpeg, png, gif).',
                    ])
                ]
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Enregistrer l\'événement'
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Evenement::class,
        ]);
    }
}
