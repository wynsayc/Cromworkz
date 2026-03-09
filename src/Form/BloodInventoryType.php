<?php

namespace App\Form;

use App\Entity\BloodInventory;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class BloodInventoryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('blood_type', ChoiceType::class, [
                'label' => 'Blood Type',
                'choices' => [
                    'A+' => 'A+',
                    'A-' => 'A-',
                    'B+' => 'B+',
                    'B-' => 'B-',
                    'AB+' => 'AB+',
                    'AB-' => 'AB-',
                    'O+' => 'O+',
                    'O-' => 'O-',
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Please select a blood type'])
                ]
            ])
            ->add('units_available', IntegerType::class, [
                'label' => 'Units Available',
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Please enter units available']),
                    new Assert\PositiveOrZero(['message' => 'Units must be zero or positive'])
                ]
            ])
            ->add('expiry_date', DateType::class, [
                'label' => 'Expiry Date',
                'widget' => 'single_text',
                'required' => false
            ])
            ->add('storage_location', TextType::class, [
                'label' => 'Storage Location',
                'required' => false
            ])
            ->add('critical_level', IntegerType::class, [
                'label' => 'Critical Level Threshold',
                'data' => 10,
                'constraints' => [
                    new Assert\Positive(['message' => 'Critical level must be positive'])
                ]
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Notes',
                'required' => false
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => BloodInventory::class,
        ]);
    }
}