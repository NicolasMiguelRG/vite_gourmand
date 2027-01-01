<?php

namespace App\Form;

use App\Dto\ModificationInformations;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ModificationInformationsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom',
                'attr' => ['autocomplete' => 'family-name']
            ])
            ->add('prenom', TextType::class, [
                'label' => 'Prénom',
                'attr' => ['autocomplete' => 'given-name']
            ])
            ->add('telephone', TelType::class, [
                'label' => 'Téléphone portable (GSM)',
                'attr' => ['autocomplete' => 'tel']
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse mail',
                'attr' => ['autocomplete' => 'email']
            ])
            ->add('adresse', TextType::class, [
                'label' => 'Numéro et rue',
                'attr' => ['autocomplete' => 'address-line1']
            ])
            ->add('codePostal', TextType::class, [
                'label' => 'Code postal',
                'attr' => ['autocomplete' => 'postal-code']
            ])
            ->add('ville', TextType::class, [
                'label' => 'Ville',
                'attr' => ['autocomplete' => 'address-level2']
            ])
            ->add('motDePasseActuel', PasswordType::class, [
                'label' => 'Mot de passe actuel',
                'required' => false,
                'attr' => ['autocomplete' => 'current-password']
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ModificationInformations::class,
        ]);
    }
}
