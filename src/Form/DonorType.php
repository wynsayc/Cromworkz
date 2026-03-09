<?php
namespace App\Form;

use App\Entity\Donor;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DonorType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('first_name', TextType::class, ['label' => 'First Name'])
            ->add('last_name', TextType::class, ['label' => 'Last Name'])
            ->add('date_of_birth', DateType::class, [
                'label' => 'Date of Birth',
                'widget' => 'single_text'
            ])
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
                ]
            ])
            ->add('gender', ChoiceType::class, [
                'label' => 'Gender',
                'choices' => [
                    'Male' => 'Male',
                    'Female' => 'Female',
                ]
            ])
            ->add('phone', TextType::class, ['label' => 'Phone Number'])
            ->add('email', EmailType::class, ['label' => 'Email Address'])
            ->add('address', TextareaType::class, [
                'label' => 'Address',
                'required' => false
            ])
            ->add('is_active', CheckboxType::class, [
                'label' => 'Active Donor',
                'required' => false
            ])
            ->add('medical_history', TextareaType::class, [
                'label' => 'Medical History',
                'required' => false
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Notes',
                'required' => false
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Donor::class,
        ]);
    }
}