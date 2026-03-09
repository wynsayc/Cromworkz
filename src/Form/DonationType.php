<?php
namespace App\Form;

use App\Entity\Donation;
use App\Entity\Donor;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DonationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('donor', EntityType::class, [
                'class' => Donor::class,
                'choice_label' => function(Donor $donor) {
                    return $donor->getFullName() . ' (' . $donor->getBloodType() . ')';
                },
                'label' => 'Donor'
            ])
            ->add('donation_date', DateType::class, [
                'label' => 'Donation Date',
                'widget' => 'single_text'
            ])
            ->add('donation_center', TextType::class, ['label' => 'Donation Center'])
            ->add('units_collected', NumberType::class, [
                'label' => 'Units Collected',
                'scale' => 2
            ])
            ->add('donation_type', ChoiceType::class, [
                'label' => 'Donation Type',
                'choices' => [
                    'Whole Blood' => 'Whole Blood',
                    'Platelet' => 'Platelet',
                    'Plasma' => 'Plasma',
                    'Double Red Cells' => 'Double Red Cells',
                ]
            ])
            ->add('hemoglobin_level', TextType::class, [
                'label' => 'Hemoglobin Level (g/dL)',
                'required' => false
            ])
            ->add('blood_pressure', TextType::class, [
                'label' => 'Blood Pressure',
                'required' => false
            ])
            ->add('pulse_rate', IntegerType::class, [
                'label' => 'Pulse Rate (bpm)',
                'required' => false
            ])
            ->add('is_urgent', CheckboxType::class, [
                'label' => 'Urgent Request',
                'required' => false
            ])
            ->add('staff_name', TextType::class, [
                'label' => 'Staff Name',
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
            'data_class' => Donation::class,
        ]);
    }
}